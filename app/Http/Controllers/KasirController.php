<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class KasirController extends Controller
{
    /**
     * Display Kasir Dashboard.
     */
    public function dashboard(): View
    {
        return view('kasir.dashboard', $this->buildDashboardData());
    }

    /**
     * JSON snapshot endpoint for Kasir live updates and 8s fallback polling.
     */
    public function dashboardApi(): JsonResponse
    {
        $data = $this->buildDashboardData();

        return response()->json([
            'status' => 'success',
            'data' => [
                'stats' => [
                    'today_orders_count' => $data['todayOrdersCount'],
                    'today_cash_collected' => (float) $data['todayCashCollected'],
                    'count_antrian' => $data['countAntrian'],
                    'count_proses' => $data['countProses'],
                    'count_siap_ambil' => $data['countSiapAmbil'],
                    'count_belum_lunas' => $data['countBelumLunas'],
                ],
                'awaiting_verification' => $data['awaitingVerification']->map(static fn (Transaction $tx) => [
                    'id' => $tx->id,
                    'invoice_number' => $tx->invoice_number,
                    'customer_name' => $tx->customer->name ?? '-',
                    'customer_phone' => $tx->customer->phone ?? '-',
                    'grand_total' => (float) $tx->grand_total,
                    'updated_at' => $tx->updated_at?->diffForHumans(),
                    'bukti_bayar_url' => $tx->bukti_bayar ? asset('storage/'.$tx->bukti_bayar) : null,
                    'verify_url' => route('kasir.transaksi.verifikasi', $tx->id, false),
                ])->values(),
                'recent_transactions' => $data['recentTransactions']->map(static fn (Transaction $tx) => [
                    'id' => $tx->id,
                    'invoice_number' => $tx->invoice_number,
                    'customer_name' => $tx->customer->name ?? '-',
                    'grand_total' => (float) $tx->grand_total,
                    'payment_status' => $tx->payment_status,
                    'payment_status_label' => $tx->payment_status_label,
                    'laundry_status' => $tx->laundry_status,
                    'status_label' => $tx->status_label,
                    'show_url' => route('kasir.transaksi.show', $tx->id, false),
                    'nota_url' => route('kasir.transaksi.nota', $tx->id, false),
                ])->values(),
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildDashboardData(): array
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

        // Pending customer accounts awaiting Kasir/Owner approval
        $pendingCustomers = User::with('customer')
            ->where('role', User::ROLE_PELANGGAN)
            ->where('approval_status', 'pending')
            ->whereNotNull('email_verified_at')
            ->orderBy('created_at')
            ->get();

        return compact(
            'todayOrdersCount',
            'todayCashCollected',
            'countAntrian',
            'countProses',
            'countSiapAmbil',
            'countBelumLunas',
            'awaitingVerification',
            'recentTransactions',
            'pendingCustomers'
        );
    }
}
