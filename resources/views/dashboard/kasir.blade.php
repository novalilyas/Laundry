@extends('layouts.app')

@section('title', 'Dashboard Kasir — Klean Glass Laundry')
@section('page_title', 'Dashboard Kasir')
@section('page_description', 'Panel kasir untuk pemrosesan transaksi baru, pelunasan sisa tagihan, dan pencetakan struk')

@section('content')
<div class="space-y-6">
    <!-- Quick POS Hero Banner -->
    <div class="bg-gradient-to-r from-blue-700 to-indigo-800 rounded-2xl p-6 text-white shadow-md flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
        <div>
            <span class="inline-block px-2.5 py-0.5 rounded bg-white/20 text-white text-[11px] font-semibold tracking-wide uppercase mb-2">POS Kasir Aktif</span>
            <h2 class="text-xl sm:text-2xl font-bold tracking-tight">Siap Melayani Pelanggan</h2>
            <p class="text-blue-100 text-xs sm:text-sm mt-1 max-w-xl">Buat pesanan kiloan, satuan, atau kombinasi dengan perhitungan otomatis, pilihan add-on parfum, dan cetak struk instan.</p>
        </div>
        <a href="{{ route('pos.index') }}" class="px-5 py-3 rounded-xl bg-white text-blue-700 font-bold text-sm shadow hover:bg-blue-50 active:scale-95 transition inline-flex items-center">
            <i data-lucide="plus-circle" class="w-5 h-5 mr-2 text-blue-600"></i>
            Buat Transaksi Baru
        </a>
    </div>

    <!-- 4 Kasir Metrics -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Transaksi Hari Ini</span>
            <div class="text-2xl font-bold text-slate-900 mt-2">{{ $todayTransactionsCount }}</div>
            <div class="text-[11px] text-slate-500 mt-1">Pesanan masuk hari ini</div>
        </div>

        <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Uang Diterima Hari Ini</span>
            <div class="text-2xl font-bold text-emerald-600 mt-2">Rp {{ number_format($todayOmzet, 0, ',', '.') }}</div>
            <div class="text-[11px] text-slate-500 mt-1">Pembayaran lunas & DP kasir</div>
        </div>

        <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Pesanan Belum Lunas</span>
            <div class="text-2xl font-bold text-amber-600 mt-2">{{ $unpaidCount }}</div>
            <div class="text-[11px] text-slate-500 mt-1">Perlu pelunasan saat ambil</div>
        </div>

        <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Siap Diambil</span>
            <div class="text-2xl font-bold text-blue-600 mt-2">{{ $readyForPickupCount }}</div>
            <div class="text-[11px] text-slate-500 mt-1">Pakaian selesai dicuci/setrika</div>
        </div>
    </div>

    <!-- Recent Transactions for Cashier -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-slate-200 flex items-center justify-between">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Transaksi Terakhir</h3>
                <p class="text-xs text-slate-500">Daftar transaksi kasir untuk cetak struk atau pelunasan sisa</p>
            </div>
            <a href="{{ route('transactions.index') }}" class="text-xs text-blue-600 hover:text-blue-800 font-semibold flex items-center">
                Semua Riwayat <i data-lucide="chevron-right" class="w-4 h-4 ml-0.5"></i>
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50/70 text-slate-500 font-semibold border-b border-slate-200 uppercase tracking-wider text-[11px]">
                    <tr>
                        <th class="py-3 px-4">No. Resi</th>
                        <th class="py-3 px-4">Pelanggan</th>
                        <th class="py-3 px-4">Layanan</th>
                        <th class="py-3 px-4">Total</th>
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
                            {{ ucfirst($trx->order_type) }} • {{ $trx->multiplier_name }}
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
                                Lunas
                            </span>
                            @else
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                Belum Lunas
                            </span>
                            @endif
                        </td>
                        <td class="py-3 px-4">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-slate-100 text-slate-700">
                                {{ $trx->status_label }}
                            </span>
                        </td>
                        <td class="py-3 px-4 text-right space-x-1">
                            <a href="{{ route('transactions.receipt', $trx->id) }}" target="_blank" class="inline-flex items-center px-2 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-medium transition" title="Cetak Struk">
                                <i data-lucide="printer" class="w-3.5 h-3.5 mr-1"></i>
                                Struk
                            </a>
                            <a href="{{ route('transactions.show', $trx->id) }}" class="inline-flex items-center px-2.5 py-1 rounded bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-medium transition">
                                Detail
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="py-8 text-center text-slate-400">Belum ada transaksi hari ini.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
