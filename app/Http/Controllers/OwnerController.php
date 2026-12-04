<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Service;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class OwnerController extends Controller
{
    /**
     * Owner Dashboard with financial statistics and charts.
     */
    public function dashboard(): View
    {
        $today = Carbon::today();
        $thisMonth = Carbon::now()->startOfMonth();

        // Financial KPIs
        $totalRevenue = Transaction::where('payment_status', Transaction::PAYMENT_LUNAS)->sum('grand_total');
        $todayRevenue = Transaction::where('payment_status', Transaction::PAYMENT_LUNAS)
            ->whereDate('created_at', $today)
            ->sum('grand_total');
        $monthRevenue = Transaction::where('payment_status', Transaction::PAYMENT_LUNAS)
            ->where('created_at', '>=', $thisMonth)
            ->sum('grand_total');

        $totalWeight = Transaction::sum('total_weight');
        $totalOrders = Transaction::count();
        $pendingPayments = Transaction::where('payment_status', Transaction::PAYMENT_BELUM_LUNAS)->count();
        $awaitingVerification = Transaction::where('payment_status', Transaction::PAYMENT_MENUNGGU_VERIFIKASI)->count();

        // 7 Days Daily Revenue Chart Data
        $chartDates = [];
        $chartRevenues = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $chartDates[] = $date->translatedFormat('d M');
            $rev = Transaction::where('payment_status', Transaction::PAYMENT_LUNAS)
                ->whereDate('created_at', $date)
                ->sum('grand_total');
            $chartRevenues[] = (float) $rev;
        }

        // Top Services
        $topServices = TransactionItem::select('item_name', DB::raw('SUM(quantity) as total_qty'), DB::raw('SUM(subtotal) as total_amount'))
            ->groupBy('item_name')
            ->orderByDesc('total_qty')
            ->limit(5)
            ->get();

        // Recent Orders
        $recentTransactions = Transaction::with(['customer', 'user'])
            ->latest()
            ->limit(7)
            ->get();

        // Pending customer accounts awaiting Owner/Kasir approval
        $pendingCustomers = User::with('customer')
            ->where('role', User::ROLE_PELANGGAN)
            ->where('approval_status', 'pending')
            ->whereNotNull('email_verified_at')
            ->orderBy('created_at')
            ->get();

        return view('owner.dashboard', compact(
            'totalRevenue',
            'todayRevenue',
            'monthRevenue',
            'totalWeight',
            'totalOrders',
            'pendingPayments',
            'awaitingVerification',
            'chartDates',
            'chartRevenues',
            'topServices',
            'recentTransactions',
            'pendingCustomers'
        ));
    }

    /**
     * Display staff list (Kasir & Petugas).
     */
    public function karyawanIndex(): View
    {
        $staff = User::whereIn('role', [User::ROLE_KASIR, User::ROLE_PETUGAS])
            ->latest()
            ->paginate(15);

        return view('owner.karyawan.index', compact('staff'));
    }

    /**
     * Store new staff account.
     */
    public function karyawanStore(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:25'],
            'role' => ['required', 'in:kasir,petugas'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        try {
            User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'role' => $validated['role'],
                'password' => Hash::make($validated['password']),
                'is_active' => true,
                'approval_status' => 'approved',
                'email_verified_at' => now(),
            ]);

            return back()
                ->with('success', 'Akun staf ('.ucfirst($validated['role']).') berhasil ditambahkan dan langsung aktif.');
        } catch (\Throwable $e) {
            Log::error('Owner Create Staff Error: ' . $e->getMessage());
            return back()->withInput()->with('error', 'Gagal menambahkan staf: ' . $e->getMessage());
        }
    }

    /**
     * Update staff account.
     */
    public function karyawanUpdate(Request $request, User $user): RedirectResponse
    {
        if (!in_array($user->role, [User::ROLE_KASIR, User::ROLE_PETUGAS], true)) {
            abort(403, 'Hanya akun kasir dan petugas yang dapat dikelola di sini.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'phone' => ['nullable', 'string', 'max:25'],
            'role' => ['required', 'in:kasir,petugas'],
            'password' => ['nullable', 'string', 'min:6'],
            'is_active' => ['required', 'boolean'],
        ]);

        try {
            $data = [
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'role' => $validated['role'],
                'is_active' => (bool) $validated['is_active'],
            ];

            if (!empty($validated['password'])) {
                $data['password'] = Hash::make($validated['password']);
            }

            $user->update($data);

            return redirect()->route('owner.karyawan.index')
                ->with('success', 'Data staf ' . $user->name . ' berhasil diperbarui.');
        } catch (\Throwable $e) {
            Log::error('Owner Update Staff Error: ' . $e->getMessage());
            return back()->withInput()->with('error', 'Gagal memperbarui staf: ' . $e->getMessage());
        }
    }

    /**
     * Delete staff account.
     */
    public function karyawanDestroy(User $user): RedirectResponse
    {
        if (!in_array($user->role, [User::ROLE_KASIR, User::ROLE_PETUGAS], true)) {
            abort(403, 'Hanya akun kasir dan petugas yang dapat dihapus di sini.');
        }

        try {
            $name = $user->name;
            $user->delete();

            return redirect()->route('owner.karyawan.index')
                ->with('success', 'Akun staf ' . $name . ' berhasil dihapus.');
        } catch (\Throwable $e) {
            Log::error('Owner Delete Staff Error: ' . $e->getMessage());
            return back()->with('error', 'Gagal menghapus staf: ' . $e->getMessage());
        }
    }
}
