<?php

namespace App\Http\Controllers;

use App\Models\ApplicationSetting;
use App\Models\Transaction;
use App\Services\OrderService;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class TransactionController extends Controller
{
    protected OrderService $orderService;

    public function __construct(OrderService $orderService)
    {
        $this->orderService = $orderService;
    }

    public function index(Request $request): View
    {
        $search = $request->input('search');
        $paymentStatus = $request->input('payment_status');
        $laundryStatus = $request->input('laundry_status');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $transactions = Transaction::with(['customer', 'user'])
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('invoice_number', 'like', "%{$search}%")
                        ->orWhereHas('customer', function ($c) use ($search) {
                            $c->where('name', 'like', "%{$search}%")
                                ->orWhere('phone', 'like', "%{$search}%");
                        });
                });
            })
            ->when($paymentStatus, function ($query, $paymentStatus) {
                $query->where('payment_status', $paymentStatus);
            })
            ->when($laundryStatus, function ($query, $laundryStatus) {
                $query->where('laundry_status', $laundryStatus);
            })
            ->when($startDate, function ($query, $startDate) {
                $query->whereDate('created_at', '>=', $startDate);
            })
            ->when($endDate, function ($query, $endDate) {
                $query->whereDate('created_at', '<=', $endDate);
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('transactions.index', compact(
            'transactions',
            'search',
            'paymentStatus',
            'laundryStatus',
            'startDate',
            'endDate'
        ));
    }

    public function show(Transaction $transaction): View
    {
        $transaction->load([
            'customer',
            'user',
            'items.service',
            'addons.addon',
            'payments.user',
            'statusHistories.user',
        ]);

        return view('transactions.show', compact('transaction'));
    }

    public function receipt(Transaction $transaction): View
    {
        $transaction->load([
            'customer',
            'user',
            'items',
            'addons',
            'payments',
        ]);

        $settings = [
            'app_name' => ApplicationSetting::get('app_name', 'Klean Glass Laundry'),
            'app_tagline' => ApplicationSetting::get('app_tagline', 'Laundry & Dry Cleaning Service'),
            'app_phone' => ApplicationSetting::get('app_phone', '0812-3456-7890'),
            'app_address' => ApplicationSetting::get('app_address', 'Jl. Kebersihan No. 88, Jakarta'),
            'receipt_footer' => ApplicationSetting::get('receipt_footer', 'Terima kasih atas kunjungan Anda.'),
        ];

        return view('transactions.receipt', compact('transaction', 'settings'));
    }

    public function settle(Request $request, Transaction $transaction): RedirectResponse
    {
        $request->validate([
            'amount' => ['required', 'numeric', 'min:1'],
            'payment_method' => ['required', 'in:cash,qris,transfer'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $this->orderService->processSettlement(
                $transaction,
                (float) $request->input('amount'),
                $request->input('payment_method'),
                Auth::id(),
                $request->input('notes')
            );

            return back()->with('success', 'Pelunasan berhasil dicatat. Status pembayaran diperbarui.');
        } catch (Exception $e) {
            return back()->with('error', 'Gagal memproses pelunasan: ' . $e->getMessage());
        }
    }
}
