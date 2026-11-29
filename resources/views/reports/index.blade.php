@extends('layouts.app')

@section('title', 'Laporan Keuangan — Klean Glass Laundry')
@section('page_title', 'Laporan Keuangan & Omzet')
@section('page_description', 'Rekapitulasi penerimaan kas riil, piutang operasional, dan riwayat transaksi keuangan')

@section('content')
<div class="space-y-6">
    <!-- Filter & Export Card -->
    <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm">
        <form method="GET" action="{{ route('reports.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Dari Tanggal</label>
                <input type="date" name="start_date" value="{{ $startDate }}" class="w-full py-2 px-3 rounded-lg border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 bg-slate-50/50">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Sampai Tanggal</label>
                <input type="date" name="end_date" value="{{ $endDate }}" class="w-full py-2 px-3 rounded-lg border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 bg-slate-50/50">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Jenis Layanan</label>
                <select name="order_type" class="w-full py-2 px-3 rounded-lg border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 bg-slate-50/50">
                    <option value="">Semua Layanan</option>
                    <option value="kiloan" {{ $orderType === 'kiloan' ? 'selected' : '' }}>Kiloan</option>
                    <option value="satuan" {{ $orderType === 'satuan' ? 'selected' : '' }}>Satuan</option>
                    <option value="campuran" {{ $orderType === 'campuran' ? 'selected' : '' }}>Campuran</option>
                </select>
            </div>

            <div class="flex items-center space-x-2">
                <button type="submit" class="w-full py-2 px-4 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-semibold transition shrink-0">
                    Terapkan Filter
                </button>
            </div>

            <div>
                <a href="{{ route('reports.export', request()->all()) }}" class="w-full py-2 px-4 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-bold transition flex items-center justify-center shadow-sm">
                    <i data-lucide="download" class="w-4 h-4 mr-1.5"></i>
                    Ekspor CSV
                </a>
            </div>
        </form>
    </div>

    <!-- 4 Financial KPI Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- 1. Omzet Nyata -->
        <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Omzet Diterima (Real Inflow)</span>
                <span class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <i data-lucide="banknote" class="w-4 h-4"></i>
                </span>
            </div>
            <div class="text-2xl font-bold text-slate-900 mt-2">Rp {{ number_format($totalOmzet, 0, ',', '.') }}</div>
            <div class="text-[11px] text-slate-500 mt-1">Total uang kas/transfer yang masuk pada periode ini</div>
        </div>

        <!-- 2. Nilai Tagihan Terbit -->
        <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Nilai Pesanan Terbit</span>
                <span class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center">
                    <i data-lucide="file-text" class="w-4 h-4"></i>
                </span>
            </div>
            <div class="text-2xl font-bold text-slate-900 mt-2">Rp {{ number_format($totalInvoiced, 0, ',', '.') }}</div>
            <div class="text-[11px] text-slate-500 mt-1">Dari {{ $totalTransactions }} transaksi pesanan</div>
        </div>

        <!-- 3. Piutang Usaha -->
        <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Piutang (Belum Lunas)</span>
                <span class="w-8 h-8 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center">
                    <i data-lucide="alert-octagon" class="w-4 h-4"></i>
                </span>
            </div>
            <div class="text-2xl font-bold text-rose-600 mt-2">Rp {{ number_format($totalPiutang, 0, ',', '.') }}</div>
            <div class="text-[11px] text-slate-500 mt-1">Sisa saldo yang belum dilunasi pelanggan</div>
        </div>

        <!-- 4. Porsi Pembayaran Lunas vs DP -->
        <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Komposisi Kas Masuk</span>
            <div class="text-xs space-y-1.5 mt-2">
                <div class="flex justify-between">
                    <span class="text-slate-600">Pelunasan / Lunas Penuh:</span>
                    <span class="font-bold text-slate-900">Rp {{ number_format($fullPaymentsTotal, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-600">Uang Muka (DP):</span>
                    <span class="font-bold text-amber-600">Rp {{ number_format($dpPaymentsTotal, 0, ',', '.') }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Daily Revenue Recap & Service Stats (2 Cols) -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Daily Breakdown (2 Cols) -->
        <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="p-5 border-b border-slate-200">
                <h3 class="text-sm font-bold text-slate-900">Rekapitulasi Pemasukan Harian</h3>
                <p class="text-xs text-slate-500">Rincian uang yang diterima per hari pada rentang tanggal terpilih</p>
            </div>

            <div class="overflow-x-auto max-h-72 overflow-y-auto">
                <table class="w-full text-left text-xs text-slate-600">
                    <thead class="bg-slate-50 text-slate-500 font-semibold border-b border-slate-200 uppercase tracking-wider text-[11px] sticky top-0">
                        <tr>
                            <th class="py-3 px-4">Tanggal</th>
                            <th class="py-3 px-4 text-center">Jumlah Pembayaran Diterima</th>
                            <th class="py-3 px-4 text-right">Total Uang Masuk</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($dailySummary as $day)
                        <tr class="hover:bg-slate-50/50 transition">
                            <td class="py-3 px-4 font-medium text-slate-900">
                                {{ \Carbon\Carbon::parse($day->date)->isoFormat('dddd, D MMMM Y') }}
                            </td>
                            <td class="py-3 px-4 text-center font-semibold text-slate-700">
                                {{ $day->payment_count }} transaksi bayar
                            </td>
                            <td class="py-3 px-4 text-right font-bold text-emerald-700 font-mono">
                                Rp {{ number_format($day->total_amount, 0, ',', '.') }}
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="3" class="py-6 text-center text-slate-400">Tidak ada penerimaan pembayaran pada periode ini.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Service Stats (1 Col) -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 space-y-4">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Statistik Layanan</h3>
                <p class="text-xs text-slate-500">Volume pesanan & total nilai per jenis</p>
            </div>

            <div class="space-y-3">
                @forelse($serviceStats as $stat)
                <div class="p-3 rounded-lg bg-slate-50 border border-slate-100 space-y-1">
                    <div class="flex justify-between font-bold text-xs text-slate-900">
                        <span>{{ ucfirst($stat->order_type) }}</span>
                        <span>{{ $stat->total_count }} order</span>
                    </div>
                    <div class="flex justify-between text-[11px] text-slate-500">
                        <span>Nilai Order:</span>
                        <span class="font-semibold text-slate-800">Rp {{ number_format($stat->total_value, 0, ',', '.') }}</span>
                    </div>
                </div>
                @empty
                <div class="text-xs text-slate-400 py-4 text-center">Belum ada data layanan.</div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Payments Ledger Table -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-slate-200 flex items-center justify-between">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Buku Besar Pembayaran Diterima</h3>
                <p class="text-xs text-slate-500">Setiap baris mencatat uang riil yang masuk ke kasir</p>
            </div>
            <span class="text-xs text-slate-500 font-medium">Halaman {{ $payments->currentPage() }} dari {{ $payments->lastPage() }}</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50 text-slate-500 font-semibold border-b border-slate-200 uppercase tracking-wider text-[11px]">
                    <tr>
                        <th class="py-3 px-4">Kode Bayar</th>
                        <th class="py-3 px-4">No. Resi</th>
                        <th class="py-3 px-4">Waktu Bayar</th>
                        <th class="py-3 px-4">Pelanggan</th>
                        <th class="py-3 px-4">Jenis</th>
                        <th class="py-3 px-4">Metode</th>
                        <th class="py-3 px-4 text-right">Nominal (Rp)</th>
                        <th class="py-3 px-4">Kasir</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($payments as $p)
                    <tr class="hover:bg-slate-50/50 transition">
                        <td class="py-3 px-4 font-mono font-semibold text-slate-900">{{ $p->payment_code }}</td>
                        <td class="py-3 px-4 font-mono font-medium text-blue-600">
                            <a href="{{ route('transactions.show', $p->transaction_id) }}" class="hover:underline">
                                {{ $p->transaction->invoice_number ?? '-' }}
                            </a>
                        </td>
                        <td class="py-3 px-4 text-slate-500">{{ $p->paid_at->format('d/m/Y H:i') }}</td>
                        <td class="py-3 px-4 font-medium text-slate-800">{{ $p->transaction->customer->name ?? '-' }}</td>
                        <td class="py-3 px-4">
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase
                                {{ $p->payment_type === 'lunas' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                                {{ $p->payment_type }}
                            </span>
                        </td>
                        <td class="py-3 px-4 uppercase font-semibold text-slate-700">{{ $p->payment_method }}</td>
                        <td class="py-3 px-4 text-right font-bold text-emerald-700 font-mono">
                            Rp {{ number_format($p->amount, 0, ',', '.') }}
                        </td>
                        <td class="py-3 px-4 text-slate-500">{{ $p->user->name ?? '-' }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="py-8 text-center text-slate-400">Tidak ada catatan pembayaran pada periode ini.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($payments->hasPages())
        <div class="p-4 border-t border-slate-200">
            {{ $payments->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
