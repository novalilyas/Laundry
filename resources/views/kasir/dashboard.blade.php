@extends('layouts.app')

@section('title', 'Dashboard Front Office Kasir')

@section('content')
<div class="space-y-6">
    <!-- Top Stats -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Order Hari Ini -->
        <div class="bg-slate-900/70 backdrop-blur-xl border border-slate-800/80 rounded-2xl p-5 shadow-lg">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-semibold text-slate-400">Order Masuk Hari Ini</span>
                <div class="w-8 h-8 rounded-xl bg-blue-500/10 border border-blue-500/20 text-blue-400 flex items-center justify-center">
                    <i data-lucide="shopping-bag" class="w-4 h-4"></i>
                </div>
            </div>
            <div class="text-2xl font-black text-white tracking-tight"><span id="kasir-today-orders">{{ $todayOrdersCount }}</span> <span class="text-sm font-semibold text-slate-400">Transaksi</span></div>
            <div class="text-[11px] text-slate-400 mt-2">
                Kas Terkumpul: <strong id="kasir-today-cash" class="text-emerald-400">Rp {{ number_format($todayCashCollected, 0, ',', '.') }}</strong>
            </div>
        </div>

        <!-- Antrian & Proses -->
        <div class="bg-slate-900/70 backdrop-blur-xl border border-slate-800/80 rounded-2xl p-5 shadow-lg">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-semibold text-slate-400">Status Operasional</span>
                <div class="w-8 h-8 rounded-xl bg-amber-500/10 border border-amber-500/20 text-amber-400 flex items-center justify-center">
                    <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                </div>
            </div>
            <div class="flex items-baseline space-x-3">
                <div>
                    <span id="kasir-count-antrian" class="text-xl font-black text-white">{{ $countAntrian }}</span>
                    <span class="text-[10px] text-slate-400 block">Antrean</span>
                </div>
                <span class="text-slate-600">/</span>
                <div>
                    <span id="kasir-count-proses" class="text-xl font-black text-blue-400">{{ $countProses }}</span>
                    <span class="text-[10px] text-slate-400 block">Diproses</span>
                </div>
            </div>
            <div class="text-[11px] text-slate-400 mt-2">Dikerjakan di ruang produksi</div>
        </div>

        <!-- Siap Diambil -->
        <div class="bg-slate-900/70 backdrop-blur-xl border border-slate-800/80 rounded-2xl p-5 shadow-lg">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-semibold text-slate-400">Siap Diambil Pelanggan</span>
                <div class="w-8 h-8 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 flex items-center justify-center">
                    <i data-lucide="package-check" class="w-4 h-4"></i>
                </div>
            </div>
            <div class="text-2xl font-black text-emerald-400 tracking-tight"><span id="kasir-count-siap-ambil">{{ $countSiapAmbil }}</span> <span class="text-sm font-semibold text-slate-400">Pesanan</span></div>
            <div class="text-[11px] text-slate-400 mt-2">Siap diserahkan ke pelanggan</div>
        </div>

        <!-- Belum Lunas / Piutang -->
        <div class="bg-slate-900/70 backdrop-blur-xl border border-slate-800/80 rounded-2xl p-5 shadow-lg">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-semibold text-slate-400">Belum Lunas</span>
                <div class="w-8 h-8 rounded-xl bg-rose-500/10 border border-rose-500/20 text-rose-400 flex items-center justify-center">
                    <i data-lucide="alert-circle" class="w-4 h-4"></i>
                </div>
            </div>
            <div class="text-2xl font-black text-rose-400 tracking-tight"><span id="kasir-count-belum-lunas">{{ $countBelumLunas }}</span> <span class="text-sm font-semibold text-slate-400">Invoice</span></div>
            <div class="text-[11px] text-slate-400 mt-2">Perlu pelunasan saat pengambilan</div>
        </div>
    </div>

    <!-- Quick Action Banner -->
    <div class="p-5 rounded-2xl bg-gradient-to-r from-blue-900/60 via-indigo-900/40 to-slate-900/60 border border-blue-500/30 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-xl">
        <div>
            <h2 class="text-base font-bold text-white tracking-tight">Penerimaan Pakaian Baru</h2>
            <p class="text-xs text-slate-300 mt-0.5">Buka form Point of Sales untuk menimbang pakaian dan mencetak struk transaksi</p>
        </div>
        <a href="{{ route('kasir.transaksi.pos') }}" class="inline-flex items-center justify-center px-5 py-3 rounded-xl bg-blue-600 hover:bg-blue-500 text-white font-bold text-xs tracking-wide shadow-lg shadow-blue-600/30 transition transform active:scale-95">
            <i data-lucide="plus-circle" class="w-4 h-4 mr-2"></i>
            Buat Transaksi Baru (POS)
        </a>
    </div>

    <!-- Section: Persetujuan Pendaftar Pelanggan Baru -->
    <div class="bg-slate-900/70 backdrop-blur-xl border border-slate-800/80 rounded-2xl p-5 sm:p-6 shadow-lg">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h2 class="text-base font-bold text-white tracking-tight">Persetujuan Pendaftar Pelanggan Baru</h2>
                <p class="text-xs text-slate-400 mt-0.5">Tinjau akun pelanggan baru yang telah menyelesaikan verifikasi OTP email</p>
            </div>
            <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-blue-500/20 text-blue-300 border border-blue-500/30">
                {{ $pendingCustomers->count() }} Menunggu
            </span>
        </div>

        @if($pendingCustomers->isEmpty())
            <div class="text-center py-6 rounded-xl bg-slate-800/30 border border-slate-800 text-slate-500 text-xs">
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
                            <form method="POST" action="{{ route('kasir.customer-applications.update', $applicant) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="approval_status" value="approved">
                                <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold transition">
                                    Setujui
                                </button>
                            </form>
                            <form method="POST" action="{{ route('kasir.customer-applications.update', $applicant) }}">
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

    <!-- Section: Verifikasi Pembayaran Online Pelanggan -->
    <div class="bg-slate-900/70 backdrop-blur-xl border border-slate-800/80 rounded-2xl p-5 sm:p-6 shadow-lg">
        <div class="flex items-center justify-between mb-4">
            <div class="flex items-center space-x-2">
                <span class="w-2.5 h-2.5 rounded-full bg-amber-400 animate-ping"></span>
                <h2 class="text-base font-bold text-white tracking-tight">Verifikasi Pembayaran Web Pelanggan</h2>
            </div>
            <span id="kasir-verif-count" class="px-2.5 py-1 rounded-full text-xs font-bold bg-amber-500/20 text-amber-300 border border-amber-500/30">
                {{ $awaitingVerification->count() }} Menunggu Tindakan
            </span>
        </div>

        <div id="kasir-verif-empty" class="text-center py-8 rounded-xl bg-slate-800/30 border border-slate-800 text-slate-500 text-xs {{ $awaitingVerification->isEmpty() ? '' : 'hidden' }}">
            <i data-lucide="check-check" class="w-8 h-8 mx-auto mb-2 text-slate-600"></i>
            Tidak ada pembayaran online yang tertunda. Semua pembayaran terverifikasi bersih!
        </div>

        <div id="kasir-verif-grid" class="grid grid-cols-1 md:grid-cols-2 gap-4 {{ $awaitingVerification->isEmpty() ? 'hidden' : '' }}">
            @foreach($awaitingVerification as $vTx)
                <div id="order-card-{{ $vTx->id }}" data-verif-card data-verif-id="{{ $vTx->id }}" class="p-4 rounded-xl bg-slate-800/70 border border-slate-700/80 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <span class="font-mono font-bold text-blue-400 text-xs">{{ $vTx->invoice_number }}</span>
                                <span class="text-[10px] text-slate-400">{{ $vTx->updated_at->diffForHumans() }}</span>
                            </div>
                            <div class="text-sm font-bold text-white mb-1">{{ $vTx->customer->name ?? '-' }} ({{ $vTx->customer->phone ?? '-' }})</div>
                            <div class="text-xs text-slate-300 mb-3">
                                Total Tagihan: <strong class="text-emerald-400 text-sm">Rp {{ number_format($vTx->grand_total, 0, ',', '.') }}</strong>
                            </div>

                            @if($vTx->bukti_bayar)
                                <div class="mb-3 p-2 rounded-lg bg-slate-900 border border-slate-700 text-center">
                                    <div class="text-[10px] text-slate-400 mb-1">Bukti Transfer Pelanggan:</div>
                                    <a href="{{ asset('storage/' . $vTx->bukti_bayar) }}" target="_blank" class="inline-block relative group">
                                        <img src="{{ asset('storage/' . $vTx->bukti_bayar) }}" alt="Bukti Transfer" class="max-h-36 rounded border border-slate-700 object-contain mx-auto group-hover:opacity-90 transition">
                                        <div class="text-[10px] text-blue-400 mt-1 inline-flex items-center">
                                            <i data-lucide="external-link" class="w-3 h-3 mr-1"></i> Perbesar Gambar
                                        </div>
                                    </a>
                                </div>
                            @endif
                        </div>

                        <!-- Verification Actions -->
                        <div class="flex items-center space-x-2 pt-2 border-t border-slate-700">
                            <form action="{{ route('kasir.transaksi.verifikasi', $vTx->id) }}" method="POST" class="flex-1" onsubmit="return confirm('Verifikasi pembayaran dan tandai Lunas?')">
                                @csrf
                                <input type="hidden" name="action" value="setuju">
                                <button type="submit" class="w-full py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs shadow-lg shadow-emerald-600/30 transition flex items-center justify-center">
                                    <i data-lucide="check" class="w-3.5 h-3.5 mr-1.5"></i> Setujui (Lunas)
                                </button>
                            </form>

                            <form action="{{ route('kasir.transaksi.verifikasi', $vTx->id) }}" method="POST" class="flex-1" onsubmit="return confirm('Tolak bukti pembayaran ini?')">
                                @csrf
                                <input type="hidden" name="action" value="tolak">
                                <button type="submit" class="w-full py-2 rounded-xl bg-rose-600/80 hover:bg-rose-600 text-white font-bold text-xs transition flex items-center justify-center">
                                    <i data-lucide="x" class="w-3.5 h-3.5 mr-1.5"></i> Tolak
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
        </div>
    </div>

    <!-- Recent Transactions -->
    <div class="bg-slate-900/70 backdrop-blur-xl border border-slate-800/80 rounded-2xl p-5 sm:p-6 shadow-lg">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-base font-bold text-white tracking-tight">Transaksi Terakhir Masuk</h2>
            <a href="{{ route('kasir.transaksi.index') }}" class="text-xs text-blue-400 hover:text-blue-300 font-semibold flex items-center">
                Buka Semua Transaksi <i data-lucide="arrow-right" class="w-3.5 h-3.5 ml-1"></i>
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-800 text-slate-400 uppercase tracking-wider text-[10px]">
                        <th class="py-3 px-3">No. Invoice</th>
                        <th class="py-3 px-3">Pelanggan</th>
                        <th class="py-3 px-3">Total Tagihan</th>
                        <th class="py-3 px-3">Status Bayar</th>
                        <th class="py-3 px-3">Status Laundry</th>
                        <th class="py-3 px-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody id="kasir-recent-tbody" class="divide-y divide-slate-800/60">
                    @forelse($recentTransactions as $tx)
                        <tr id="kasir-recent-row-{{ $tx->id }}" data-recent-row data-recent-id="{{ $tx->id }}" class="hover:bg-slate-800/40 transition">
                            <td class="py-3 px-3 font-mono font-bold text-blue-400">{{ $tx->invoice_number }}</td>
                            <td class="py-3 px-3 font-medium text-white">{{ $tx->customer->name ?? '-' }}</td>
                            <td class="py-3 px-3 font-bold text-white">Rp {{ number_format($tx->grand_total, 0, ',', '.') }}</td>
                            <td class="py-3 px-3">
                                <span id="kasir-recent-payment-{{ $tx->id }}" class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase
                                    @if($tx->payment_status === 'lunas') bg-emerald-500/20 text-emerald-300 border border-emerald-500/30
                                    @elseif($tx->payment_status === 'menunggu_verifikasi') bg-amber-500/20 text-amber-300 border border-amber-500/30
                                    @else bg-rose-500/20 text-rose-300 border border-rose-500/30
                                    @endif">
                                    {{ $tx->payment_status_label }}
                                </span>
                            </td>
                            <td class="py-3 px-3">
                                <span id="kasir-recent-laundry-{{ $tx->id }}" class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-800 text-slate-300 border border-slate-700">
                                    {{ $tx->status_label }}
                                </span>
                            </td>
                            <td class="py-3 px-3 text-right">
                                <div class="inline-flex items-center space-x-1.5">
                                    <a href="{{ route('kasir.transaksi.show', $tx->id) }}" class="p-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-blue-400 border border-slate-700 transition" title="Lihat Detail">
                                        <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                    </a>
                                    <a href="{{ route('kasir.transaksi.nota', $tx->id) }}" target="_blank" class="p-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-emerald-400 border border-slate-700 transition" title="Cetak Nota">
                                        <i data-lucide="printer" class="w-3.5 h-3.5"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr id="kasir-recent-empty">
                            <td colspan="6" class="py-8 text-center text-slate-500">Belum ada transaksi</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    (function () {
        const verifCount = document.getElementById('kasir-verif-count');
        const verifEmpty = document.getElementById('kasir-verif-empty');
        const verifGrid = document.getElementById('kasir-verif-grid');
        const recentTbody = document.getElementById('kasir-recent-tbody');

        const esc = (v) => window.KleanRealtime
            ? window.KleanRealtime.escapeHtml(v)
            : String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[c]));

        const rp = (v) => window.KleanRealtime
            ? window.KleanRealtime.formatRupiah(v)
            : 'Rp ' + Math.round(Number(v) || 0).toLocaleString('id-ID');

        const csrf = () => window.KleanRealtime
            ? window.KleanRealtime.getCsrfToken()
            : (document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '');

        function paymentBadgeClass(status) {
            if (status === 'lunas') return 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30';
            if (status === 'menunggu_verifikasi') return 'bg-amber-500/20 text-amber-300 border border-amber-500/30';
            return 'bg-rose-500/20 text-rose-300 border border-rose-500/30';
        }

        function buildVerifCardHtml(vTx) {
            const buktiHtml = vTx.bukti_bayar_url ? `
                <div class="mb-3 p-2 rounded-lg bg-slate-900 border border-slate-700 text-center">
                    <div class="text-[10px] text-slate-400 mb-1">Bukti Transfer Pelanggan:</div>
                    <a href="${esc(vTx.bukti_bayar_url)}" target="_blank" class="inline-block relative group">
                        <img src="${esc(vTx.bukti_bayar_url)}" alt="Bukti Transfer" class="max-h-36 rounded border border-slate-700 object-contain mx-auto group-hover:opacity-90 transition">
                        <div class="text-[10px] text-blue-400 mt-1 inline-flex items-center">
                            <i data-lucide="external-link" class="w-3 h-3 mr-1"></i> Perbesar Gambar
                        </div>
                    </a>
                </div>
            ` : '';

            return `
                <div id="order-card-${esc(vTx.id)}" data-verif-card data-verif-id="${esc(vTx.id)}" class="p-4 rounded-xl bg-slate-800/70 border border-slate-700/80 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <span class="font-mono font-bold text-blue-400 text-xs">${esc(vTx.invoice_number)}</span>
                            <span class="text-[10px] text-slate-400">${esc(vTx.updated_at || '')}</span>
                        </div>
                        <div class="text-sm font-bold text-white mb-1">${esc(vTx.customer_name || '-')} (${esc(vTx.customer_phone || '-')})</div>
                        <div class="text-xs text-slate-300 mb-3">
                            Total Tagihan: <strong class="text-emerald-400 text-sm">${esc(rp(vTx.grand_total))}</strong>
                        </div>
                        ${buktiHtml}
                    </div>
                    <div class="flex items-center space-x-2 pt-2 border-t border-slate-700">
                        <form action="${esc(vTx.verify_url)}" method="POST" class="flex-1" onsubmit="return confirm('Verifikasi pembayaran dan tandai Lunas?')">
                            <input type="hidden" name="_token" value="${esc(csrf())}">
                            <input type="hidden" name="action" value="setuju">
                            <button type="submit" class="w-full py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs shadow-lg shadow-emerald-600/30 transition flex items-center justify-center">
                                <i data-lucide="check" class="w-3.5 h-3.5 mr-1.5"></i> Setujui (Lunas)
                            </button>
                        </form>
                        <form action="${esc(vTx.verify_url)}" method="POST" class="flex-1" onsubmit="return confirm('Tolak bukti pembayaran ini?')">
                            <input type="hidden" name="_token" value="${esc(csrf())}">
                            <input type="hidden" name="action" value="tolak">
                            <button type="submit" class="w-full py-2 rounded-xl bg-rose-600/80 hover:bg-rose-600 text-white font-bold text-xs transition flex items-center justify-center">
                                <i data-lucide="x" class="w-3.5 h-3.5 mr-1.5"></i> Tolak
                            </button>
                        </form>
                    </div>
                </div>
            `;
        }

        function upsertKasirRecentRow(tx) {
            if (!recentTbody || !tx || !tx.id) return;
            const emptyRow = document.getElementById('kasir-recent-empty');
            if (emptyRow) emptyRow.remove();

            const showUrl = tx.show_url || ('/kasir/transaksi/' + encodeURIComponent(tx.id));
            const notaUrl = tx.nota_url || ('/kasir/transaksi/' + encodeURIComponent(tx.id) + '/nota');
            const rowHtml = `
                <tr id="kasir-recent-row-${esc(tx.id)}" data-recent-row data-recent-id="${esc(tx.id)}" class="hover:bg-slate-800/40 transition">
                    <td class="py-3 px-3 font-mono font-bold text-blue-400">${esc(tx.invoice_number)}</td>
                    <td class="py-3 px-3 font-medium text-white">${esc(tx.customer_name || '-')}</td>
                    <td class="py-3 px-3 font-bold text-white">${esc(rp(tx.grand_total))}</td>
                    <td class="py-3 px-3">
                        <span id="kasir-recent-payment-${esc(tx.id)}" class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase ${paymentBadgeClass(tx.payment_status)}">
                            ${esc(tx.payment_status_label)}
                        </span>
                    </td>
                    <td class="py-3 px-3">
                        <span id="kasir-recent-laundry-${esc(tx.id)}" class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-800 text-slate-300 border border-slate-700">
                            ${esc(tx.status_label)}
                        </span>
                    </td>
                    <td class="py-3 px-3 text-right">
                        <div class="inline-flex items-center space-x-1.5">
                            <a href="${esc(showUrl)}" class="p-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-blue-400 border border-slate-700 transition" title="Lihat Detail">
                                <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                            </a>
                            <a href="${esc(notaUrl)}" target="_blank" class="p-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-emerald-400 border border-slate-700 transition" title="Cetak Nota">
                                <i data-lucide="printer" class="w-3.5 h-3.5"></i>
                            </a>
                        </div>
                    </td>
                </tr>
            `;

            const existing = document.getElementById('kasir-recent-row-' + tx.id);
            if (existing) {
                existing.outerHTML = rowHtml;
            } else {
                recentTbody.insertAdjacentHTML('afterbegin', rowHtml);
                const rows = recentTbody.querySelectorAll('[data-recent-row]');
                if (rows.length > 10) {
                    rows[rows.length - 1].remove();
                }
            }
            window.createLucideIcons?.();
        }

        function syncKasirDashboard(data) {
            if (!data) return;

            if (data.stats) {
                const s = data.stats;
                const setText = (id, val) => {
                    const el = document.getElementById(id);
                    if (el) el.textContent = val;
                };
                setText('kasir-today-orders', s.today_orders_count ?? 0);
                setText('kasir-today-cash', rp(s.today_cash_collected ?? 0));
                setText('kasir-count-antrian', s.count_antrian ?? 0);
                setText('kasir-count-proses', s.count_proses ?? 0);
                setText('kasir-count-siap-ambil', s.count_siap_ambil ?? 0);
                setText('kasir-count-belum-lunas', s.count_belum_lunas ?? 0);
            }

            if (Array.isArray(data.awaiting_verification) && verifGrid && verifEmpty) {
                const list = data.awaiting_verification;
                if (verifCount) verifCount.textContent = list.length + ' Menunggu Tindakan';

                const activeIds = new Set(list.map((v) => String(v.id)));
                verifGrid.querySelectorAll('[data-verif-card]').forEach((el) => {
                    if (!activeIds.has(String(el.getAttribute('data-verif-id')))) el.remove();
                });

                list.slice().reverse().forEach((vTx) => {
                    const existing = document.getElementById('order-card-' + vTx.id);
                    const html = buildVerifCardHtml(vTx);
                    if (existing) existing.outerHTML = html;
                    else verifGrid.insertAdjacentHTML('afterbegin', html);
                });

                verifGrid.classList.toggle('hidden', list.length === 0);
                verifEmpty.classList.toggle('hidden', list.length > 0);
            }

            if (Array.isArray(data.recent_transactions) && recentTbody) {
                const list = data.recent_transactions;
                const recentIds = new Set(list.map((tx) => String(tx.id)));
                recentTbody.querySelectorAll('[data-recent-row]').forEach((el) => {
                    if (!recentIds.has(String(el.getAttribute('data-recent-id')))) el.remove();
                });
                list.slice().reverse().forEach((tx) => upsertKasirRecentRow(tx));
            }

            window.createLucideIcons?.();
        }

        async function pollKasirDashboard() {
            try {
                const res = await fetch('/api/kasir/dashboard', {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });
                if (!res.ok) return;
                const json = await res.json();
                if (json.status === 'success' && json.data) {
                    syncKasirDashboard(json.data);
                }
            } catch (e) {
                console.warn('Kasir polling error:', e);
            }
        }

        let subscribed = false;
        function setupRealtime() {
            if (subscribed || !window.KleanRealtime) return;
            subscribed = true;

            const onEvent = (e) => {
                if (e?.transaction) upsertKasirRecentRow(e.transaction);
                pollKasirDashboard();
            };

            window.KleanRealtime.subscribePrivate('operasional', {
                TransaksiDibuat: onEvent,
                TahapanDiperbarui: onEvent,
                PembayaranDiperbarui: onEvent,
            });
        }

        document.addEventListener('DOMContentLoaded', setupRealtime);
        window.addEventListener('klean:realtime-ready', setupRealtime);
        setupRealtime();

        setInterval(() => {
            if (!window.KleanRealtime?.isConnected()) {
                pollKasirDashboard();
            }
        }, 8000);
    })();
</script>
@endsection
