@extends('layouts.app')

@section('title', 'Dashboard Manajemen — Klean Glass Laundry')
@section('page_title', 'Dashboard Bisnis & Operasional')
@section('page_description', Auth::user()->isOwner() ? 'Ringkasan performa omzet dan metrik keuangan (Akses Baca Owner)' : 'Ringkasan metrik omzet, piutang, dan status operasional')

@section('content')
<div class="space-y-6">
    @if(Auth::user()->isOwner())
    <div class="p-3.5 bg-purple-50 border border-purple-200 rounded-xl flex items-center justify-between text-purple-900 text-xs">
        <div class="flex items-center space-x-2">
            <i data-lucide="shield-check" class="w-4 h-4 text-purple-600"></i>
            <span>Mode <strong>Owner (Pemilik Bisnis)</strong>: Anda memiliki hak akses penuh untuk membaca laporan keuangan, memantau piutang, dan analitik performa tanpa izin manipulasi transaksi operasional.</span>
        </div>
        <a href="{{ route('reports.index') }}" class="font-semibold underline hover:text-purple-700">Buka Laporan Keuangan →</a>
    </div>
    @endif

    <!-- 4 Primary KPI Metric Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- 1. Omzet Diterima -->
        <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Omzet Diterima (Real Cash)</span>
                <span class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <i data-lucide="banknote" class="w-4 h-4"></i>
                </span>
            </div>
            <div class="mt-4">
                <div class="text-2xl font-bold text-slate-900 tracking-tight">Rp {{ number_format($totalOmzet, 0, ',', '.') }}</div>
                <div class="text-[11px] text-slate-500 mt-1 flex items-center">
                    <span class="text-emerald-600 font-semibold mr-1">Tercatat</span> dari seluruh pembayaran aktual
                </div>
            </div>
        </div>

        <!-- 2. Total Transaksi -->
        <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Transaksi</span>
                <span class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center">
                    <i data-lucide="receipt" class="w-4 h-4"></i>
                </span>
            </div>
            <div class="mt-4">
                <div class="text-2xl font-bold text-slate-900 tracking-tight">{{ $totalTransactions }} <span class="text-xs font-normal text-slate-500">Order</span></div>
                <div class="text-[11px] text-slate-500 mt-1">
                    Semua pesanan kiloan & satuan
                </div>
            </div>
        </div>

        <!-- 3. Operasional Antrean -->
        <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Antrean Operasional</span>
                <span class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center">
                    <i data-lucide="clock" class="w-4 h-4"></i>
                </span>
            </div>
            <div class="mt-4 flex items-baseline space-x-2">
                <div class="text-2xl font-bold text-slate-900 tracking-tight">{{ $inProgressCount }}</div>
                <div class="text-xs text-slate-500">Proses</div>
                <span class="text-slate-300">/</span>
                <div class="text-2xl font-bold text-emerald-600 tracking-tight">{{ $readyCount }}</div>
                <div class="text-xs text-slate-500">Siap Ambil</div>
            </div>
            <div class="text-[11px] text-slate-500 mt-1">
                <a href="{{ route('operational.kanban') }}" class="text-blue-600 hover:underline font-medium">Buka Board Kanban →</a>
            </div>
        </div>

        <!-- 4. Total Piutang -->
        <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Piutang Belum Lunas</span>
                <span class="w-8 h-8 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center">
                    <i data-lucide="alert-circle" class="w-4 h-4"></i>
                </span>
            </div>
            <div class="mt-4">
                <div class="text-2xl font-bold text-rose-600 tracking-tight">Rp {{ number_format($totalPiutang, 0, ',', '.') }}</div>
                <div class="text-[11px] text-slate-500 mt-1">
                    Sisa saldo pesanan DP / belum lunas
                </div>
            </div>
        </div>
    </div>

    <!-- Chart & Distribution Row -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- 7-Day Revenue Trend (2 Cols) -->
        <div class="lg:col-span-2 bg-white rounded-xl p-6 border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Tren Pemasukan 7 Hari Terakhir</h3>
                    <p class="text-xs text-slate-500">Pemasukan uang tunai & transfer harian</p>
                </div>
                <span class="text-xs font-semibold text-slate-500 bg-slate-100 px-2.5 py-1 rounded">7 Hari</span>
            </div>

            <!-- CSS Bar Visualization -->
            @php
                $maxAmount = max(1, max($chartAmounts));
            @endphp
            <div class="pt-4 pb-2">
                <div class="flex items-end justify-between gap-3 h-48 border-b border-slate-100 pb-2">
                    @foreach($chartDates as $idx => $label)
                        @php
                            $amount = $chartAmounts[$idx];
                            $percent = round(($amount / $maxAmount) * 100);
                        @endphp
                        <div class="flex-1 flex flex-col items-center justify-end h-full group">
                            <div class="text-[10px] text-slate-500 font-semibold opacity-0 group-hover:opacity-100 transition-opacity mb-1 whitespace-nowrap">
                                Rp {{ number_format($amount, 0, ',', '.') }}
                            </div>
                            <div class="w-full max-w-[42px] bg-blue-100 group-hover:bg-blue-600 rounded-t transition-all duration-300 relative" style="height: {{ max(4, $percent) }}%;"></div>
                            <span class="text-[11px] text-slate-500 mt-2 font-medium">{{ $label }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Service Distribution (1 Col) -->
        <div class="bg-white rounded-xl p-6 border border-slate-200 shadow-sm flex flex-col justify-between">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Distribusi Jenis Layanan</h3>
                <p class="text-xs text-slate-500 mb-6">Pangsa order kiloan vs satuan</p>

                @php
                    $totalOrderType = max(1, $kiloanCount + $satuanCount + $campuranCount);
                    $kiloanPct = round(($kiloanCount / $totalOrderType) * 100);
                    $satuanPct = round(($satuanCount / $totalOrderType) * 100);
                    $campuranPct = 100 - ($kiloanPct + $satuanPct);
                @endphp

                <div class="space-y-4">
                    <div>
                        <div class="flex justify-between text-xs font-medium mb-1">
                            <span class="text-slate-700">Layanan Kiloan</span>
                            <span class="text-slate-900 font-bold">{{ $kiloanCount }} order ({{ $kiloanPct }}%)</span>
                        </div>
                        <div class="w-full bg-slate-100 h-2 rounded-full overflow-hidden">
                            <div class="bg-blue-600 h-2 rounded-full" style="width: {{ $kiloanPct }}%"></div>
                        </div>
                    </div>

                    <div>
                        <div class="flex justify-between text-xs font-medium mb-1">
                            <span class="text-slate-700">Layanan Satuan</span>
                            <span class="text-slate-900 font-bold">{{ $satuanCount }} order ({{ $satuanPct }}%)</span>
                        </div>
                        <div class="w-full bg-slate-100 h-2 rounded-full overflow-hidden">
                            <div class="bg-emerald-500 h-2 rounded-full" style="width: {{ $satuanPct }}%"></div>
                        </div>
                    </div>

                    <div>
                        <div class="flex justify-between text-xs font-medium mb-1">
                            <span class="text-slate-700">Campuran (Kiloan + Satuan)</span>
                            <span class="text-slate-900 font-bold">{{ $campuranCount }} order ({{ $campuranPct }}%)</span>
                        </div>
                        <div class="w-full bg-slate-100 h-2 rounded-full overflow-hidden">
                            <div class="bg-purple-500 h-2 rounded-full" style="width: {{ $campuranPct }}%"></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="pt-6 border-t border-slate-100 mt-6">
                <a href="{{ route('reports.index') }}" class="w-full py-2 px-3 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-semibold flex items-center justify-center transition">
                    <i data-lucide="file-spreadsheet" class="w-4 h-4 mr-2 text-slate-600"></i>
                    Buka Rincian Laporan Keuangan
                </a>
            </div>
        </div>
    </div>

    <!-- Recent Transactions Table -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-slate-200 flex items-center justify-between">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Transaksi Terbaru</h3>
                <p class="text-xs text-slate-500">Daftar transaksi pesanan terakhir yang tercatat di sistem</p>
            </div>
            @if(Auth::user()->isAdmin() || Auth::user()->isKasir())
            <a href="{{ route('transactions.index') }}" class="text-xs text-blue-600 hover:text-blue-800 font-semibold flex items-center">
                Lihat Semua <i data-lucide="chevron-right" class="w-4 h-4 ml-0.5"></i>
            </a>
            @endif
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50/70 text-slate-500 font-semibold border-b border-slate-200 uppercase tracking-wider text-[11px]">
                    <tr>
                        <th class="py-3 px-4">No. Resi</th>
                        <th class="py-3 px-4">Pelanggan</th>
                        <th class="py-3 px-4">Layanan</th>
                        <th class="py-3 px-4">Total Biaya</th>
                        <th class="py-3 px-4">Status Bayar</th>
                        <th class="py-3 px-4">Status Laundry</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($recentTransactions as $trx)
                    <tr class="hover:bg-slate-50/50 transition">
                        <td class="py-3 px-4 font-mono font-semibold text-slate-900">
                            {{ $trx->invoice_number }}
                        </td>
                        <td class="py-3 px-4 font-medium text-slate-800">
                            {{ $trx->customer->name ?? '-' }}
                            <div class="text-[11px] text-slate-500 font-normal">{{ $trx->customer->phone ?? '' }}</div>
                        </td>
                        <td class="py-3 px-4">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-slate-100 text-slate-700">
                                {{ ucfirst($trx->order_type) }} • {{ $trx->multiplier_name }}
                            </span>
                        </td>
                        <td class="py-3 px-4 font-semibold text-slate-900">
                            Rp {{ number_format($trx->grand_total, 0, ',', '.') }}
                            @if($trx->payment_status === 'belum_lunas')
                            <div class="text-[10px] text-rose-500 font-normal">Sisa: Rp {{ number_format($trx->remaining_amount, 0, ',', '.') }}</div>
                            @endif
                        </td>
                        <td class="py-3 px-4">
                            @if($trx->payment_status === 'lunas')
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1.5"></span>
                                Lunas
                            </span>
                            @else
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500 mr-1.5"></span>
                                Belum Lunas
                            </span>
                            @endif
                        </td>
                        <td class="py-3 px-4">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold
                                @if($trx->laundry_status === 'masuk') bg-slate-100 text-slate-700
                                @elseif($trx->laundry_status === 'dicuci') bg-blue-50 text-blue-700
                                @elseif($trx->laundry_status === 'dijemur') bg-cyan-50 text-cyan-700
                                @elseif($trx->laundry_status === 'disetrika') bg-indigo-50 text-indigo-700
                                @elseif($trx->laundry_status === 'siap_ambil') bg-emerald-100 text-emerald-800
                                @else bg-slate-200 text-slate-600
                                @endif">
                                {{ $trx->status_label }}
                            </span>
                        </td>
                        <td class="py-3 px-4 text-right">
                            @if(Auth::user()->isAdmin() || Auth::user()->isKasir())
                            <a href="{{ route('transactions.show', $trx->id) }}" class="inline-flex items-center px-2.5 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-700 font-medium text-xs transition">
                                Rincian
                            </a>
                            @else
                            <span class="text-slate-400 text-xs">-</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="py-8 text-center text-slate-400">Belum ada transaksi yang tercatat.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
