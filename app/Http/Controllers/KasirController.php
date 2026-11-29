<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\View\View;

class KasirController extends Controller
{
    /**
     * Display Kasir Dashboard.
     */
    public function dashboard(): View
    {
        $today = Carbon::today();

        $todayOrdersCount = Transaction::whereDate('created_at', $today)->count();
        $todayCashCollected = Transaction::whereDate('created_at', $today)
            ->where('payment_status', Transaction::PAYMENT_LUNAS)
            ->sum('grand_total');

        $countAntrian = Transaction::where('laundry_status', Transaction::STATUS_ANTRIAN)->count();
        $countProses = Transaction::where('laundry_status', Transaction::STATUS_PROSES)->count();
        $countSiapAmbil = Transaction::where('laundry_status', Transaction::STATUS_SIAP_AMBIL)->count();
        $countBelumLunas = Transaction::where('payment_status', Transaction::PAYMENT_BELUM_LUNAS)->count();

        // Orders waiting for cashier verification (Customer uploaded payment proof)
        $awaitingVerification = Transaction::with(['customer', 'payments'])
            ->where('payment_status', Transaction::PAYMENT_MENUNGGU_VERIFIKASI)
            ->latest()
            ->get();

        // Recent orders
        $recentTransactions = Transaction::with(['customer', 'user'])
            ->latest()
            ->limit(10)
            ->get();

        return view('kasir.dashboard', compact(
            'todayOrdersCount',
            'todayCashCollected',
            'countAntrian',
            'countProses',
            'countSiapAmbil',
            'countBelumLunas',
            'awaitingVerification',
            'recentTransactions'
        ));
    }
}
