<?php

namespace App\Services\Payment;

use App\Events\PembayaranDiperbarui;
use App\Models\MidtransPaymentAttempt;
use App\Models\Transaction;
use App\Services\OrderService;
use App\Support\RealtimeBroadcaster;
use Carbon\Carbon;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class MidtransPaymentService
{
    public const BANKS = ['bca', 'bni', 'bri', 'permata', 'cimb'];

    public function __construct(
        private readonly PaymentGateway $gateway,
        private readonly OrderService $orderService,
    ) {}

    public function initiate(Transaction $transaction, string $method, ?string $bank = null): MidtransPaymentAttempt
    {
        if (! in_array($method, ['qris', 'ewallet', 'transfer'], true)) {
            throw new RuntimeException('Metode pembayaran Midtrans tidak valid.');
        }

        $normalizedBank = $method === 'transfer' ? strtolower((string) $bank) : null;
        if ($method === 'transfer' && ! in_array($normalizedBank, self::BANKS, true)) {
            throw new RuntimeException('Pilih bank Virtual Account yang tersedia (BCA, BNI, BRI, Permata, CIMB).');
        }

        // Pre-check if an active attempt on a different channel/amount needs remote cancellation first
        $candidatesToCancel = MidtransPaymentAttempt::where('transaction_id', $transaction->id)
            ->whereIn('status', [
                MidtransPaymentAttempt::STATUS_PENDING,
                MidtransPaymentAttempt::STATUS_UNKNOWN,
            ])
            ->get();

        foreach ($candidatesToCancel as $candidate) {
            if ($candidate->expires_at !== null && $candidate->expires_at->lte(now())) {
                continue;
            }

            $freshTx = Transaction::find($transaction->id);
            if (! $freshTx || $freshTx->payment_status === Transaction::PAYMENT_LUNAS || (float) $freshTx->remaining_amount <= 0) {
                throw new RuntimeException('Transaksi ini sudah lunas.');
            }

            $sameChannel = $this->isSameChannel($candidate, $method, $normalizedBank);
            $sameAmount = $this->amountMatches($candidate->amount, $freshTx->remaining_amount);

            if (! $sameChannel || ! $sameAmount) {
                $this->cancelRemoteBeforeReplace($candidate);
            }
        }

        $reserved = DB::transaction(function () use ($transaction, $method, $normalizedBank) {
            $lockedTransaction = Transaction::with('customer.user')
                ->lockForUpdate()
                ->findOrFail($transaction->id);

            if ($lockedTransaction->payment_status === Transaction::PAYMENT_LUNAS
                || (float) $lockedTransaction->remaining_amount <= 0) {
                throw new RuntimeException('Transaksi ini sudah lunas.');
            }

            $activeAttempts = MidtransPaymentAttempt::where('transaction_id', $lockedTransaction->id)
                ->whereIn('status', [
                    MidtransPaymentAttempt::STATUS_CREATING,
                    MidtransPaymentAttempt::STATUS_UNKNOWN,
                    MidtransPaymentAttempt::STATUS_PENDING,
                ])
                ->orderByDesc('id')
                ->lockForUpdate()
                ->get();

            foreach ($activeAttempts as $activeAttempt) {
                if ($activeAttempt->expires_at !== null && $activeAttempt->expires_at->lte(now())) {
                    $activeAttempt->update(['status' => MidtransPaymentAttempt::STATUS_EXPIRED]);
                    $this->logDecision($activeAttempt->order_id, MidtransPaymentAttempt::STATUS_EXPIRED, 'expired_before_reuse');

                    continue;
                }

                if ($activeAttempt->status === MidtransPaymentAttempt::STATUS_CREATING
                    && $activeAttempt->created_at?->lte(now()->subSeconds(30))) {
                    $activeAttempt->update(['status' => MidtransPaymentAttempt::STATUS_FAILED]);
                    $this->logDecision($activeAttempt->order_id, MidtransPaymentAttempt::STATUS_FAILED, 'stale_creating_failed');

                    continue;
                }

                $sameChannel = $this->isSameChannel($activeAttempt, $method, $normalizedBank);
                $sameAmount = $this->amountMatches($activeAttempt->amount, $lockedTransaction->remaining_amount);

                if ($sameChannel && $sameAmount) {
                    return ['attempt' => $activeAttempt, 'create' => false, 'customer' => null];
                }

                $activeAttempt->update(['status' => MidtransPaymentAttempt::STATUS_SUPERSEDED]);
                $this->logDecision($activeAttempt->order_id, MidtransPaymentAttempt::STATUS_SUPERSEDED, 'superseded_by_new_attempt');
            }

            $remaining = (float) $lockedTransaction->remaining_amount;
            $amount = (int) round($remaining);
            if ($amount <= 0 || abs($remaining - $amount) >= 0.001) {
                throw new RuntimeException('Sisa tagihan harus berupa nominal Rupiah bulat.');
            }

            $attempt = MidtransPaymentAttempt::create([
                'transaction_id' => $lockedTransaction->id,
                'order_id' => $lockedTransaction->invoice_number.'-'.Str::ulid(),
                'amount' => $amount,
                'payment_method' => $method,
                'bank' => $normalizedBank,
                'status' => MidtransPaymentAttempt::STATUS_CREATING,
            ]);

            return [
                'attempt' => $attempt,
                'create' => true,
                'customer' => $this->customerPayload($lockedTransaction),
            ];
        });

        /** @var MidtransPaymentAttempt $attempt */
        $attempt = $reserved['attempt'];
        if (! $reserved['create']) {
            return $attempt;
        }

        try {
            $response = $attempt->payment_method === 'transfer'
                ? $this->gateway->createVirtualAccount($attempt->order_id, (int) $attempt->amount, (string) $attempt->bank, $reserved['customer'])
                : $this->gateway->createQris($attempt->order_id, (int) $attempt->amount, $reserved['customer']);
        } catch (ConnectionException) {
            $attempt->update(['status' => MidtransPaymentAttempt::STATUS_UNKNOWN]);
            $this->logDecision($attempt->order_id, 'unknown', 'charge_connection_error');

            throw new RuntimeException('Koneksi ke Midtrans terganggu. Silakan coba beberapa saat lagi.');
        } catch (RequestException $exception) {
            $attempt->update(['status' => MidtransPaymentAttempt::STATUS_FAILED]);
            $this->logDecision($attempt->order_id, (string) $exception->response->status(), 'charge_rejected');

            throw new RuntimeException('Midtrans belum dapat membuat pembayaran. Silakan coba kembali.');
        } catch (Throwable) {
            $attempt->update(['status' => MidtransPaymentAttempt::STATUS_FAILED]);
            $this->logDecision($attempt->order_id, 'error', 'charge_failed');

            throw new RuntimeException('Midtrans belum dapat membuat pembayaran. Silakan coba kembali.');
        }

        if (($response['order_id'] ?? null) !== $attempt->order_id
            || ! $this->amountMatches($response['gross_amount'] ?? null, $attempt->amount)) {
            $attempt->update(['status' => MidtransPaymentAttempt::STATUS_FAILED]);
            $this->logDecision($attempt->order_id, (string) ($response['transaction_status'] ?? 'unknown'), 'charge_response_mismatch');

            throw new RuntimeException('Respons pembayaran Midtrans tidak cocok dengan tagihan.');
        }

        $actions = collect($response['actions'] ?? []);
        $qrAction = $actions->firstWhere('name', 'generate-qr-code')
            ?? $actions->firstWhere('name', 'generate-qr-code-v2');
        $va = $response['va_numbers'][0] ?? [];
        $status = strtolower((string) ($response['transaction_status'] ?? MidtransPaymentAttempt::STATUS_PENDING));

        $defaultExpiryMinutes = $attempt->payment_method === 'transfer'
            ? max(1, (int) config('payment.midtrans.va_expiry_minutes', 1440))
            : max(1, (int) config('payment.midtrans.qris_expiry_minutes', 15));

        $expiresAt = isset($response['expiry_time'])
            ? Carbon::parse((string) $response['expiry_time'])
            : now()->addMinutes($defaultExpiryMinutes);

        $attempt->update([
            'midtrans_transaction_id' => $response['transaction_id'] ?? null,
            'status' => $status === MidtransPaymentAttempt::STATUS_PENDING ? $status : MidtransPaymentAttempt::STATUS_PENDING,
            'qr_code_url' => $qrAction['url'] ?? null,
            'qr_string' => $response['qr_string'] ?? null,
            'va_number' => $va['va_number'] ?? $response['permata_va_number'] ?? null,
            'expires_at' => $expiresAt,
            'gateway_payload' => $this->safePayload($response),
        ]);

        $this->logDecision($attempt->order_id, MidtransPaymentAttempt::STATUS_PENDING, 'charge_created');

        return $attempt->fresh();
    }

    /**
     * Handle incoming Midtrans HTTP notification webhook safely and idempotently.
     *
     * @param  array<string, mixed>  $notification
     * @return array{http_status: int, status: string, message: string}
     */
    public function handleNotification(array $notification): array
    {
        $orderId = (string) ($notification['order_id'] ?? '');
        $incomingStatus = strtolower((string) ($notification['transaction_status'] ?? 'unknown'));

        if (! $this->signatureIsValid($notification)) {
            $this->logDecision($orderId !== '' ? $orderId : 'missing', $incomingStatus, 'webhook_invalid_signature');

            return [
                'http_status' => 403,
                'status' => 'error',
                'message' => 'Signature tidak valid.',
            ];
        }

        $attempt = MidtransPaymentAttempt::where('order_id', $orderId)->first();
        if (! $attempt) {
            $this->logDecision($orderId, $incomingStatus, 'webhook_order_not_found');

            return [
                'http_status' => 404,
                'status' => 'error',
                'message' => 'Order pembayaran tidak ditemukan.',
            ];
        }

        if (! $this->amountMatches($notification['gross_amount'] ?? null, $attempt->amount)) {
            $this->logDecision($orderId, $incomingStatus, 'webhook_amount_mismatch');

            return [
                'http_status' => 422,
                'status' => 'error',
                'message' => 'Nominal pembayaran tidak cocok.',
            ];
        }

        if ($this->isTerminal($attempt->status)) {
            $this->logDecision($orderId, $attempt->status, 'webhook_duplicate_ignored');

            return [
                'http_status' => 200,
                'status' => 'ok',
                'message' => 'Notifikasi sudah diproses.',
            ];
        }

        $incomingFraud = strtolower((string) ($notification['fraud_status'] ?? ''));
        if ($incomingFraud !== '' && $incomingFraud !== 'accept') {
            if ($incomingFraud === 'deny') {
                $this->applyProviderStatus($attempt, array_merge($notification, ['transaction_status' => 'deny']));
            }
            $this->logDecision($orderId, $incomingStatus, 'webhook_fraud_not_accepted');

            return [
                'http_status' => 200,
                'status' => 'ok',
                'message' => 'Status fraud dicatat.',
            ];
        }

        if (in_array($incomingStatus, ['settlement', 'capture'], true)) {
            try {
                $verifiedStatus = $this->gateway->getStatus($attempt->order_id);
            } catch (ConnectionException) {
                $this->logDecision($orderId, $incomingStatus, 'webhook_get_status_connection_error');

                return [
                    'http_status' => 503,
                    'status' => 'error',
                    'message' => 'Gagal memverifikasi status ke Midtrans.',
                ];
            } catch (RequestException $exception) {
                $code = $exception->response->status();
                $this->logDecision($orderId, (string) $code, 'webhook_get_status_http_error');

                return [
                    'http_status' => $code === 404 ? 404 : 502,
                    'status' => 'error',
                    'message' => 'Verifikasi status Midtrans gagal.',
                ];
            } catch (Throwable) {
                $this->logDecision($orderId, 'error', 'webhook_get_status_unexpected_error');

                return [
                    'http_status' => 503,
                    'status' => 'error',
                    'message' => 'Terjadi gangguan saat verifikasi status.',
                ];
            }

            if (($verifiedStatus['order_id'] ?? null) !== $attempt->order_id
                || ! $this->amountMatches($verifiedStatus['gross_amount'] ?? null, $attempt->amount)) {
                $this->logDecision($orderId, (string) ($verifiedStatus['transaction_status'] ?? 'unknown'), 'webhook_verified_mismatch');

                return [
                    'http_status' => 422,
                    'status' => 'error',
                    'message' => 'Data verifikasi Midtrans tidak cocok.',
                ];
            }

            $this->applyProviderStatus($attempt, $verifiedStatus);
            $this->logDecision($orderId, (string) ($verifiedStatus['transaction_status'] ?? $incomingStatus), 'webhook_settlement_processed');

            return [
                'http_status' => 200,
                'status' => 'ok',
                'message' => 'Pembayaran berhasil diproses.',
            ];
        }

        $this->applyProviderStatus($attempt, $notification);
        $this->logDecision($orderId, $incomingStatus, 'webhook_status_updated');

        return [
            'http_status' => 200,
            'status' => 'ok',
            'message' => 'Status diperbarui.',
        ];
    }

    /**
     * Fetch provider status at most once per attempt in each 10-second window.
     */
    public function refresh(MidtransPaymentAttempt $attempt): MidtransPaymentAttempt
    {
        if ($this->isTerminal($attempt->status)) {
            return $attempt;
        }

        if ($attempt->status === MidtransPaymentAttempt::STATUS_CREATING
            && $attempt->created_at?->gt(now()->subSeconds(10))) {
            return $attempt;
        }

        $throttleKey = 'midtrans-status-throttle:'.$attempt->id;
        if (! Cache::add($throttleKey, true, now()->addSeconds(10))) {
            return $attempt->fresh();
        }

        $lock = Cache::lock('midtrans-status-lock:'.$attempt->id, 15);
        if (! $lock->get()) {
            return $attempt->fresh();
        }

        try {
            $status = $this->gateway->getStatus($attempt->order_id);
            if (($status['order_id'] ?? null) !== $attempt->order_id
                || ! $this->amountMatches($status['gross_amount'] ?? null, $attempt->amount)) {
                $this->logDecision($attempt->order_id, (string) ($status['transaction_status'] ?? 'unknown'), 'status_response_mismatch');

                return $attempt->fresh();
            }

            $this->applyProviderStatus($attempt, $status);
            $attempt->update(['last_status_checked_at' => now()]);
        } catch (RequestException $exception) {
            if ($exception->response->status() === 404 && $attempt->status === MidtransPaymentAttempt::STATUS_UNKNOWN) {
                $attempt->update([
                    'status' => MidtransPaymentAttempt::STATUS_FAILED,
                    'last_status_checked_at' => now(),
                ]);
            }
            $this->logDecision($attempt->order_id, (string) $exception->response->status(), 'status_check_http_error');
        } catch (ConnectionException) {
            $this->logDecision($attempt->order_id, 'connection_error', 'status_check_network_error');
        } catch (Throwable) {
            $this->logDecision($attempt->order_id, 'error', 'status_check_error');
        } finally {
            $lock->release();
        }

        return $attempt->fresh();
    }

    /**
     * Mark any active Midtrans attempts for a transaction as superseded (e.g., when settled by cash).
     */
    public function supersedeActiveAttempts(Transaction $transaction, string $reason = 'settled_manually'): void
    {
        $activeAttempts = MidtransPaymentAttempt::where('transaction_id', $transaction->id)
            ->whereIn('status', [
                MidtransPaymentAttempt::STATUS_CREATING,
                MidtransPaymentAttempt::STATUS_PENDING,
                MidtransPaymentAttempt::STATUS_UNKNOWN,
            ])
            ->get();

        foreach ($activeAttempts as $attempt) {
            $attempt->update(['status' => MidtransPaymentAttempt::STATUS_SUPERSEDED]);
            $this->logDecision($attempt->order_id, MidtransPaymentAttempt::STATUS_SUPERSEDED, $reason);

            if ($attempt->midtrans_transaction_id !== null) {
                try {
                    $this->gateway->cancel($attempt->order_id);
                } catch (Throwable) {
                    // Best-effort remote cancellation; local status is already superseded.
                }
            }
        }
    }

    /** @param array<string, mixed> $status */
    public function applyProviderStatus(MidtransPaymentAttempt $attempt, array $status): bool
    {
        $dispatch = false;
        $transactionId = $attempt->transaction_id;

        DB::transaction(function () use ($attempt, $status, &$dispatch, $transactionId) {
            $lockedAttempt = MidtransPaymentAttempt::whereKey($attempt->id)->lockForUpdate()->firstOrFail();
            if ($this->isTerminal($lockedAttempt->status)) {
                return;
            }

            $providerStatus = strtolower((string) ($status['transaction_status'] ?? 'unknown'));
            $fraudStatus = strtolower((string) ($status['fraud_status'] ?? ''));
            $safePayload = $this->safePayload($status);

            if (in_array($providerStatus, ['settlement', 'capture'], true)
                && ($fraudStatus === '' || $fraudStatus === 'accept')
                && (string) ($status['status_code'] ?? '') === '200') {
                $transaction = Transaction::whereKey($transactionId)->lockForUpdate()->firstOrFail();

                if ($transaction->payment_status === Transaction::PAYMENT_LUNAS
                    || (float) $transaction->remaining_amount <= 0) {
                    $lockedAttempt->update([
                        'status' => MidtransPaymentAttempt::STATUS_SUPERSEDED,
                        'gateway_payload' => $safePayload,
                    ]);
                    $this->logDecision($lockedAttempt->order_id, $providerStatus, 'superseded_transaction_already_paid');

                    return;
                }

                if (! $this->amountMatches($lockedAttempt->amount, $transaction->remaining_amount)) {
                    $lockedAttempt->update([
                        'status' => MidtransPaymentAttempt::STATUS_REVIEW,
                        'gateway_payload' => $safePayload,
                    ]);
                    $this->logDecision($lockedAttempt->order_id, $providerStatus, 'remaining_amount_changed_review_required');

                    return;
                }

                $this->orderService->processSettlement(
                    $transaction,
                    (float) $lockedAttempt->amount,
                    $lockedAttempt->payment_method,
                    null,
                    'Pembayaran Midtrans '.$lockedAttempt->order_id,
                );

                $lockedAttempt->update([
                    'status' => $providerStatus,
                    'midtrans_transaction_id' => $status['transaction_id'] ?? $lockedAttempt->midtrans_transaction_id,
                    'gateway_payload' => $safePayload,
                    'paid_at' => now(),
                ]);
                $dispatch = true;

                return;
            }

            $mapped = match ($providerStatus) {
                'pending' => ($lockedAttempt->expires_at !== null && $lockedAttempt->expires_at->lte(now()))
                    ? MidtransPaymentAttempt::STATUS_EXPIRED
                    : MidtransPaymentAttempt::STATUS_PENDING,
                'expire' => MidtransPaymentAttempt::STATUS_EXPIRED,
                'cancel' => MidtransPaymentAttempt::STATUS_CANCELLED,
                'deny' => MidtransPaymentAttempt::STATUS_DENIED,
                'failure' => MidtransPaymentAttempt::STATUS_FAILED,
                default => $lockedAttempt->status,
            };

            $lockedAttempt->update([
                'status' => $mapped,
                'midtrans_transaction_id' => $status['transaction_id'] ?? $lockedAttempt->midtrans_transaction_id,
                'gateway_payload' => $safePayload,
            ]);
        });

        if ($dispatch) {
            $transaction = Transaction::with(['customer.user', 'items'])->find($transactionId);
            if ($transaction) {
                RealtimeBroadcaster::dispatch(new PembayaranDiperbarui($transaction));
            }
        }

        return $dispatch;
    }

    public function signatureIsValid(array $notification): bool
    {
        $signatureSecret = (string) config('payment.midtrans.signature_key');
        if ($signatureSecret === '') {
            return false;
        }

        $expected = hash('sha512',
            (string) ($notification['order_id'] ?? '').
            (string) ($notification['status_code'] ?? '').
            (string) ($notification['gross_amount'] ?? '').
            $signatureSecret
        );

        return isset($notification['signature_key'])
            && hash_equals($expected, (string) $notification['signature_key']);
    }

    public function amountMatches(mixed $actual, mixed $expected): bool
    {
        if (! is_numeric($actual) || ! is_numeric($expected)) {
            return false;
        }

        return number_format((float) $actual, 2, '.', '') === number_format((float) $expected, 2, '.', '');
    }

    /** @return array<string, mixed> */
    public function publicData(MidtransPaymentAttempt $attempt): array
    {
        return [
            'id' => $attempt->id,
            'order_id' => $attempt->order_id,
            'amount' => (float) $attempt->amount,
            'payment_method' => $attempt->payment_method,
            'bank' => $attempt->bank,
            'status' => $attempt->status,
            'is_expired' => $attempt->isExpired(),
            'qr_code_url' => $attempt->qr_code_url,
            'qr_string' => $attempt->qr_string,
            'va_number' => $attempt->va_number,
            'expires_at' => $attempt->expires_at?->toIso8601String(),
            'expires_at_formatted' => $attempt->expires_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i').' WIB',
            'sandbox' => ! config('payment.midtrans.is_production'),
        ];
    }

    public function logDecision(string $orderId, string $status, string $decision): void
    {
        Log::info('Midtrans payment decision', [
            'order_id' => $orderId,
            'status' => $status,
            'decision' => $decision,
        ]);
    }

    private function isSameChannel(MidtransPaymentAttempt $attempt, string $method, ?string $bank): bool
    {
        if ($method === 'transfer') {
            return $attempt->payment_method === 'transfer' && $attempt->bank === $bank;
        }

        return in_array($attempt->payment_method, ['qris', 'ewallet'], true);
    }

    private function cancelRemoteBeforeReplace(MidtransPaymentAttempt $attempt): void
    {
        try {
            $this->gateway->cancel($attempt->order_id);
            $attempt->update(['status' => MidtransPaymentAttempt::STATUS_CANCELLED]);
            $this->logDecision($attempt->order_id, MidtransPaymentAttempt::STATUS_CANCELLED, 'cancelled_for_method_switch');
        } catch (RequestException $exception) {
            if ($exception->response->status() === 412) {
                try {
                    $status = $this->gateway->getStatus($attempt->order_id);
                    $this->applyProviderStatus($attempt, $status);
                } catch (Throwable) {
                    // Ignore secondary status failure; DB lock phase will supersede if still unpaid.
                }
            }
            $this->logDecision($attempt->order_id, (string) $exception->response->status(), 'cancel_before_replace_http');
        } catch (Throwable) {
            $this->logDecision($attempt->order_id, 'error', 'cancel_before_replace_failed');
        }
    }

    private function isTerminal(string $status): bool
    {
        return in_array($status, [
            MidtransPaymentAttempt::STATUS_SETTLEMENT,
            MidtransPaymentAttempt::STATUS_CAPTURE,
            MidtransPaymentAttempt::STATUS_EXPIRED,
            MidtransPaymentAttempt::STATUS_CANCELLED,
            MidtransPaymentAttempt::STATUS_DENIED,
            MidtransPaymentAttempt::STATUS_FAILED,
            MidtransPaymentAttempt::STATUS_SUPERSEDED,
            MidtransPaymentAttempt::STATUS_REVIEW,
        ], true);
    }

    /** @return array<string, mixed> */
    private function customerPayload(Transaction $transaction): array
    {
        $customer = $transaction->customer;
        $user = $customer?->user;
        $parts = preg_split('/\s+/', trim((string) ($customer?->name ?? 'Pelanggan'))) ?: ['Pelanggan'];
        $firstName = array_shift($parts) ?: 'Pelanggan';

        return array_filter([
            'first_name' => $firstName,
            'last_name' => implode(' ', $parts) ?: null,
            'email' => $user?->email,
            'phone' => $customer?->phone,
        ], static fn ($value) => $value !== null && $value !== '');
    }

    /**
     * @param  array<string, mixed>  $response
     * @return array<string, mixed>
     */
    private function safePayload(array $response): array
    {
        return array_filter([
            'status_code' => $response['status_code'] ?? null,
            'transaction_status' => $response['transaction_status'] ?? null,
            'payment_type' => $response['payment_type'] ?? null,
            'transaction_id' => $response['transaction_id'] ?? null,
            'expiry_time' => $response['expiry_time'] ?? null,
        ], static fn ($value) => $value !== null);
    }
}
