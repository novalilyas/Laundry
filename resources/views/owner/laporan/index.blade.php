@extends('layouts.app')

@section('title', 'Laporan Keuangan & Rekap Transaksi')

@section('content')
<div class="space-y-6">
    <!-- Filter Bar & Export Actions -->
    <div class="bg-slate-900/70 backdrop-blur-xl border border-slate-800/80 rounded-2xl p-5 shadow-lg">
        <form action="{{ route('owner.laporan.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
            <div>
                <label class="block text-xs font-semibold text-slate-400 mb-1">Dari Tanggal</label>
                <input type="date" name="start_date" value="{{ $startDate }}" class="w-full px-3 py-2 rounded-xl bg-slate-800 border border-slate-700 text-white text-xs">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-400 mb-1">Sampai Tanggal</label>
                <input type="date" name="end_date" value="{{ $endDate }}" class="w-full px-3 py-2 rounded-xl bg-slate-800 border border-slate-700 text-white text-xs">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-400 mb-1">Status Bayar</label>
                <select name="payment_status" class="w-full px-3 py-2 rounded-xl bg-slate-800 border border-slate-700 text-white text-xs">
                    <option value="all" {{ $paymentStatus === 'all' ? 'selected' : '' }}>Semua Status</option>
                    <option value="lunas" {{ $paymentStatus === 'lunas' ? 'selected' : '' }}>Lunas</option>
                    <option value="menunggu_verifikasi" {{ $paymentStatus === 'menunggu_verifikasi' ? 'selected' : '' }}>Menunggu Verifikasi</option>
                    <option value="belum_lunas" {{ $paymentStatus === 'belum_lunas' ? 'selected' : '' }}>Belum Lunas</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-400 mb-1">Metode Bayar</label>
                <select name="payment_method" class="w-full px-3 py-2 rounded-xl bg-slate-800 border border-slate-700 text-white text-xs">
                    <option value="all" {{ $paymentMethod === 'all' ? 'selected' : '' }}>Semua Metode</option>
                    <option value="tunai" {{ $paymentMethod === 'tunai' ? 'selected' : '' }}>Tunai / Cash</option>
                    <option value="transfer" {{ $paymentMethod === 'transfer' ? 'selected' : '' }}>Transfer Bank</option>
                    <option value="qris" {{ $paymentMethod === 'qris' ? 'selected' : '' }}>QRIS</option>
                    <option value="ewallet" {{ $paymentMethod === 'ewallet' ? 'selected' : '' }}>E-Wallet</option>
                </select>
            </div>
            <div class="flex items-center space-x-2">
                <button type="submit" class="flex-1 py-2 rounded-xl bg-blue-600 hover:bg-blue-500 text-white font-bold text-xs shadow-lg shadow-blue-600/30 transition">
                    Filter Laporan
                </button>
                <a href="{{ route('owner.laporan.index') }}" class="p-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 border border-slate-700 transition" title="Reset Filter">
                    <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                </a>
            </div>
        </form>
    </div>

    <!-- Summary KPI Badges -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="p-4 rounded-2xl bg-slate-900/60 border border-slate-800 shadow-md">
            <span class="text-xs text-slate-400 font-medium">Total Nilai Transaksi</span>
            <div class="text-xl font-black text-white mt-1">Rp {{ number_format($totalGross, 0, ',', '.') }}</div>
            <div class="text-[11px] text-slate-400 mt-1">{{ $totalTransactions }} Transaksi Tercatat</div>
        </div>
        <div class="p-4 rounded-2xl bg-slate-900/60 border border-slate-800 shadow-md">
            <span class="text-xs text-slate-400 font-medium">Total Dana Masuk (Paid)</span>
            <div class="text-xl font-black text-emerald-400 mt-1">Rp {{ number_format($totalPaid, 0, ',', '.') }}</div>
            <div class="text-[11px] text-rose-400 mt-1">Sisa Piutang: Rp {{ number_format($totalRemaining, 0, ',', '.') }}</div>
        </div>
        <div class="p-4 rounded-2xl bg-slate-900/60 border border-slate-800 shadow-md">
            <span class="text-xs text-slate-400 font-medium">Pembayaran Tunai vs Online</span>
            <div class="text-xs font-bold text-slate-200 mt-2 space-y-1">
                <div class="flex justify-between"><span>Tunai:</span> <span class="text-emerald-400">Rp {{ number_format($totalCash, 0, ',', '.') }}</span></div>
                <div class="flex justify-between"><span>Online/QRIS:</span> <span class="text-blue-400">Rp {{ number_format($totalNonCash, 0, ',', '.') }}</span></div>
            </div>
        </div>
        <div class="p-4 rounded-2xl bg-slate-900/60 border border-slate-800 shadow-md">
            <span class="text-xs text-slate-400 font-medium">Total Beban Cucian</span>
            <div class="text-xl font-black text-indigo-400 mt-1">{{ number_format($totalWeight, 1, ',', '.') }} <span class="text-xs font-semibold text-slate-400">Kg</span></div>
            <div class="text-[11px] text-slate-400 mt-1">Periode {{ $startDate }} s/d {{ $endDate }}</div>
        </div>
    </div>

    <!-- Export & Print Action Buttons -->
    <div class="flex items-center justify-between">
        <h3 class="text-sm font-bold text-white">Rincian Data Transaksi</h3>
        <div class="flex items-center space-x-2">
            <a href="{{ route('owner.laporan.export', request()->all()) }}" class="inline-flex items-center px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-semibold text-xs shadow-lg shadow-emerald-600/30 transition">
                <i data-lucide="download" class="w-4 h-4 mr-1.5"></i>
                Export CSV
            </a>
            <a href="{{ route('owner.laporan.cetak', request()->all()) }}" target="_blank" class="inline-flex items-center px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-white font-semibold text-xs border border-slate-700 transition">
                <i data-lucide="printer" class="w-4 h-4 mr-1.5"></i>
                Cetak Laporan
            </a>
        </div>
    </div>

    <!-- Table -->
    <div class="bg-slate-900/70 backdrop-blur-xl border border-slate-800/80 rounded-2xl p-5 shadow-lg">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-800 text-slate-400 uppercase tracking-wider text-[10px]">
                        <th class="py-3 px-3">No. Invoice</th>
                        <th class="py-3 px-3">Tanggal</th>
                        <th class="py-3 px-3">Pelanggan</th>
                        <th class="py-3 px-3">Layanan</th>
                        <th class="py-3 px-3 text-right">Total Tagihan</th>
                        <th class="py-3 px-3 text-right">Sudah Dibayar</th>
                        <th class="py-3 px-3">Metode</th>
                        <th class="py-3 px-3 text-center">Status Bayar</th>
                        <th class="py-3 px-3 text-center">Status Cucian</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60">
                    @forelse($transactions as $t)
                        <tr class="hover:bg-slate-800/40 transition">
                            <td class="py-3 px-3 font-mono font-bold text-blue-400">{{ $t->invoice_number }}</td>
                            <td class="py-3 px-3 text-slate-400">{{ $t->created_at->format('d/m/Y H:i') }}</td>
                            <td class="py-3 px-3 font-medium text-white">{{ $t->customer->name ?? '-' }}</td>
                            <td class="py-3 px-3 text-slate-300 capitalize">{{ $t->order_type }} ({{ $t->multiplier_name }})</td>
                            <td class="py-3 px-3 text-right font-bold text-white">Rp {{ number_format($t->grand_total, 0, ',', '.') }}</td>
                            <td class="py-3 px-3 text-right font-semibold text-emerald-400">Rp {{ number_format($t->paid_amount, 0, ',', '.') }}</td>
                            <td class="py-3 px-3 uppercase text-slate-300 font-mono">{{ $t->payment_method }}</td>
                            <td class="py-3 px-3 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase
                                    @if($t->payment_status === 'lunas') bg-emerald-500/20 text-emerald-300 border border-emerald-500/30
                                    @elseif($t->payment_status === 'menunggu_verifikasi') bg-amber-500/20 text-amber-300 border border-amber-500/30
                                    @else bg-rose-500/20 text-rose-300 border border-rose-500/30
                                    @endif">
                                    {{ $t->payment_status_label }}
                                </span>
                            </td>
                            <td class="py-3 px-3 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-800 text-slate-300 border border-slate-700">
                                    {{ $t->status_label }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-8 text-center text-slate-500">Tidak ada data transaksi yang cocok dengan filter</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">
            {{ $transactions->withQueryString()->links() }}
        </div>
    </div>
</div>
@endsection
