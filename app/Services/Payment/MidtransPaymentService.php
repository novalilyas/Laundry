<?php

namespace App\Services\Payment;

use App\Events\PembayaranDiperbarui;
use App\Models\MidtransPaymentAttempt;
use App\Models\Transaction;
use App\Services\OrderService;
use App\Support\RealtimeBroadcaster;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use RuntimeException;
use Throwable;

class MidtransPaymentService
{
    private const BANKS = ['bca', 'bni', 'bri', 'permata', 'cimb'];

    public function __construct(
        private readonly PaymentGateway $gateway,
        private readonly OrderService $orderService,
    ) {}

    public function initiate(Transaction $transaction, string $method, ?string $bank = null): MidtransPaymentAttempt
    {
        if (! in_array($method, ['qris', 'ewallet', 'transfer'], true)) {
            throw new RuntimeException('Metode pembayaran Midtrans tidak valid.');
        }

        if ($method === 'transfer' && ! in_array($bank, self::BANKS, true)) {
            throw new RuntimeException('Pilih bank Virtual Account yang tersedia.');
        }

        $reserved = DB::transaction(function () use ($transaction, $method, $bank) {
            $lockedTransaction = Transaction::with('customer.user')
                ->lockForUpdate()
                ->findOrFail($transaction->id);

            if ($lockedTransaction->payment_status === Transaction::PAYMENT_LUNAS
                || (float) $lockedTransaction->remaining_amount <= 0) {
                throw new RuntimeException('Transaksi ini sudah lunas.');
            }

            $activeAttempt = MidtransPaymentAttempt::where('transaction_id', $lockedTransaction->id)
                ->whereIn('status', [
                    MidtransPaymentAttempt::STATUS_CREATING,
                    MidtransPaymentAttempt::STATUS_UNKNOWN,
                    MidtransPaymentAttempt::STATUS_PENDING,
                ])
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if ($activeAttempt) {
                return ['attempt' => $activeAttempt, 'create' => false, 'customer' => null];
            }

            $remaining = (float) $lockedTransaction->remaining_amount;
            $amount = (int) round($remaining);
            if ($amount <= 0 || abs($remaining - $amount) >= 0.001) {
                throw new RuntimeException('Sisa tagihan harus berupa nominal Rupiah bulat.');
            }

            $resolvedBank = $method === 'transfer' ? $bank : null;
            $attempt = MidtransPaymentAttempt::create([
                'transaction_id' => $lockedTransaction->id,
                'order_id' => $lockedTransaction->invoice_number.'-'.Str::ulid(),
                'amount' => $amount,
                'payment_method' => $method,
                'bank' => $resolvedBank,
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
                ? $this->gateway->createVirtualAccount($attempt->order_id, (int) $attempt->amount, $attempt->bank, $reserved['customer'])
                : $this->gateway->createQris($attempt->order_id, (int) $attempt->amount, $reserved['customer']);
        } catch (ConnectionException) {
            $attempt->update(['status' => MidtransPaymentAttempt::STATUS_UNKNOWN]);
            $this->logDecision($attempt->order_id, 'unknown', 'charge_connection_error');

            return $attempt->fresh();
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

        $action = collect($response['actions'] ?? [])->firstWhere('name', 'generate-qr-code');
        $va = $response['va_numbers'][0] ?? [];
        $status = strtolower((string) ($response['transaction_status'] ?? MidtransPaymentAttempt::STATUS_PENDING));

        $attempt->update([
            'midtrans_transaction_id' => $response['transaction_id'] ?? null,
            'status' => $status === MidtransPaymentAttempt::STATUS_PENDING ? $status : MidtransPaymentAttempt::STATUS_PENDING,
            'qr_code_url' => $action['url'] ?? null,
            'qr_string' => $response['qr_string'] ?? null,
            'va_number' => $va['va_number'] ?? $response['permata_va_number'] ?? null,
            'expires_at' => isset($response['expiry_time']) ? now()->parse($response['expiry_time']) : null,
            'gateway_payload' => $this->safePayload($response),
        ]);

        return $attempt->fresh();
    }

    /**
     * Fetch provider status at most once per attempt in each 10-second window.
     * The cache key limits sequential calls; the lock prevents concurrent calls.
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
                $attempt->update(['status' => MidtransPaymentAttempt::STATUS_FAILED, 'last_status_checked_at' => now()]);
                return $attempt->fresh();
            }

            throw $exception;
        } finally {
            $lock->release();
        }

        return $attempt->fresh();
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
                'pending' => MidtransPaymentAttempt::STATUS_PENDING,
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
            'qr_code_url' => $attempt->qr_code_url,
            'qr_string' => $attempt->qr_string,
            'va_number' => $attempt->va_number,
            'expires_at' => $attempt->expires_at?->toIso8601String(),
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

    /** @param array<string, mixed> $response
     *  @return array<string, mixed>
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
