<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\LaundryStatusHistory;
use App\Models\Payment;
use App\Models\Transaction;
use App\Models\TransactionAddon;
use App\Models\TransactionItem;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class OrderService
{
    protected PricingService $pricingService;

    public function __construct(PricingService $pricingService)
    {
        $this->pricingService = $pricingService;
    }

    /**
     * Generate unique sequential invoice number TRX-YYYYMMDD-XXXX
     */
    public function generateInvoiceNumber(): string
    {
        $todayPrefix = 'TRX-' . date('Ymd') . '-';
        $latest = Transaction::where('invoice_number', 'like', $todayPrefix . '%')
            ->orderBy('id', 'desc')
            ->first();

        if ($latest) {
            $lastSeq = (int) substr($latest->invoice_number, -4);
            $nextSeq = $lastSeq + 1;
        } else {
            $nextSeq = 1;
        }

        return $todayPrefix . str_pad($nextSeq, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Generate unique payment code PAY-YYYYMMDD-XXXX
     */
    public function generatePaymentCode(): string
    {
        $todayPrefix = 'PAY-' . date('Ymd') . '-';
        $latest = Payment::where('payment_code', 'like', $todayPrefix . '%')
            ->orderBy('id', 'desc')
            ->first();

        if ($latest) {
            $lastSeq = (int) substr($latest->payment_code, -4);
            $nextSeq = $lastSeq + 1;
        } else {
            $nextSeq = 1;
        }

        return $todayPrefix . str_pad($nextSeq, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Create order within database transaction
     */
    public function createOrder(array $data, int $userId): Transaction
    {
        return DB::transaction(function () use ($data, $userId) {
            // 1. Resolve or create customer
            $customer = null;
            if (!empty($data['customer_id'])) {
                $customer = Customer::findOrFail($data['customer_id']);
            } elseif (!empty($data['customer_phone'])) {
                $customer = Customer::firstOrCreate(
                    ['phone' => trim($data['customer_phone'])],
                    [
                        'name' => trim($data['customer_name'] ?? 'Pelanggan'),
                        'address' => $data['customer_address'] ?? null,
                    ]
                );
            } else {
                throw new InvalidArgumentException('Data pelanggan (Nama & WhatsApp) wajib diisi.');
            }

            // 2. Perform server-side calculation
            $calc = $this->pricingService->calculate($data);

            $multiplier = $calc['multiplier'];
            $now = Carbon::now();
            $estimatedCompletion = (clone $now)->addHours($multiplier->estimated_hours);

            $invoiceNumber = $this->generateInvoiceNumber();

            // 3. Create Transaction
            $transaction = Transaction::create([
                'invoice_number' => $invoiceNumber,
                'customer_id' => $customer->id,
                'user_id' => $userId,
                'order_type' => $calc['order_type'],
                'service_multiplier_id' => $multiplier->id,
                'multiplier_name' => $calc['multiplier_name'],
                'multiplier_rate' => $calc['multiplier_rate'],
                'total_weight' => $calc['total_weight'],
                'subtotal' => $calc['subtotal'],
                'speed_charge' => $calc['speed_charge'],
                'addon_total' => $calc['addon_total'],
                'grand_total' => $calc['grand_total'],
                'paid_amount' => $calc['paid_amount'],
                'remaining_amount' => $calc['remaining_amount'],
                'payment_status' => $calc['payment_status'],
                'laundry_status' => Transaction::STATUS_MASUK,
                'estimated_completion_at' => $estimatedCompletion,
                'notes' => $data['notes'] ?? null,
            ]);

            // 4. Create Transaction Items
            foreach ($calc['items'] as $item) {
                TransactionItem::create([
                    'transaction_id' => $transaction->id,
                    'service_id' => $item['service_id'],
                    'item_name' => $item['item_name'],
                    'unit' => $item['unit'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'subtotal' => $item['subtotal'],
                    'notes' => $item['notes'] ?? null,
                ]);
            }

            // 5. Create Transaction Add-ons
            foreach ($calc['addons'] as $ad) {
                TransactionAddon::create([
                    'transaction_id' => $transaction->id,
                    'addon_id' => $ad['addon_id'],
                    'addon_name' => $ad['addon_name'],
                    'price' => $ad['price'],
                ]);
            }

            // 6. Record Initial Payment (if paid_amount > 0)
            if ($calc['paid_amount'] > 0) {
                Payment::create([
                    'transaction_id' => $transaction->id,
                    'user_id' => $userId,
                    'payment_code' => $this->generatePaymentCode(),
                    'amount' => $calc['paid_amount'],
                    'payment_type' => $calc['payment_status'] === Transaction::PAYMENT_LUNAS ? 'lunas' : 'dp',
                    'payment_method' => $data['payment_method'] ?? 'cash',
                    'notes' => $data['payment_notes'] ?? ($calc['payment_status'] === Transaction::PAYMENT_LUNAS ? 'Pembayaran Lunas saat transaksi dibuat' : 'Pembayaran Uang Muka (DP)'),
                    'paid_at' => $now,
                ]);
            }

            // 7. Initial Laundry Status History
            LaundryStatusHistory::create([
                'transaction_id' => $transaction->id,
                'user_id' => $userId,
                'previous_status' => null,
                'new_status' => Transaction::STATUS_MASUK,
                'notes' => 'Pesanan baru diterima di kasir',
            ]);

            return $transaction;
        });
    }

    /**
     * Process Settlement / Pelunasan
     */
    public function processSettlement(Transaction $transaction, float $amount, string $paymentMethod, ?int $userId = null, ?string $notes = null): Payment
    {
        return DB::transaction(function () use ($transaction, $amount, $paymentMethod, $userId, $notes) {
            if ($transaction->payment_status === Transaction::PAYMENT_LUNAS) {
                throw new InvalidArgumentException('Transaksi ini sudah lunas.');
            }

            if ($amount <= 0) {
                throw new InvalidArgumentException('Nominal pelunasan harus lebih besar dari 0.');
            }

            $currentRemaining = (float) $transaction->remaining_amount;
            $payAmount = min($amount, $currentRemaining);

            $newPaidTotal = round((float) $transaction->paid_amount + $payAmount, 2);
            $newRemaining = max(0, round((float) $transaction->grand_total - $newPaidTotal, 2));
            $isNowLunas = $newRemaining == 0;

            $transaction->update([
                'paid_amount' => $newPaidTotal,
                'remaining_amount' => $newRemaining,
                'payment_status' => $isNowLunas ? Transaction::PAYMENT_LUNAS : Transaction::PAYMENT_BELUM_LUNAS,
                'payment_method' => $paymentMethod,
            ]);

            $payment = Payment::create([
                'transaction_id' => $transaction->id,
                'user_id' => $userId,
                'payment_code' => $this->generatePaymentCode(),
                'amount' => $payAmount,
                'payment_type' => $isNowLunas ? 'pelunasan' : 'dp',
                'payment_method' => $paymentMethod,
                'status' => Payment::STATUS_VERIFIED,
                'notes' => $notes ?? 'Pelunasan sisa tagihan laundry',
                'paid_at' => Carbon::now(),
            ]);

            return $payment;
        });
    }

    /**
     * Update operational status with sequence validation
     */
    public function updateStatus(Transaction $transaction, string $newStatus, int $userId, ?string $notes = null): bool
    {
        if (!array_key_exists($newStatus, Transaction::STATUSES)) {
            throw new InvalidArgumentException('Status laundry tidak valid.');
        }

        if ($transaction->laundry_status === $newStatus) {
            return false;
        }

        if (!$transaction->canTransitionTo($newStatus)) {
            throw new InvalidArgumentException(
                "Perubahan status tidak diperbolehkan dari [{$transaction->status_label}] langsung ke [" . (Transaction::STATUSES[$newStatus] ?? $newStatus) . "]."
            );
        }

        // If transitioning to 'diambil', ensure pickup date is saved and optionally warn/check payment
        DB::transaction(function () use ($transaction, $newStatus, $userId, $notes) {
            $prev = $transaction->laundry_status;

            $updateData = ['laundry_status' => $newStatus];
            if ($newStatus === Transaction::STATUS_DIAMBIL) {
                $updateData['picked_up_at'] = Carbon::now();
            }

            $transaction->update($updateData);

            LaundryStatusHistory::create([
                'transaction_id' => $transaction->id,
                'user_id' => $userId,
                'previous_status' => $prev,
                'new_status' => $newStatus,
                'notes' => $notes ?? 'Pembaruan status operasional oleh petugas',
            ]);
        });

        return true;
    }
}
