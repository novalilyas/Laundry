<?php

namespace App\Support;

use App\Models\Transaction;

class TransactionPayload
{
    /**
     * Build a customer-safe, single-transaction payload shared by Echo broadcasts and polling APIs.
     * Excludes payment proof paths, cashier internal metadata, and other customers' data.
     *
     * @return array<string, mixed>
     */
    public static function forRealtime(Transaction $transaction): array
    {
        $transaction->loadMissing(['customer', 'items']);

        return [
            'id' => $transaction->id,
            'invoice_number' => $transaction->invoice_number,
            'customer_name' => $transaction->customer->name ?? '-',
            'order_type' => $transaction->order_type,
            'multiplier_name' => $transaction->multiplier_name,
            'total_weight' => (float) $transaction->total_weight,
            'grand_total' => (float) $transaction->grand_total,
            'remaining_amount' => (float) $transaction->remaining_amount,
            'laundry_status' => $transaction->laundry_status,
            'status_label' => $transaction->status_label,
            'payment_status' => $transaction->payment_status,
            'payment_status_label' => $transaction->payment_status_label,
            'notes' => $transaction->notes,
            'butuh_cuci' => (bool) $transaction->butuh_cuci,
            'butuh_kering' => (bool) $transaction->butuh_kering,
            'butuh_setrika' => (bool) $transaction->butuh_setrika,
            'cuci_selesai_at' => $transaction->cuci_selesai_at?->format('H:i'),
            'kering_selesai_at' => $transaction->kering_selesai_at?->format('H:i'),
            'setrika_selesai_at' => $transaction->setrika_selesai_at?->format('H:i'),
            'tasks' => [
                'cuci' => [
                    'needed' => (bool) $transaction->butuh_cuci,
                    'done' => $transaction->cuci_selesai_at !== null,
                    'time' => $transaction->cuci_selesai_at?->format('H:i'),
                ],
                'kering' => [
                    'needed' => (bool) $transaction->butuh_kering,
                    'done' => $transaction->kering_selesai_at !== null,
                    'time' => $transaction->kering_selesai_at?->format('H:i'),
                ],
                'setrika' => [
                    'needed' => (bool) $transaction->butuh_setrika,
                    'done' => $transaction->setrika_selesai_at !== null,
                    'time' => $transaction->setrika_selesai_at?->format('H:i'),
                ],
            ],
            'items' => $transaction->items->map(static fn ($item) => [
                'item_name' => $item->item_name,
                'quantity' => (float) $item->quantity,
                'unit' => $item->unit,
            ])->values()->all(),
            'payment_url' => route('pelanggan.pembayaran.show', $transaction->invoice_number, false),
            'detail_url' => route('pelanggan.transaksi.show', $transaction->invoice_number, false),
            'updated_at' => $transaction->updated_at?->diffForHumans(),
        ];
    }
}
