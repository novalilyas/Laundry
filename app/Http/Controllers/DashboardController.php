<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = Auth::user();

        if ($user->isAdmin() || $user->isOwner()) {
            return $this->adminOwnerDashboard($user);
        }

        if ($user->isKasir()) {
            return $this->kasirDashboard($user);
        }

        return $this->petugasDashboard($user);
    }

    private function adminOwnerDashboard($user): View
    {
        // 1. Total omzet (Strictly from actual payments received!)
        $totalOmzet = Payment::sum('amount');

        // 2. Total transaksi
        $totalTransactions = Transaction::count();

        // 3. Pesanan dalam proses (masuk, dicuci, dijemur, disetrika)
        $inProgressCount = Transaction::whereIn('laundry_status', [
            Transaction::STATUS_MASUK,
            Transaction::STATUS_DICUCI,
            Transaction::STATUS_DIJEMUR,
            Transaction::STATUS_DISETRIKA,
        ])->count();

        // 4. Pesanan siap diambil
        $readyCount = Transaction::where('laundry_status', Transaction::STATUS_SIAP_AMBIL)->count();

        // 5. Total piutang (Sisa tagihan yang belum dibayar)
        $totalPiutang = Transaction::where('payment_status', Transaction::PAYMENT_BELUM_LUNAS)->sum('remaining_amount');

        // 6. Grafik omzet 7 hari terakhir
        $sevenDaysAgo = Carbon::today()->subDays(6);
        $dailyPayments = Payment::select(
            DB::raw('DATE(paid_at) as date'),
            DB::raw('SUM(amount) as total')
        )
            ->where('paid_at', '>=', $sevenDaysAgo->startOfDay())
            ->groupBy('date')
            ->orderBy('date', 'asc')
            ->pluck('total', 'date')
            ->toArray();

        $chartDates = [];
        $chartAmounts = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i)->format('Y-m-d');
            $label = Carbon::today()->subDays($i)->isoFormat('D MMM');
            $chartDates[] = $label;
            $chartAmounts[] = (float) ($dailyPayments[$date] ?? 0);
        }

        // 7. Transaksi terbaru
        $recentTransactions = Transaction::with(['customer', 'user'])
            ->latest()
            ->take(6)
            ->get();

        // 8. Statistik jenis layanan
        $kiloanCount = Transaction::where('order_type', 'kiloan')->count();
        $satuanCount = Transaction::where('order_type', 'satuan')->count();
        $campuranCount = Transaction::where('order_type', 'campuran')->count();

        return view('dashboard.admin_owner', compact(
            'user',
            'totalOmzet',
            'totalTransactions',
            'inProgressCount',
            'readyCount',
            'totalPiutang',
            'chartDates',
            'chartAmounts',
            'recentTransactions',
            'kiloanCount',
            'satuanCount',
            'campuranCount'
        ));
    }

    private function kasirDashboard($user): View
    {
        $today = Carbon::today();

        $todayTransactionsCount = Transaction::whereDate('created_at', $today)->count();
        $todayOmzet = Payment::whereDate('paid_at', $today)->sum('amount');
        $unpaidCount = Transaction::where('payment_status', Transaction::PAYMENT_BELUM_LUNAS)->count();
        $readyForPickupCount = Transaction::where('laundry_status', Transaction::STATUS_SIAP_AMBIL)->count();

        $recentTransactions = Transaction::with(['customer'])
            ->latest()
            ->take(8)
            ->get();

        return view('dashboard.kasir', compact(
            'user',
            'todayTransactionsCount',
            'todayOmzet',
            'unpaidCount',
            'readyForPickupCount',
            'recentTransactions'
        ));
    }

    private function petugasDashboard($user): View
    {
        $counts = [
            'masuk' => Transaction::where('laundry_status', Transaction::STATUS_MASUK)->count(),
            'dicuci' => Transaction::where('laundry_status', Transaction::STATUS_DICUCI)->count(),
            'dijemur' => Transaction::where('laundry_status', Transaction::STATUS_DIJEMUR)->count(),
            'disetrika' => Transaction::where('laundry_status', Transaction::STATUS_DISETRIKA)->count(),
            'siap_ambil' => Transaction::where('laundry_status', Transaction::STATUS_SIAP_AMBIL)->count(),
        ];

        $urgentOrders = Transaction::with(['customer'])
            ->whereIn('laundry_status', [
                Transaction::STATUS_MASUK,
                Transaction::STATUS_DICUCI,
                Transaction::STATUS_DIJEMUR,
                Transaction::STATUS_DISETRIKA,
            ])
            ->orderBy('estimated_completion_at', 'asc')
            ->take(10)
            ->get();

        return view('dashboard.petugas', compact('user', 'counts', 'urgentOrders'));
    }
}
