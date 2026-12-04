@extends('layouts.app')

@section('title', 'Dashboard Bisnis & Statistik')

@section('content')
<div class="space-y-6">
    <!-- Top Stat Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Total Omzet -->
        <div class="bg-slate-900/70 backdrop-blur-xl border border-slate-800/80 rounded-2xl p-5 shadow-lg relative overflow-hidden">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-semibold text-slate-400">Total Omzet (Lunas)</span>
                <div class="w-8 h-8 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 flex items-center justify-center">
                    <i data-lucide="wallet" class="w-4 h-4"></i>
                </div>
            </div>
            <div class="text-2xl font-black text-white tracking-tight">
                Rp {{ number_format($totalRevenue, 0, ',', '.') }}
            </div>
            <div class="text-[11px] text-emerald-400 mt-2 flex items-center">
                <i data-lucide="trending-up" class="w-3.5 h-3.5 mr-1"></i>
                <span>Akumulasi transaksi selesai</span>
            </div>
        </div>

        <!-- Omzet Hari Ini -->
        <div class="bg-slate-900/70 backdrop-blur-xl border border-slate-800/80 rounded-2xl p-5 shadow-lg relative overflow-hidden">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-semibold text-slate-400">Pendapatan Hari Ini</span>
                <div class="w-8 h-8 rounded-xl bg-blue-500/10 border border-blue-500/20 text-blue-400 flex items-center justify-center">
                    <i data-lucide="calendar" class="w-4 h-4"></i>
                </div>
            </div>
            <div class="text-2xl font-black text-white tracking-tight">
                Rp {{ number_format($todayRevenue, 0, ',', '.') }}
            </div>
            <div class="text-[11px] text-slate-400 mt-2">
                Bulan Ini: <strong class="text-slate-200">Rp {{ number_format($monthRevenue, 0, ',', '.') }}</strong>
            </div>
        </div>

        <!-- Total Berat Cucian -->
        <div class="bg-slate-900/70 backdrop-blur-xl border border-slate-800/80 rounded-2xl p-5 shadow-lg relative overflow-hidden">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-semibold text-slate-400">Total Berat Cucian</span>
                <div class="w-8 h-8 rounded-xl bg-indigo-500/10 border border-indigo-500/20 text-indigo-400 flex items-center justify-center">
                    <i data-lucide="scale" class="w-4 h-4"></i>
                </div>
            </div>
            <div class="text-2xl font-black text-white tracking-tight">
                {{ number_format($totalWeight, 1, ',', '.') }} <span class="text-sm font-semibold text-slate-400">Kg</span>
            </div>
            <div class="text-[11px] text-slate-400 mt-2">
                Total Order: <strong class="text-slate-200">{{ $totalOrders }} Transaksi</strong>
            </div>
        </div>

        <!-- Perlu Perhatian -->
        <div class="bg-slate-900/70 backdrop-blur-xl border border-slate-800/80 rounded-2xl p-5 shadow-lg relative overflow-hidden">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-semibold text-slate-400">Status Pembayaran</span>
                <div class="w-8 h-8 rounded-xl bg-amber-500/10 border border-amber-500/20 text-amber-400 flex items-center justify-center">
                    <i data-lucide="clock" class="w-4 h-4"></i>
                </div>
            </div>
            <div class="flex items-baseline space-x-2">
                <span class="text-2xl font-black text-amber-400">{{ $awaitingVerification }}</span>
                <span class="text-xs text-slate-400">Verifikasi Web</span>
            </div>
            <div class="text-[11px] text-slate-400 mt-2">
                Belum Lunas Kasir: <strong class="text-rose-400">{{ $pendingPayments }} order</strong>
            </div>
        </div>
    </div>

    <!-- Persetujuan Pelanggan Baru & Tambah Karyawan -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
        <!-- Persetujuan Pendaftar Pelanggan -->
        <div class="bg-slate-900/70 backdrop-blur-xl border border-slate-800/80 rounded-2xl p-5 sm:p-6 shadow-lg">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-base font-bold text-white tracking-tight">Persetujuan Pendaftar Pelanggan Baru</h2>
                    <p class="text-xs text-slate-400 mt-0.5">Tinjau pelanggan baru yang telah memverifikasi OTP email</p>
                </div>
                <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-blue-500/20 text-blue-300 border border-blue-500/30">
                    {{ $pendingCustomers->count() }} Menunggu
                </span>
            </div>

            @if($pendingCustomers->isEmpty())
                <div class="text-center py-8 rounded-xl bg-slate-800/30 border border-slate-800 text-slate-500 text-xs">
                    Belum ada pendaftar pelanggan baru yang menunggu persetujuan.
                </div>
            @else
                <div class="divide-y divide-slate-800 rounded-xl border border-slate-800 bg-slate-900/50 overflow-hidden">
                    @foreach($pendingCustomers as $applicant)
                        <div class="p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <div>
                                <div class="font-bold text-white text-sm">
                                    {{ $applicant->name }}
                                    <span class="text-[10px] ml-1 px-2 py-0.5 rounded-full bg-blue-500/20 text-blue-300 uppercase">Pelanggan</span>
                                </div>
                                <div class="text-xs text-slate-400 mt-0.5">{{ $applicant->email }} · {{ $applicant->phone ?? '-' }}</div>
                                @if($applicant->customer?->address)
                                    <div class="text-[11px] text-slate-500 mt-0.5">Alamat: {{ $applicant->customer->address }}</div>
                                @endif
                                <div class="text-[11px] text-emerald-400 mt-1">Email terverifikasi</div>
                            </div>
                            <div class="flex items-center space-x-2 shrink-0">
                                <form method="POST" action="{{ route('owner.customer-applications.update', $applicant) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="approval_status" value="approved">
                                    <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold transition">
                                        Setujui
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('owner.customer-applications.update', $applicant) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="approval_status" value="rejected">
                                    <button type="submit" class="px-4 py-2 rounded-xl bg-rose-700 hover:bg-rose-600 text-white text-xs font-bold transition">
                                        Tolak
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Form Tambah Karyawan Baru (Kasir & Petugas) -->
        <div class="bg-slate-900/70 backdrop-blur-xl border border-slate-800/80 rounded-2xl p-5 sm:p-6 shadow-lg">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-base font-bold text-white tracking-tight">Tambah Karyawan</h2>
                    <p class="text-xs text-slate-400 mt-0.5">Buat akun staf Kasir atau Petugas yang langsung aktif</p>
                </div>
                <a href="{{ route('owner.karyawan.index') }}" class="text-xs text-blue-400 hover:text-blue-300 font-semibold">
                    Kelola Karyawan →
                </a>
            </div>

            @if($errors->any())
                <div class="mb-4 p-3 rounded-xl bg-rose-950/70 border border-rose-500/40 text-rose-300 text-xs">
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('owner.karyawan.store') }}" method="POST" class="space-y-3">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">Nama Lengkap</label>
                        <input type="text" name="name" value="{{ old('name') }}" required placeholder="Nama staf" class="w-full px-3.5 py-2 rounded-xl bg-slate-800 border border-slate-700 text-white text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">Email Login</label>
                        <input type="email" name="email" value="{{ old('email') }}" required placeholder="staf@kleanglass.com" class="w-full px-3.5 py-2 rounded-xl bg-slate-800 border border-slate-700 text-white text-xs">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">Role Karyawan</label>
                        <select name="role" required class="w-full px-3.5 py-2 rounded-xl bg-slate-800 border border-slate-700 text-white text-xs">
                            <option value="kasir" {{ old('role') === 'kasir' ? 'selected' : '' }}>Kasir</option>
                            <option value="petugas" {{ old('role') === 'petugas' ? 'selected' : '' }}>Petugas</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">No. WhatsApp</label>
                        <input type="text" name="phone" value="{{ old('phone') }}" placeholder="0812xxxxxxxx" class="w-full px-3.5 py-2 rounded-xl bg-slate-800 border border-slate-700 text-white text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">Kata Sandi Awal</label>
                        <input type="password" name="password" required minlength="6" placeholder="Min. 6 karakter" class="w-full px-3.5 py-2 rounded-xl bg-slate-800 border border-slate-700 text-white text-xs">
                    </div>
                </div>

                <div class="pt-1">
                    <button type="submit" class="w-full py-2.5 rounded-xl bg-blue-600 hover:bg-blue-500 text-white font-bold text-xs shadow-lg shadow-blue-600/30 transition">
                        Tambah Karyawan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Chart & Top Services Row -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- 7-Day Revenue Trend Visualizer (Pure Local Offline CSS/SVG Bars) -->
        <div class="lg:col-span-2 bg-slate-900/70 backdrop-blur-xl border border-slate-800/80 rounded-2xl p-5 sm:p-6 shadow-lg">
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h2 class="text-base font-bold text-white tracking-tight">Tren Pendapatan 7 Hari Terakhir</h2>
                    <p class="text-xs text-slate-400 mt-0.5">Grafik harian transaksi lunas</p>
                </div>
                <div class="text-xs font-semibold px-2.5 py-1 rounded-lg bg-blue-500/10 text-blue-400 border border-blue-500/20">
                    Live Data
                </div>
            </div>

            @php
                $maxRev = max(array_merge($chartRevenues, [1]));
            @endphp

            <div class="h-56 flex items-end justify-between gap-2 sm:gap-4 pt-4 px-2 border-b border-slate-800">
                @foreach($chartDates as $idx => $d)
                    @php
                        $rev = $chartRevenues[$idx] ?? 0;
                        $heightPercent = $maxRev > 0 ? max(8, round(($rev / $maxRev) * 100)) : 8;
                    @endphp
                    <div class="flex-1 flex flex-col items-center group relative h-full justify-end">
                        <!-- Tooltip -->
                        <div class="absolute -top-8 hidden group-hover:flex px-2 py-1 bg-slate-800 border border-slate-700 text-white text-[10px] rounded shadow-lg whitespace-nowrap z-10">
                            Rp {{ number_format($rev, 0, ',', '.') }}
                        </div>
                        <div class="w-full max-w-[42px] bg-gradient-to-t from-blue-700 to-indigo-500 rounded-t-lg group-hover:from-blue-600 group-hover:to-indigo-400 transition-all duration-300 shadow-lg shadow-blue-500/20"
                            style="height: {{ $heightPercent }}%;"></div>
                    </div>
                @endforeach
            </div>

            <!-- Date Labels -->
            <div class="flex items-center justify-between gap-2 sm:gap-4 pt-2 px-2 text-[11px] text-slate-400 font-medium">
                @foreach($chartDates as $d)
                    <div class="flex-1 text-center truncate">{{ $d }}</div>
                @endforeach
            </div>
        </div>

        <!-- Top Services -->
        <div class="bg-slate-900/70 backdrop-blur-xl border border-slate-800/80 rounded-2xl p-5 sm:p-6 shadow-lg flex flex-col justify-between">
            <div>
                <h2 class="text-base font-bold text-white tracking-tight mb-1">Layanan Terlaris</h2>
                <p class="text-xs text-slate-400 mb-4">Volume cucian tertinggi pelanggan</p>

                <div class="space-y-3">
                    @forelse($topServices as $ts)
                        <div class="p-3 rounded-xl bg-slate-800/60 border border-slate-700/60 flex items-center justify-between">
                            <div class="truncate mr-2">
                                <div class="text-xs font-bold text-white truncate">{{ $ts->item_name }}</div>
                                <div class="text-[10px] text-slate-400 mt-0.5">{{ number_format($ts->total_qty, 1) }} Total Volume</div>
                            </div>
                            <div class="text-right shrink-0">
                                <div class="text-xs font-bold text-emerald-400">Rp {{ number_format($ts->total_amount, 0, ',', '.') }}</div>
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-8 text-slate-500 text-xs">Belum ada data layanan</div>
                    @endforelse
                </div>
            </div>

            <div class="mt-4 pt-4 border-t border-slate-800 text-center">
                <a href="{{ route('owner.layanan.index') }}" class="text-xs text-blue-400 hover:text-blue-300 font-semibold inline-flex items-center">
                    Kelola Katalog Layanan <i data-lucide="arrow-right" class="w-3.5 h-3.5 ml-1"></i>
                </a>
            </div>
        </div>
    </div>

    <!-- Recent Transactions Table -->
    <div class="bg-slate-900/70 backdrop-blur-xl border border-slate-800/80 rounded-2xl p-5 sm:p-6 shadow-lg">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h2 class="text-base font-bold text-white tracking-tight">Aktivitas Transaksi Terakhir</h2>
                <p class="text-xs text-slate-400 mt-0.5">Monitoring pergerakan pesanan di sistem</p>
            </div>
            <a href="{{ route('owner.laporan.index') }}" class="text-xs text-blue-400 hover:text-blue-300 font-semibold flex items-center">
                Lihat Seluruh Laporan <i data-lucide="arrow-right" class="w-3.5 h-3.5 ml-1"></i>
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-800 text-slate-400 uppercase tracking-wider text-[10px]">
                        <th class="py-3 px-3">No. Invoice</th>
                        <th class="py-3 px-3">Pelanggan</th>
                        <th class="py-3 px-3">Jenis</th>
                        <th class="py-3 px-3">Total (Rp)</th>
                        <th class="py-3 px-3">Status Bayar</th>
                        <th class="py-3 px-3">Status Laundry</th>
                        <th class="py-3 px-3">Waktu</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60">
                    @forelse($recentTransactions as $tx)
                        <tr class="hover:bg-slate-800/40 transition">
                            <td class="py-3 px-3 font-mono font-bold text-blue-400">{{ $tx->invoice_number }}</td>
                            <td class="py-3 px-3 font-medium text-white">{{ $tx->customer->name ?? '-' }}</td>
                            <td class="py-3 px-3 text-slate-300 capitalize">{{ $tx->order_type }} ({{ $tx->multiplier_name }})</td>
                            <td class="py-3 px-3 font-bold text-white">Rp {{ number_format($tx->grand_total, 0, ',', '.') }}</td>
                            <td class="py-3 px-3">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase
                                    @if($tx->payment_status === 'lunas') bg-emerald-500/20 text-emerald-300 border border-emerald-500/30
                                    @elseif($tx->payment_status === 'menunggu_verifikasi') bg-amber-500/20 text-amber-300 border border-amber-500/30
                                    @else bg-rose-500/20 text-rose-300 border border-rose-500/30
                                    @endif">
                                    {{ $tx->payment_status_label }}
                                </span>
                            </td>
                            <td class="py-3 px-3">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-800 text-slate-300 border border-slate-700">
                                    {{ $tx->status_label }}
                                </span>
                            </td>
                            <td class="py-3 px-3 text-slate-400">{{ $tx->created_at->diffForHumans() }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-slate-500">Belum ada transaksi</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
