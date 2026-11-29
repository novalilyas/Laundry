<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PelangganDashboardController extends Controller
{
    /**
     * Display Customer Dashboard with real-time tracking of active orders and history.
     */
    public function dashboard(): View
    {
        $user = Auth::user();
        $customer = $user->customer;

        $activeOrders = collect();
        $historyOrders = collect();

        if ($customer) {
            $activeOrders = Transaction::with(['items', 'multiplier'])
                ->where('customer_id', $customer->id)
                ->whereIn('laundry_status', [Transaction::STATUS_ANTRIAN, Transaction::STATUS_PROSES, Transaction::STATUS_SIAP_AMBIL])
                ->latest()
                ->get();

            $historyOrders = Transaction::with(['items', 'multiplier'])
                ->where('customer_id', $customer->id)
                ->where('laundry_status', Transaction::STATUS_SELESAI)
                ->latest()
                ->paginate(10);
        }

        return view('pelanggan.dashboard', compact('user', 'customer', 'activeOrders', 'historyOrders'));
    }

    /**
     * View detail of a customer's transaction.
     */
    public function showTransaksi(string $invoiceNumber): View
    {
        $user = Auth::user();
        $customer = $user->customer;

        $transaction = Transaction::with(['items.service', 'addons.addon', 'multiplier', 'payments', 'statusHistories'])
            ->where('invoice_number', $invoiceNumber)
            ->where('customer_id', $customer ? $customer->id : 0)
            ->firstOrFail();

        return view('pelanggan.transaksi_show', compact('transaction'));
    }
}
