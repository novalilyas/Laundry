<?php

namespace App\Http\Controllers;

use App\Events\PembayaranDiperbarui;
use App\Events\TahapanDiperbarui;
use App\Events\TransaksiDibuat;
use App\Models\Addon;
use App\Models\Customer;
use App\Models\LaundryStatusHistory;
use App\Models\Payment;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServiceMultiplier;
use App\Models\Transaction;
use App\Models\TransactionAddon;
use App\Models\TransactionItem;
use App\Models\User;
use App\Services\OrderService;
use App\Services\Payment\MidtransPaymentService;
use App\Support\RealtimeBroadcaster;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TransaksiController extends Controller
{
    /**
     * Display list of transactions for Kasir.
     */
    public function index(Request $request): View
    {
        $search = $request->input('search');
        $status = $request->input('status');
        $paymentStatus = $request->input('payment_status');

        $query = Transaction::with(['customer', 'user', 'multiplier'])->latest();

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                    ->orWhereHas('customer', function ($cq) use ($search) {
                        $cq->where('name', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    });
            });
        }

        if ($status && $status !== 'all') {
            $query->where('laundry_status', $status);
        }

        if ($paymentStatus && $paymentStatus !== 'all') {
            $query->where('payment_status', $paymentStatus);
        }

        $transactions = $query->paginate(15)->withQueryString();

        return view('kasir.transaksi.index', compact('transactions', 'search', 'status', 'paymentStatus'));
    }

    /**
     * Display POS creation page.
     */
    public function pos(): View
    {
        $customers = Customer::orderBy('name')->get();
        $categories = ServiceCategory::with(['services' => function ($q) {
            $q->where('is_active', true);
        }])->get();
        $multipliers = ServiceMultiplier::where('is_active', true)->get();
        $addons = Addon::where('is_active', true)->get();

        return view('kasir.transaksi.pos', compact('customers', 'categories', 'multipliers', 'addons'));
    }

    /**
     * Store new transaction from POS.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_mode' => ['required', 'in:existing,new'],
            'customer_id' => ['nullable', 'required_if:customer_mode,existing', 'exists:customers,id'],
            'new_customer_name' => ['nullable', 'required_if:customer_mode,new', 'string', 'max:150'],
            'new_customer_phone' => ['nullable', 'required_if:customer_mode,new', 'string', 'max:30'],
            'new_customer_email' => ['nullable', 'email', 'max:255'],
            'new_customer_address' => ['nullable', 'string', 'max:500'],
            'order_type' => ['required', 'in:kiloan,satuan,campuran'],
            'service_multiplier_id' => ['required', 'exists:service_multipliers,id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.service_id' => ['required', 'exists:services,id'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.1'],
            'items.*.notes' => ['nullable', 'string', 'max:255'],
            'addons' => ['nullable', 'array'],
            'addons.*' => ['exists:addons,id'],
            'paid_amount' => ['required', 'numeric', 'min:0'],
            'payment_method' => ['required', 'in:tunai,transfer,qris,ewallet'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            DB::beginTransaction();

            // 1. Resolve Customer
            if ($validated['customer_mode'] === 'new') {
                $matchedUser = null;
                if (! empty($validated['new_customer_email'])) {
                    $matchedUser = User::where('email', $validated['new_customer_email'])
                        ->where('role', User::ROLE_PELANGGAN)
                        ->whereNotNull('email_verified_at')
                        ->first();
                }

                if ($matchedUser && $matchedUser->customer) {
                    $customer = $matchedUser->customer;
                } else {
                    $customer = Customer::create([
                        'user_id' => $matchedUser?->id,
                        'name' => $validated['new_customer_name'],
                        'phone' => $validated['new_customer_phone'],
                        'address' => $validated['new_customer_address'] ?? null,
                    ]);
                }
            } else {
                $customer = Customer::findOrFail($validated['customer_id']);
            }

            // 2. Multiplier
            $multiplier = ServiceMultiplier::findOrFail($validated['service_multiplier_id']);

            // 3. Generate unique invoice number
            $invoiceNumber = 'INV-' . date('Ymd') . '-' . strtoupper(Str::random(4));
            while (Transaction::where('invoice_number', $invoiceNumber)->exists()) {
                $invoiceNumber = 'INV-' . date('Ymd') . '-' . strtoupper(Str::random(4));
            }

            // 4. Calculate Items & Production flags
            $subtotal = 0;
            $totalWeight = 0;
            $butuhCuci = false;
            $butuhKering = false;
            $butuhSetrika = false;
            $itemDataList = [];

            foreach ($validated['items'] as $itemInput) {
                $service = Service::findOrFail($itemInput['service_id']);
                $qty = (float) $itemInput['quantity'];
                $itemSubtotal = $service->base_price * $qty;

                $subtotal += $itemSubtotal;
                if ($service->unit === 'kg') {
                    $totalWeight += $qty;
                }

                if ($service->butuh_cuci) {
                    $butuhCuci = true;
                }
                if ($service->butuh_kering) {
                    $butuhKering = true;
                }
                if ($service->butuh_setrika) {
                    $butuhSetrika = true;
                }

                $itemDataList[] = [
                    'service_id' => $service->id,
                    'item_name' => $service->name,
                    'unit' => $service->unit,
                    'quantity' => $qty,
                    'unit_price' => $service->base_price,
                    'subtotal' => $itemSubtotal,
                    'butuh_cuci' => $service->butuh_cuci,
                    'butuh_kering' => $service->butuh_kering,
                    'butuh_setrika' => $service->butuh_setrika,
                    'notes' => $itemInput['notes'] ?? null,
                ];
            }

            // 5. Speed charge
            $speedCharge = 0;
            if ($multiplier->multiplier > 1.0) {
                $speedCharge = $subtotal * ($multiplier->multiplier - 1.0);
            }

            // 6. Addons
            $addonTotal = 0;
            $addonDataList = [];
            if (!empty($validated['addons'])) {
                $selectedAddons = Addon::whereIn('id', $validated['addons'])->get();
                foreach ($selectedAddons as $addon) {
                    $addonTotal += $addon->price;
                    $addonDataList[] = [
                        'addon_id' => $addon->id,
                        'addon_name' => $addon->name,
                        'price' => $addon->price,
                    ];
                }
            }

            $grandTotal = $subtotal + $speedCharge + $addonTotal;
            $isCashPayment = $validated['payment_method'] === 'tunai';
            $paidAmount = $isCashPayment ? min((float) $validated['paid_amount'], $grandTotal) : 0.0;
            $remainingAmount = max(0, $grandTotal - $paidAmount);
            $paymentStatus = $paidAmount >= $grandTotal ? Transaction::PAYMENT_LUNAS : Transaction::PAYMENT_BELUM_LUNAS;

            $estimatedCompletion = Carbon::now()->addHours($multiplier->estimated_hours);

            // 7. Create Transaction
            $transaction = Transaction::create([
                'invoice_number' => $invoiceNumber,
                'customer_id' => $customer->id,
                'user_id' => Auth::id(),
                'order_type' => $validated['order_type'],
                'service_multiplier_id' => $multiplier->id,
                'multiplier_name' => $multiplier->name,
                'multiplier_rate' => $multiplier->multiplier,
                'total_weight' => $totalWeight,
                'subtotal' => $subtotal,
                'speed_charge' => $speedCharge,
                'addon_total' => $addonTotal,
                'grand_total' => $grandTotal,
                'paid_amount' => $paidAmount,
                'remaining_amount' => $remainingAmount,
                'payment_status' => $paymentStatus,
                'payment_method' => $validated['payment_method'],
                'laundry_status' => Transaction::STATUS_ANTRIAN,
                'butuh_cuci' => $butuhCuci,
                'butuh_kering' => $butuhKering,
                'butuh_setrika' => $butuhSetrika,
                'estimated_completion_at' => $estimatedCompletion,
                'notes' => $validated['notes'] ?? null,
            ]);

            // 8. Create Transaction Items
            foreach ($itemDataList as $itemRow) {
                $itemRow['transaction_id'] = $transaction->id;
                TransactionItem::create($itemRow);
            }

            // 9. Create Transaction Addons
            foreach ($addonDataList as $addonRow) {
                $addonRow['transaction_id'] = $transaction->id;
                TransactionAddon::create($addonRow);
            }

            // 10. Record initial payment if any
            if ($paidAmount > 0) {
                Payment::create([
                    'transaction_id' => $transaction->id,
                    'user_id' => Auth::id(),
                    'payment_code' => 'PAY-' . date('Ymd') . '-' . strtoupper(Str::random(4)),
                    'amount' => $paidAmount,
                    'payment_type' => $paymentStatus === Transaction::PAYMENT_LUNAS ? 'lunas' : 'dp',
                    'payment_method' => $validated['payment_method'],
                    'status' => Payment::STATUS_VERIFIED,
                    'notes' => 'Pembayaran kasir saat pembuatan order',
                    'paid_at' => Carbon::now(),
                ]);
            }

            // 11. Record Status History
            LaundryStatusHistory::create([
                'transaction_id' => $transaction->id,
                'user_id' => Auth::id(),
                'previous_status' => null,
                'new_status' => Transaction::STATUS_ANTRIAN,
                'notes' => 'Order dibuat oleh kasir ' . Auth::user()->name,
            ]);

            DB::commit();

            RealtimeBroadcaster::dispatch(new TransaksiDibuat($transaction));

            $redirect = redirect()->route('kasir.transaksi.nota', $transaction->id)
                ->with('success', 'Transaksi ' . $transaction->invoice_number . ' berhasil disimpan!');

            if ($remainingAmount > 0) {
                $redirect->with('open_qris_modal', true);
            }

            return $redirect;
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('POS Store Error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'request' => $request->all(),
            ]);

            return back()->withInput()->with('error', 'Gagal memproses transaksi: ' . $e->getMessage());
        }
    }

    /**
     * Show detail of transaction.
     */
    public function show(Transaction $transaction): View
    {
        $transaction->load(['customer', 'user', 'multiplier', 'items.service', 'addons.addon', 'payments.user', 'statusHistories.user']);

        return view('kasir.transaksi.show', compact('transaction'));
    }

    /**
     * View / print digital receipt for Kasir.
     */
    public function nota(Transaction $transaction): View
    {
        $transaction->load(['customer', 'user', 'multiplier', 'items', 'addons', 'payments']);

        return view('kasir.transaksi.nota', compact('transaction'));
    }

    /**
     * Kasir verifies customer online web payment.
     */
    public function verifikasiPembayaran(Request $request, Transaction $transaction): RedirectResponse
    {
        $action = $request->input('action'); // 'setuju' or 'tolak'

        if (!in_array($action, ['setuju', 'tolak'], true)) {
            return back()->with('error', 'Aksi verifikasi tidak valid.');
        }

        try {
            DB::beginTransaction();

            $pendingPayment = Payment::where('transaction_id', $transaction->id)
                ->where('status', Payment::STATUS_PENDING)
                ->latest()
                ->first();

            if ($action === 'setuju') {
                $transaction->update([
                    'payment_status' => Transaction::PAYMENT_LUNAS,
                    'paid_amount' => $transaction->grand_total,
                    'remaining_amount' => 0,
                ]);

                if ($pendingPayment) {
                    $pendingPayment->update([
                        'status' => Payment::STATUS_VERIFIED,
                        'user_id' => Auth::id(),
                    ]);
                } else {
                    Payment::create([
                        'transaction_id' => $transaction->id,
                        'user_id' => Auth::id(),
                        'payment_code' => 'PAY-VERIF-' . date('Ymd') . '-' . strtoupper(Str::random(4)),
                        'amount' => $transaction->grand_total,
                        'payment_type' => 'lunas',
                        'payment_method' => $transaction->payment_method ?: 'transfer',
                        'status' => Payment::STATUS_VERIFIED,
                        'bukti_bayar' => $transaction->bukti_bayar,
                        'notes' => 'Pembayaran online diverifikasi oleh kasir ' . Auth::user()->name,
                        'paid_at' => Carbon::now(),
                    ]);
                }

                DB::commit();

                app(MidtransPaymentService::class)->supersedeActiveAttempts($transaction, 'superseded_by_kasir_verifikasi');
                RealtimeBroadcaster::dispatch(new PembayaranDiperbarui($transaction));

                return back()->with('success', 'Pembayaran invoice ' . $transaction->invoice_number . ' BERHASIL diverifikasi dan ditandai Lunas!');
            } else {
                // Tolak
                $transaction->update([
                    'payment_status' => Transaction::PAYMENT_BELUM_LUNAS,
                ]);

                if ($pendingPayment) {
                    $pendingPayment->update([
                        'status' => Payment::STATUS_REJECTED,
                        'notes' => 'Ditolak oleh kasir: ' . ($request->input('reason') ?? 'Bukti transfer tidak valid/dana belum masuk'),
                    ]);
                }

                DB::commit();

                RealtimeBroadcaster::dispatch(new PembayaranDiperbarui($transaction));

                return back()->with('warning', 'Pembayaran invoice ' . $transaction->invoice_number . ' telah DITOLAK.');
            }
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Verification Error: ' . $e->getMessage());
            return back()->with('error', 'Gagal memproses verifikasi: ' . $e->getMessage());
        }
    }

    /**
     * Settle remaining payment at pickup counter.
     */
    public function pelunasan(Request $request, Transaction $transaction): RedirectResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:1'],
            'payment_method' => ['required', 'in:tunai,transfer,qris,ewallet'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            DB::beginTransaction();

            $payAmount = (float) $validated['amount'];
            $newPaid = $transaction->paid_amount + $payAmount;
            $newRemaining = max(0, $transaction->grand_total - $newPaid);
            $newStatus = $newRemaining <= 0 ? Transaction::PAYMENT_LUNAS : Transaction::PAYMENT_BELUM_LUNAS;

            $transaction->update([
                'paid_amount' => $newPaid,
                'remaining_amount' => $newRemaining,
                'payment_status' => $newStatus,
            ]);

            Payment::create([
                'transaction_id' => $transaction->id,
                'user_id' => Auth::id(),
                'payment_code' => 'PAY-SETTLE-' . date('Ymd') . '-' . strtoupper(Str::random(4)),
                'amount' => $payAmount,
                'payment_type' => $newStatus === Transaction::PAYMENT_LUNAS ? 'pelunasan' : 'dp',
                'payment_method' => $validated['payment_method'],
                'status' => Payment::STATUS_VERIFIED,
                'notes' => $validated['notes'] ?? 'Pelunasan di kasir',
                'paid_at' => Carbon::now(),
            ]);

            DB::commit();

            if ($newStatus === Transaction::PAYMENT_LUNAS) {
                app(MidtransPaymentService::class)->supersedeActiveAttempts($transaction, 'superseded_by_kasir_pelunasan');
            }

            RealtimeBroadcaster::dispatch(new PembayaranDiperbarui($transaction));

            return back()->with('success', 'Pelunasan sebesar Rp ' . number_format($payAmount, 0, ',', '.') . ' berhasil dicatat.');
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Pelunasan Error: ' . $e->getMessage());
            return back()->with('error', 'Gagal memproses pelunasan: ' . $e->getMessage());
        }
    }

    /**
     * Mark remaining balance as paid in cash (one-click Tandai Lunas Tunai from Kasir QR modal / detail).
     */
    public function tandaiLunasTunai(
        Request $request,
        Transaction $transaction,
        OrderService $orderService,
        MidtransPaymentService $midtransPaymentService,
    ): RedirectResponse|JsonResponse {
        try {
            $settledTx = DB::transaction(function () use ($transaction, $orderService) {
                $lockedTx = Transaction::whereKey($transaction->id)->lockForUpdate()->firstOrFail();

                if ($lockedTx->payment_status === Transaction::PAYMENT_LUNAS || (float) $lockedTx->remaining_amount <= 0) {
                    throw new \InvalidArgumentException('Transaksi ini sudah berstatus Lunas.');
                }

                $orderService->processSettlement(
                    $lockedTx,
                    (float) $lockedTx->remaining_amount,
                    'tunai',
                    Auth::id(),
                    'Ditandai lunas tunai oleh kasir ' . Auth::user()->name,
                );

                return $lockedTx->fresh();
            });

            $midtransPaymentService->supersedeActiveAttempts($settledTx, 'superseded_by_kasir_lunas_tunai');
            RealtimeBroadcaster::dispatch(new PembayaranDiperbarui($settledTx));

            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'Pembayaran tunai berhasil dicatat dan transaksi ditandai Lunas.',
                    'data' => [
                        'id' => $settledTx->id,
                        'invoice_number' => $settledTx->invoice_number,
                        'grand_total' => (float) $settledTx->grand_total,
                        'paid_amount' => (float) $settledTx->paid_amount,
                        'remaining_amount' => (float) $settledTx->remaining_amount,
                        'payment_method' => $settledTx->payment_method,
                        'payment_status' => $settledTx->payment_status,
                        'payment_status_label' => $settledTx->payment_status_label,
                    ],
                ]);
            }

            return back()->with('success', 'Pembayaran tunai untuk invoice ' . $settledTx->invoice_number . ' berhasil dicatat Lunas.');
        } catch (\InvalidArgumentException $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $e->getMessage(),
                ], 422);
            }

            return back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            Log::error('Tandai Lunas Tunai Error: ' . $e->getMessage());
            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Gagal mencatat pembayaran tunai.',
                ], 500);
            }

            return back()->with('error', 'Gagal mencatat pembayaran tunai.');
        }
    }

    /**
     * Mark ready laundry as completed / picked up by customer.
     */
    public function tandaiDiambil(Transaction $transaction): RedirectResponse
    {
        if ($transaction->payment_status !== Transaction::PAYMENT_LUNAS) {
            return back()->with('error', 'Cucian belum lunas! Mohon lakukan pelunasan terlebih dahulu sebelum menyerahkan cucian.');
        }

        try {
            DB::beginTransaction();

            $prev = $transaction->laundry_status;
            $transaction->update([
                'laundry_status' => Transaction::STATUS_SELESAI,
                'picked_up_at' => Carbon::now(),
            ]);

            LaundryStatusHistory::create([
                'transaction_id' => $transaction->id,
                'user_id' => Auth::id(),
                'previous_status' => $prev,
                'new_status' => Transaction::STATUS_SELESAI,
                'notes' => 'Pakaian telah diambil oleh pelanggan melalui kasir ' . Auth::user()->name,
            ]);

            DB::commit();

            RealtimeBroadcaster::dispatch(new TahapanDiperbarui($transaction));

            return back()->with('success', 'Cucian telah diserahkan dan status berhasil diubah menjadi Selesai.');
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Tandai Diambil Error: ' . $e->getMessage());
            return back()->with('error', 'Gagal memperbarui status: ' . $e->getMessage());
        }
    }
}
