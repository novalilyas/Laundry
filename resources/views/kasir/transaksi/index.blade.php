@extends('layouts.app')

@section('title', 'Daftar Transaksi & Riwayat Kasir')

@section('content')
<div class="space-y-6">
    <!-- Filter Bar -->
    <div class="bg-slate-900/70 backdrop-blur-xl border border-slate-800/80 rounded-2xl p-5 shadow-lg">
        <form action="{{ route('kasir.transaksi.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
            <div>
                <label class="block text-xs font-semibold text-slate-400 mb-1">Cari Invoice / Nama / HP</label>
                <div class="relative">
                    <input type="text" name="search" value="{{ $search }}" placeholder="INV-2026... atau nama pelanggan" class="w-full pl-9 pr-3 py-2 rounded-xl bg-slate-800 border border-slate-700 text-white text-xs">
                    <i data-lucide="search" class="w-4 h-4 text-slate-500 absolute left-3 top-2.5"></i>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-400 mb-1">Status Pengerjaan</label>
                <select name="status" class="w-full px-3 py-2 rounded-xl bg-slate-800 border border-slate-700 text-white text-xs">
                    <option value="all" {{ $status === 'all' ? 'selected' : '' }}>Semua Status</option>
                    <option value="antrian" {{ $status === 'antrian' ? 'selected' : '' }}>Dalam Antrean</option>
                    <option value="proses" {{ $status === 'proses' ? 'selected' : '' }}>Sedang Diproses</option>
                    <option value="siap_ambil" {{ $status === 'siap_ambil' ? 'selected' : '' }}>Siap Diambil</option>
                    <option value="selesai" {{ $status === 'selesai' ? 'selected' : '' }}>Selesai / Diambil</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-400 mb-1">Status Pembayaran</label>
                <select name="payment_status" class="w-full px-3 py-2 rounded-xl bg-slate-800 border border-slate-700 text-white text-xs">
                    <option value="all" {{ $paymentStatus === 'all' ? 'selected' : '' }}>Semua Pembayaran</option>
                    <option value="lunas" {{ $paymentStatus === 'lunas' ? 'selected' : '' }}>Lunas</option>
                    <option value="menunggu_verifikasi" {{ $paymentStatus === 'menunggu_verifikasi' ? 'selected' : '' }}>Menunggu Verifikasi</option>
                    <option value="belum_lunas" {{ $paymentStatus === 'belum_lunas' ? 'selected' : '' }}>Belum Lunas</option>
                </select>
            </div>

            <div class="flex items-center space-x-2">
                <button type="submit" class="flex-1 py-2 rounded-xl bg-blue-600 hover:bg-blue-500 text-white font-bold text-xs shadow-lg shadow-blue-600/30 transition">
                    Terapkan Filter
                </button>
                <a href="{{ route('kasir.transaksi.pos') }}" class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs shadow-lg shadow-emerald-600/30 transition whitespace-nowrap">
                    + Order POS
                </a>
            </div>
        </form>
    </div>

    <!-- Transactions Table -->
    <div class="bg-slate-900/70 backdrop-blur-xl border border-slate-800/80 rounded-2xl p-5 shadow-lg">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-800 text-slate-400 uppercase tracking-wider text-[10px]">
                        <th class="py-3 px-3">No. Invoice</th>
                        <th class="py-3 px-3">Pelanggan</th>
                        <th class="py-3 px-3">Kecepatan</th>
                        <th class="py-3 px-3 text-right">Tagihan</th>
                        <th class="py-3 px-3 text-right">Dibayar</th>
                        <th class="py-3 px-3 text-center">Status Bayar</th>
                        <th class="py-3 px-3 text-center">Status Laundry</th>
                        <th class="py-3 px-3">Waktu</th>
                        <th class="py-3 px-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60">
                    @forelse($transactions as $tx)
                        <tr class="hover:bg-slate-800/40 transition">
                            <td class="py-3 px-3 font-mono font-bold text-blue-400">
                                <a href="{{ route('kasir.transaksi.show', $tx->id) }}" class="hover:underline">
                                    {{ $tx->invoice_number }}
                                </a>
                            </td>
                            <td class="py-3 px-3">
                                <div class="font-bold text-white">{{ $tx->customer->name ?? '-' }}</div>
                                <div class="text-[10px] text-slate-400">{{ $tx->customer->phone ?? '-' }}</div>
                            </td>
                            <td class="py-3 px-3 text-slate-300 capitalize">{{ $tx->multiplier_name }}</td>
                            <td class="py-3 px-3 text-right font-bold text-white">Rp {{ number_format($tx->grand_total, 0, ',', '.') }}</td>
                            <td class="py-3 px-3 text-right font-semibold text-emerald-400">Rp {{ number_format($tx->paid_amount, 0, ',', '.') }}</td>
                            <td class="py-3 px-3 text-center">
                                <span id="tx-payment-badge-{{ $tx->id }}" class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase
                                    @if($tx->payment_status === 'lunas') bg-emerald-500/20 text-emerald-300 border border-emerald-500/30
                                    @elseif($tx->payment_status === 'menunggu_verifikasi') bg-amber-500/20 text-amber-300 border border-amber-500/30
                                    @else bg-rose-500/20 text-rose-300 border border-rose-500/30
                                    @endif">
                                    {{ $tx->payment_status_label }}
                                </span>
                            </td>
                            <td class="py-3 px-3 text-center">
                                <span id="tx-laundry-badge-{{ $tx->id }}" class="px-2 py-0.5 rounded-full text-[10px] font-semibold
                                    @if($tx->laundry_status === 'siap_ambil') bg-emerald-500/20 text-emerald-300 border border-emerald-500/30
                                    @elseif($tx->laundry_status === 'proses') bg-blue-500/20 text-blue-300 border border-blue-500/30
                                    @elseif($tx->laundry_status === 'selesai') bg-slate-800 text-slate-400 border border-slate-700
                                    @else bg-amber-500/20 text-amber-300 border border-amber-500/30
                                    @endif">
                                    {{ $tx->status_label }}
                                </span>
                            </td>
                            <td class="py-3 px-3 text-slate-400">{{ $tx->created_at->format('d/m H:i') }}</td>
                            <td class="py-3 px-3 text-right">
                                <div class="inline-flex items-center space-x-1.5">
                                    <a href="{{ route('kasir.transaksi.show', $tx->id) }}" class="p-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-blue-400 border border-slate-700 transition" title="Lihat Rincian">
                                        <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                    </a>
                                    <a href="{{ route('kasir.transaksi.nota', $tx->id) }}" target="_blank" class="p-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-emerald-400 border border-slate-700 transition" title="Cetak Nota">
                                        <i data-lucide="printer" class="w-3.5 h-3.5"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-8 text-center text-slate-500">Tidak ada transaksi ditemukan</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">
            {{ $transactions->links() }}
        </div>
    </div>
</div>

<script>
    (function () {
        function updateRowBadges(tx) {
            if (!tx || !tx.id) return;
            const payBadge = document.getElementById('tx-payment-badge-' + tx.id);
            if (payBadge) {
                payBadge.textContent = tx.payment_status_label;
                const cls = tx.payment_status === 'lunas'
                    ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30'
                    : (tx.payment_status === 'menunggu_verifikasi'
                        ? 'bg-amber-500/20 text-amber-300 border border-amber-500/30'
                        : 'bg-rose-500/20 text-rose-300 border border-rose-500/30');
                payBadge.className = 'px-2 py-0.5 rounded-full text-[10px] font-bold uppercase ' + cls;
            }

            const laundryBadge = document.getElementById('tx-laundry-badge-' + tx.id);
            if (laundryBadge) {
                laundryBadge.textContent = tx.status_label;
                const cls = tx.laundry_status === 'siap_ambil'
                    ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30'
                    : (tx.laundry_status === 'proses'
                        ? 'bg-blue-500/20 text-blue-300 border border-blue-500/30'
                        : (tx.laundry_status === 'selesai'
                            ? 'bg-slate-800 text-slate-400 border border-slate-700'
                            : 'bg-amber-500/20 text-amber-300 border border-amber-500/30'));
                laundryBadge.className = 'px-2 py-0.5 rounded-full text-[10px] font-semibold ' + cls;
            }
        }

        let subscribed = false;
        function setupRealtime() {
            if (subscribed || !window.KleanRealtime) return;
            subscribed = true;
            window.KleanRealtime.subscribePrivate('operasional', {
                TahapanDiperbarui: (e) => e?.transaction && updateRowBadges(e.transaction),
                PembayaranDiperbarui: (e) => e?.transaction && updateRowBadges(e.transaction),
            });
        }

        document.addEventListener('DOMContentLoaded', setupRealtime);
        window.addEventListener('klean:realtime-ready', setupRealtime);
        setupRealtime();
    })();
</script>
@endsection
