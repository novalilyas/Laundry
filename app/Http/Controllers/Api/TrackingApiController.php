<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TrackingApiController extends Controller
{
    /**
     * Public tracking endpoint.
     */
    public function show(string $invoiceNumber): JsonResponse
    {
        $transaction = Transaction::with(['customer', 'items.service', 'addons.addon', 'multiplier', 'statusHistories'])
            ->where('invoice_number', $invoiceNumber)
            ->first();

        if (!$transaction) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invoice nomor ' . $invoiceNumber . ' tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => [
                'invoice_number' => $transaction->invoice_number,
                'customer_name' => $transaction->customer->name ?? '-',
                'order_type' => $transaction->order_type,
                'multiplier_name' => $transaction->multiplier_name,
                'total_weight' => (float) $transaction->total_weight,
                'grand_total' => (float) $transaction->grand_total,
                'paid_amount' => (float) $transaction->paid_amount,
                'remaining_amount' => (float) $transaction->remaining_amount,
                'payment_status' => $transaction->payment_status,
                'payment_status_label' => $transaction->payment_status_label,
                'laundry_status' => $transaction->laundry_status,
                'laundry_status_label' => $transaction->status_label,
                'tasks' => [
                    'cuci' => [
                        'required' => (bool) $transaction->butuh_cuci,
                        'completed' => $transaction->cuci_selesai_at !== null,
                        'completed_at' => $transaction->cuci_selesai_at ? $transaction->cuci_selesai_at->toIso8601String() : null,
                    ],
                    'kering' => [
                        'required' => (bool) $transaction->butuh_kering,
                        'completed' => $transaction->kering_selesai_at !== null,
                        'completed_at' => $transaction->kering_selesai_at ? $transaction->kering_selesai_at->toIso8601String() : null,
                    ],
                    'setrika' => [
                        'required' => (bool) $transaction->butuh_setrika,
                        'completed' => $transaction->setrika_selesai_at !== null,
                        'completed_at' => $transaction->setrika_selesai_at ? $transaction->setrika_selesai_at->toIso8601String() : null,
                    ],
                ],
                'estimated_completion_at' => $transaction->estimated_completion_at ? $transaction->estimated_completion_at->toIso8601String() : null,
                'created_at' => $transaction->created_at->toIso8601String(),
                'items' => $transaction->items->map(function ($item) {
                    return [
                        'name' => $item->item_name,
                        'quantity' => (float) $item->quantity,
                        'unit' => $item->unit,
                        'unit_price' => (float) $item->unit_price,
                        'subtotal' => (float) $item->subtotal,
                    ];
                }),
            ],
        ]);
    }

    /**
     * Real-time polling endpoint for logged-in customer's active orders.
     */
    public function pelangganCucianAktif(Request $request): JsonResponse
    {
        $user = Auth::user();

        if (!$user) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthenticated',
            ], 401);
        }

        $customer = $user->customer;
        if (!$customer) {
            return response()->json([
                'status' => 'success',
                'data' => [],
            ]);
        }

        $activeOrders = Transaction::with(['items', 'multiplier'])
            ->where('customer_id', $customer->id)
            ->whereIn('laundry_status', [Transaction::STATUS_ANTRIAN, Transaction::STATUS_PROSES, Transaction::STATUS_SIAP_AMBIL])
            ->orderBy('created_at', 'desc')
            ->get();

        $data = $activeOrders->map(function ($tx) {
            return [
                'id' => $tx->id,
                'invoice_number' => $tx->invoice_number,
                'laundry_status' => $tx->laundry_status,
                'status_label' => $tx->status_label,
                'payment_status' => $tx->payment_status,
                'payment_status_label' => $tx->payment_status_label,
                'grand_total' => (float) $tx->grand_total,
                'remaining_amount' => (float) $tx->remaining_amount,
                'tasks' => [
                    'cuci' => [
                        'needed' => (bool) $tx->butuh_cuci,
                        'done' => $tx->cuci_selesai_at !== null,
                        'time' => $tx->cuci_selesai_at ? $tx->cuci_selesai_at->format('H:i') : null,
                    ],
                    'kering' => [
                        'needed' => (bool) $tx->butuh_kering,
                        'done' => $tx->kering_selesai_at !== null,
                        'time' => $tx->kering_selesai_at ? $tx->kering_selesai_at->format('H:i') : null,
                    ],
                    'setrika' => [
                        'needed' => (bool) $tx->butuh_setrika,
                        'done' => $tx->setrika_selesai_at !== null,
                        'time' => $tx->setrika_selesai_at ? $tx->setrika_selesai_at->format('H:i') : null,
                    ],
                ],
                'updated_at' => $tx->updated_at->diffForHumans(),
            ];
        });

        return response()->json([
            'status' => 'success',
            'data' => $data,
        ]);
    }
}
