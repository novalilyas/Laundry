@extends('layouts.app')

@section('title', 'Riwayat Transaksi — Klean Glass Laundry')
@section('page_title', 'Riwayat & Manajemen Transaksi')
@section('page_description', 'Kelola seluruh transaksi laundry, pantau status pembayaran, dan cetak struk penerimaan')

@section('content')
<div class="space-y-5">
    <!-- Filter Bar Card -->
    <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm">
        <form method="GET" action="{{ route('transactions.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
            <!-- Search Resi / Customer -->
            <div class="lg:col-span-2">
                <label class="block text-xs font-semibold text-slate-700 mb-1">Cari Resi / Pelanggan / No. WA</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                        <i data-lucide="search" class="w-4 h-4"></i>
                    </span>
                    <input type="text" name="search" value="{{ $search }}" placeholder="TRX-... atau nama pelanggan"
                        class="w-full pl-9 pr-3 py-2 rounded-lg border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 bg-slate-50/50">
                </div>
            </div>

            <!-- Filter Status Pembayaran -->
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Status Bayar</label>
                <select name="payment_status" class="w-full py-2 px-3 rounded-lg border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 bg-slate-50/50">
                    <option value="">Semua Status</option>
                    <option value="lunas" {{ $paymentStatus === 'lunas' ? 'selected' : '' }}>Lunas</option>
                    <option value="belum_lunas" {{ $paymentStatus === 'belum_lunas' ? 'selected' : '' }}>Belum Lunas (DP)</option>
                </select>
            </div>

            <!-- Filter Status Laundry -->
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Status Laundry</label>
                <select name="laundry_status" class="w-full py-2 px-3 rounded-lg border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 bg-slate-50/50">
                    <option value="">Semua Tahapan</option>
                    <option value="masuk" {{ $laundryStatus === 'masuk' ? 'selected' : '' }}>Barang Masuk</option>
                    <option value="dicuci" {{ $laundryStatus === 'dicuci' ? 'selected' : '' }}>Dicuci</option>
                    <option value="dijemur" {{ $laundryStatus === 'dijemur' ? 'selected' : '' }}>Dijemur</option>
                    <option value="disetrika" {{ $laundryStatus === 'disetrika' ? 'selected' : '' }}>Disetrika</option>
                    <option value="siap_ambil" {{ $laundryStatus === 'siap_ambil' ? 'selected' : '' }}>Siap Ambil</option>
                    <option value="diambil" {{ $laundryStatus === 'diambil' ? 'selected' : '' }}>Diambil</option>
                </select>
            </div>

            <!-- Tanggal Mulai -->
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Dari Tanggal</label>
                <input type="date" name="start_date" value="{{ $startDate }}" class="w-full py-2 px-3 rounded-lg border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 bg-slate-50/50">
            </div>

            <!-- Tanggal Selesai & Submit -->
            <div class="flex items-center space-x-2">
                <div class="flex-1">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Sampai</label>
                    <input type="date" name="end_date" value="{{ $endDate }}" class="w-full py-2 px-3 rounded-lg border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 bg-slate-50/50">
                </div>
                <button type="submit" class="py-2 px-3.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-semibold transition shrink-0 self-end">
                    Filter
                </button>
            </div>
        </form>
    </div>

    <!-- Transactions Data Table -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50 text-slate-500 font-semibold border-b border-slate-200 uppercase tracking-wider text-[11px]">
                    <tr>
                        <th class="py-3.5 px-4">No. Resi</th>
                        <th class="py-3.5 px-4">Tanggal Masuk</th>
                        <th class="py-3.5 px-4">Pelanggan</th>
                        <th class="py-3.5 px-4">Paket / Layanan</th>
                        <th class="py-3.5 px-4">Total Biaya</th>
                        <th class="py-3.5 px-4">Status Bayar</th>
                        <th class="py-3.5 px-4">Status Laundry</th>
                        <th class="py-3.5 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($transactions as $trx)
                    <tr class="hover:bg-slate-50/60 transition">
                        <td class="py-3.5 px-4 font-mono font-bold text-slate-900 whitespace-nowrap">
                            <a href="{{ route('transactions.show', $trx->id) }}" class="text-blue-600 hover:underline">
                                {{ $trx->invoice_number }}
                            </a>
                        </td>
                        <td class="py-3.5 px-4 text-slate-500 whitespace-nowrap">
                            {{ $trx->created_at->format('d/m/Y H:i') }}
                        </td>
                        <td class="py-3.5 px-4 font-medium text-slate-900">
                            <div>{{ $trx->customer->name ?? '-' }}</div>
                            <div class="text-[11px] text-slate-500 font-normal">{{ $trx->customer->phone ?? '' }}</div>
                        </td>
                        <td class="py-3.5 px-4">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-slate-100 text-slate-700">
                                {{ ucfirst($trx->order_type) }} • {{ $trx->multiplier_name }}
                            </span>
                        </td>
                        <td class="py-3.5 px-4 font-semibold text-slate-900 whitespace-nowrap">
                            Rp {{ number_format($trx->grand_total, 0, ',', '.') }}
                            @if($trx->payment_status === 'belum_lunas')
                            <div class="text-[10px] text-rose-500 font-medium">Sisa: Rp {{ number_format($trx->remaining_amount, 0, ',', '.') }}</div>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 whitespace-nowrap">
                            @if($trx->payment_status === 'lunas')
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1.5"></span>
                                Lunas
                            </span>
                            @else
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500 mr-1.5"></span>
                                Belum Lunas
                            </span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 whitespace-nowrap">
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
                        <td class="py-3.5 px-4 text-right whitespace-nowrap space-x-1">
                            <a href="{{ route('transactions.receipt', $trx->id) }}" target="_blank" class="inline-flex items-center px-2 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-medium transition" title="Cetak Struk">
                                <i data-lucide="printer" class="w-3.5 h-3.5 mr-1"></i>
                                Struk
                            </a>
                            <a href="{{ route('transactions.show', $trx->id) }}" class="inline-flex items-center px-2.5 py-1 rounded bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-semibold transition">
                                Detail
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="py-12 text-center text-slate-400">Tidak ada data transaksi yang sesuai filter.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($transactions->hasPages())
        <div class="p-4 border-t border-slate-200">
            {{ $transactions->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
