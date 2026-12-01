<?php

namespace App\Http\Controllers;

use App\Models\MidtransPaymentAttempt;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Payment\MidtransPaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class MidtransPaymentController extends Controller
{
    public function __construct(
        private readonly MidtransPaymentService $paymentService,
    ) {}

    /**
     * Initiate or reuse an active Midtrans payment attempt (QRIS or VA) for a transaction.
     */
    public function initiate(Request $request, Transaction $transaction): JsonResponse
    {
        $user = $request->user();
        if (! $user || ! $this->canAccessTransaction($user, $transaction)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Anda tidak memiliki hak akses untuk membuat pembayaran transaksi ini.',
            ], 403);
        }

        $validated = $request->validate([
            'payment_method' => ['required', 'string', 'in:qris,ewallet,transfer'],
            'bank' => ['nullable', 'required_if:payment_method,transfer', 'string', 'in:bca,bni,bri,permata,cimb'],
        ]);

        try {
            $attempt = $this->paymentService->initiate(
                $transaction,
                $validated['payment_method'],
                $validated['bank'] ?? null,
            );
        } catch (RuntimeException $exception) {
            return response()->json([
                'status' => 'error',
                'message' => $exception->getMessage(),
            ], 422);
        }

        $freshTx = $transaction->fresh();

        return response()->json([
            'status' => 'success',
            'data' => [
                'attempt' => $this->paymentService->publicData($attempt),
                'transaction' => $this->transactionSummary($freshTx),
            ],
        ]);
    }

    /**
     * Poll and refresh Midtrans status (throttled per attempt to 10s on server).
     */
    public function status(Request $request, MidtransPaymentAttempt $attempt): JsonResponse
    {
        $attempt->loadMissing('transaction.customer');
        $transaction = $attempt->transaction;
        $user = $request->user();

        if (! $user || ! $transaction || ! $this->canAccessTransaction($user, $transaction)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Anda tidak memiliki hak akses untuk melihat status pembayaran ini.',
            ], 403);
        }

        $refreshed = $this->paymentService->refresh($attempt);
        $freshTx = $transaction->fresh();

        return response()->json([
            'status' => 'success',
            'data' => [
                'attempt' => $this->paymentService->publicData($refreshed),
                'transaction' => $this->transactionSummary($freshTx),
            ],
        ]);
    }

    /**
     * Handle Midtrans HTTP notification webhook (POST /api/midtrans/notification).
     */
    public function notification(Request $request): JsonResponse
    {
        $result = $this->paymentService->handleNotification($request->all());

        return response()->json([
            'status' => $result['status'],
            'message' => $result['message'],
        ], $result['http_status']);
    }

    private function canAccessTransaction(User $user, Transaction $transaction): bool
    {
        if (! $user->is_active || $user->approval_status !== 'approved') {
            return false;
        }

        if (in_array($user->role, [User::ROLE_OWNER, User::ROLE_KASIR], true)) {
            return true;
        }

        if ($user->role === User::ROLE_PELANGGAN) {
            $transaction->loadMissing('customer');

            return $transaction->customer !== null
                && (int) $transaction->customer->user_id === (int) $user->id;
        }

        return false;
    }

    /** @return array<string, mixed> */
    private function transactionSummary(Transaction $transaction): array
    {
        return [
            'id' => $transaction->id,
            'invoice_number' => $transaction->invoice_number,
            'grand_total' => (float) $transaction->grand_total,
            'paid_amount' => (float) $transaction->paid_amount,
            'remaining_amount' => (float) $transaction->remaining_amount,
            'payment_method' => $transaction->payment_method,
            'payment_status' => $transaction->payment_status,
            'payment_status_label' => $transaction->payment_status_label,
        ];
    }
}
