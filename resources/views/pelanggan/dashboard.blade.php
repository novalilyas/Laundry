@extends('layouts.app')

@section('title', 'Cucian & Pesanan Saya')

@section('content')
<div class="space-y-6">
    <!-- Welcome Header & Live Polling Status Indicator -->
    <div class="bg-gradient-to-r from-blue-900/40 via-indigo-900/30 to-slate-900/60 border border-blue-500/30 rounded-3xl p-6 shadow-xl backdrop-blur-xl">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <span class="text-xs font-bold uppercase tracking-widest text-blue-400">Portal Pelanggan</span>
                <h2 class="text-xl sm:text-2xl font-black text-white tracking-tight mt-0.5">
                    Halo, {{ $user->name }}!
                </h2>
                <p class="text-xs text-slate-300 mt-1">Pantau perkembangan cucian Anda secara langsung (real-time) dan selesaikan tagihan via web.</p>
            </div>

            <!-- Live Connection / Polling Badge -->
            <div id="live-connection-badge" class="flex items-center space-x-2 px-3 py-1.5 rounded-full bg-slate-900/80 border border-slate-700/80 text-xs shrink-0 self-start sm:self-center">
                <span id="live-connection-dot" class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-pulse"></span>
                <span id="live-connection-text" class="text-slate-300 font-medium">Auto-Refresh Live Polling (8s)</span>
            </div>
        </div>
    </div>

    <!-- Active Orders Section (Real-Time Container) -->
    <div>
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-bold text-white tracking-tight flex items-center">
                <i data-lucide="sparkles" class="w-4 h-4 mr-2 text-blue-400"></i>
                Cucian Aktif Sedang Dikerjakan
            </h3>
            <span id="active-count-badge" class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-500/20 text-blue-300 border border-blue-500/30">
                {{ $activeOrders->count() }} Pesanan
            </span>
        </div>

        <div id="active-orders-container" class="grid grid-cols-1 md:grid-cols-2 gap-5">
            @forelse($activeOrders as $tx)
                <div class="bg-slate-900/80 backdrop-blur-xl border border-slate-800/90 rounded-2xl p-5 shadow-xl flex flex-col justify-between" id="order-card-{{ $tx->id }}" data-order-card data-order-id="{{ $tx->id }}">
                    <div>
                        <!-- Header Card -->
                        <div class="flex items-center justify-between mb-3">
                            <span class="font-mono font-bold text-sm text-blue-400">{{ $tx->invoice_number }}</span>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase
                                @if($tx->laundry_status === 'siap_ambil') bg-emerald-500/20 text-emerald-300 border border-emerald-500/30
                                @elseif($tx->laundry_status === 'proses') bg-blue-500/20 text-blue-300 border border-blue-500/30
                                @else bg-amber-500/20 text-amber-300 border border-amber-500/30
                                @endif">
                                {{ $tx->status_label }}
                            </span>
                        </div>

                        <!-- Service Details -->
                        <div class="text-xs text-slate-300 mb-3 space-y-1">
                            <div>Paket: <strong class="text-white">{{ $tx->items->pluck('item_name')->join(', ') }}</strong></div>
                            <div class="text-[11px] text-slate-400">Kecepatan: {{ $tx->multiplier_name }} • Berat: {{ $tx->total_weight }} Kg</div>
                        </div>

                        <!-- Live Task Progress -->
                        <div class="p-3 rounded-xl bg-slate-800/70 border border-slate-700/70 mb-4 text-xs space-y-2">
                            <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Tahapan Pengerjaan:</div>
                            <div class="grid grid-cols-3 gap-2 text-center text-[10px]">
                                <!-- Cuci -->
                                <div class="p-1.5 rounded-lg {{ $tx->butuh_cuci ? ($tx->cuci_selesai_at ? 'bg-emerald-950/60 border border-emerald-500/40 text-emerald-300 font-bold' : 'bg-slate-800 text-slate-400') : 'bg-slate-900 text-slate-600' }}">
                                    <div>Cuci</div>
                                    <div>{{ $tx->butuh_cuci ? ($tx->cuci_selesai_at ? '✓ Selesai' : 'Diproses') : '–' }}</div>
                                </div>
                                <!-- Kering -->
                                <div class="p-1.5 rounded-lg {{ $tx->butuh_kering ? ($tx->kering_selesai_at ? 'bg-emerald-950/60 border border-emerald-500/40 text-emerald-300 font-bold' : 'bg-slate-800 text-slate-400') : 'bg-slate-900 text-slate-600' }}">
                                    <div>Kering</div>
                                    <div>{{ $tx->butuh_kering ? ($tx->kering_selesai_at ? '✓ Selesai' : 'Diproses') : '–' }}</div>
                                </div>
                                <!-- Setrika -->
                                <div class="p-1.5 rounded-lg {{ $tx->butuh_setrika ? ($tx->setrika_selesai_at ? 'bg-emerald-950/60 border border-emerald-500/40 text-emerald-300 font-bold' : 'bg-slate-800 text-slate-400') : 'bg-slate-900 text-slate-600' }}">
                                    <div>Setrika</div>
                                    <div>{{ $tx->butuh_setrika ? ($tx->setrika_selesai_at ? '✓ Selesai' : 'Diproses') : '–' }}</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Footer & Payment Action -->
                    <div class="pt-3 border-t border-slate-800 flex items-center justify-between text-xs">
                        <div>
                            <div class="text-[10px] text-slate-400">Total Tagihan:</div>
                            <div class="font-bold text-sm text-white">Rp {{ number_format($tx->grand_total, 0, ',', '.') }}</div>
                        </div>

                        <div>
                            @if($tx->payment_status === 'lunas')
                                <span class="px-3 py-1.5 rounded-xl bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 font-bold inline-flex items-center text-xs">
                                    <i data-lucide="check" class="w-3.5 h-3.5 mr-1"></i> Sudah Lunas
                                </span>
                            @elseif($tx->payment_status === 'menunggu_verifikasi')
                                <span class="px-3 py-1.5 rounded-xl bg-amber-500/20 text-amber-300 border border-amber-500/30 font-bold inline-flex items-center text-xs">
                                    <i data-lucide="clock" class="w-3.5 h-3.5 mr-1"></i> Verifikasi Kasir
                                </span>
                            @else
                                <a href="{{ route('pelanggan.pembayaran.show', $tx->invoice_number) }}" class="px-4 py-2 rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-500 hover:to-indigo-500 text-white font-bold text-xs shadow-lg shadow-blue-600/30 transition inline-flex items-center">
                                    <i data-lucide="credit-card" class="w-3.5 h-3.5 mr-1.5"></i> Bayar Online
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div id="active-orders-empty" class="col-span-2 bg-slate-900/60 border border-slate-800 rounded-2xl p-8 text-center text-slate-500 text-xs">
                    <i data-lucide="inbox" class="w-10 h-10 mx-auto mb-2 text-slate-600"></i>
                    Anda sedang tidak memiliki cucian aktif. Kunjungi cabang Klean Glass Laundry untuk mencuci pakaian Anda!
                </div>
            @endforelse
        </div>
    </div>

    <!-- Order History Section -->
    <div class="bg-slate-900/70 backdrop-blur-xl border border-slate-800/80 rounded-2xl p-5 shadow-lg">
        <h3 class="text-sm font-bold text-white mb-3 flex items-center">
            <i data-lucide="history" class="w-4 h-4 mr-2 text-slate-400"></i>
            Riwayat Cucian Selesai
        </h3>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-800 text-slate-400 uppercase tracking-wider text-[10px]">
                        <th class="py-2.5 px-3">No. Invoice</th>
                        <th class="py-2.5 px-3">Tanggal Selesai</th>
                        <th class="py-2.5 px-3">Layanan</th>
                        <th class="py-2.5 px-3 text-right">Total Bayar</th>
                        <th class="py-2.5 px-3 text-center">Status</th>
                        <th class="py-2.5 px-3 text-right">Nota Digital</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60">
                    @forelse($historyOrders as $hTx)
                        <tr class="hover:bg-slate-800/40 transition">
                            <td class="py-3 px-3 font-mono font-bold text-blue-400">{{ $hTx->invoice_number }}</td>
                            <td class="py-3 px-3 text-slate-400">{{ $hTx->picked_up_at ? $hTx->picked_up_at->format('d/m/Y H:i') : $hTx->updated_at->format('d/m/Y') }}</td>
                            <td class="py-3 px-3 text-slate-300">{{ $hTx->multiplier_name }} ({{ $hTx->total_weight }} Kg)</td>
                            <td class="py-3 px-3 text-right font-bold text-white">Rp {{ number_format($hTx->grand_total, 0, ',', '.') }}</td>
                            <td class="py-3 px-3 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">Selesai</span>
                            </td>
                            <td class="py-3 px-3 text-right">
                                <a href="{{ route('pelanggan.transaksi.show', $hTx->invoice_number) }}" class="p-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-blue-400 border border-slate-700 transition inline-block">
                                    <i data-lucide="receipt" class="w-3.5 h-3.5"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-6 text-center text-slate-500">Belum ada riwayat transaksi selesai</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Real-Time WebSocket (Echo/Reverb) & 8s Polling Fallback -->
<script>
    (function () {
        const container = document.getElementById('active-orders-container');
        const countBadge = document.getElementById('active-count-badge');
        const statusDot = document.getElementById('live-connection-dot');
        const statusText = document.getElementById('live-connection-text');

        const esc = (v) => window.KleanRealtime
            ? window.KleanRealtime.escapeHtml(v)
            : String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[c]));

        const rp = (v) => window.KleanRealtime
            ? window.KleanRealtime.formatRupiah(v)
            : 'Rp ' + Math.round(Number(v) || 0).toLocaleString('id-ID');

        function ensureEmptyState() {
            if (!container) return;
            const cards = container.querySelectorAll('[data-order-card]');
            if (countBadge) countBadge.textContent = cards.length + ' Pesanan';

            let emptyEl = document.getElementById('active-orders-empty');
            if (cards.length === 0) {
                if (!emptyEl) {
                    emptyEl = document.createElement('div');
                    emptyEl.id = 'active-orders-empty';
                    emptyEl.className = 'col-span-2 bg-slate-900/60 border border-slate-800 rounded-2xl p-8 text-center text-slate-500 text-xs';
                    emptyEl.innerHTML = '<i data-lucide="inbox" class="w-10 h-10 mx-auto mb-2 text-slate-600"></i>Anda sedang tidak memiliki cucian aktif. Kunjungi cabang Klean Glass Laundry untuk mencuci pakaian Anda!';
                    container.appendChild(emptyEl);
                    window.createLucideIcons?.();
                }
            } else if (emptyEl) {
                emptyEl.remove();
            }
        }

        function statusBadgeClass(laundryStatus) {
            if (laundryStatus === 'siap_ambil') return 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30';
            if (laundryStatus === 'proses') return 'bg-blue-500/20 text-blue-300 border border-blue-500/30';
            return 'bg-amber-500/20 text-amber-300 border border-amber-500/30';
        }

        function taskBoxHtml(label, task) {
            const needed = Boolean(task?.needed);
            const done = Boolean(task?.done);
            const cls = needed
                ? (done ? 'bg-emerald-950/60 border border-emerald-500/40 text-emerald-300 font-bold' : 'bg-slate-800 text-slate-400')
                : 'bg-slate-900 text-slate-600';
            const text = needed ? (done ? '✓ Selesai' : 'Diproses') : '–';
            return `<div class="p-1.5 rounded-lg ${cls}"><div>${esc(label)}</div><div>${esc(text)}</div></div>`;
        }

        function paymentActionHtml(order) {
            if (order.payment_status === 'lunas') {
                return '<span class="px-3 py-1.5 rounded-xl bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 font-bold inline-flex items-center text-xs"><i data-lucide="check" class="w-3.5 h-3.5 mr-1"></i> Sudah Lunas</span>';
            }
            if (order.payment_status === 'menunggu_verifikasi') {
                return '<span class="px-3 py-1.5 rounded-xl bg-amber-500/20 text-amber-300 border border-amber-500/30 font-bold inline-flex items-center text-xs"><i data-lucide="clock" class="w-3.5 h-3.5 mr-1"></i> Verifikasi Kasir</span>';
            }
            const payUrl = order.payment_url || ('/pelanggan/pembayaran/' + encodeURIComponent(order.invoice_number));
            return `<a href="${esc(payUrl)}" class="px-4 py-2 rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-500 hover:to-indigo-500 text-white font-bold text-xs shadow-lg shadow-blue-600/30 transition inline-flex items-center"><i data-lucide="credit-card" class="w-3.5 h-3.5 mr-1.5"></i> Bayar Online</a>`;
        }

        function buildOrderCardHtml(order) {
            const itemsText = Array.isArray(order.items) && order.items.length
                ? order.items.map((it) => it.item_name).join(', ')
                : '-';

            return `
                <div class="bg-slate-900/80 backdrop-blur-xl border border-slate-800/90 rounded-2xl p-5 shadow-xl flex flex-col justify-between" id="order-card-${esc(order.id)}" data-order-card data-order-id="${esc(order.id)}">
                    <div>
                        <div class="flex items-center justify-between mb-3">
                            <span class="font-mono font-bold text-sm text-blue-400">${esc(order.invoice_number)}</span>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase ${statusBadgeClass(order.laundry_status)}">
                                ${esc(order.status_label)}
                            </span>
                        </div>
                        <div class="text-xs text-slate-300 mb-3 space-y-1">
                            <div>Paket: <strong class="text-white">${esc(itemsText)}</strong></div>
                            <div class="text-[11px] text-slate-400">Kecepatan: ${esc(order.multiplier_name || '-')} • Berat: ${esc(order.total_weight ?? 0)} Kg</div>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-800/70 border border-slate-700/70 mb-4 text-xs space-y-2">
                            <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Tahapan Pengerjaan:</div>
                            <div class="grid grid-cols-3 gap-2 text-center text-[10px]">
                                ${taskBoxHtml('Cuci', order.tasks?.cuci)}
                                ${taskBoxHtml('Kering', order.tasks?.kering)}
                                ${taskBoxHtml('Setrika', order.tasks?.setrika)}
                            </div>
                        </div>
                    </div>
                    <div class="pt-3 border-t border-slate-800 flex items-center justify-between text-xs">
                        <div>
                            <div class="text-[10px] text-slate-400">Total Tagihan:</div>
                            <div class="font-bold text-sm text-white">${esc(rp(order.grand_total))}</div>
                        </div>
                        <div>${paymentActionHtml(order)}</div>
                    </div>
                </div>
            `;
        }

        function upsertOrderCard(order) {
            if (!container || !order || !order.id) return;
            const existing = document.getElementById('order-card-' + order.id);

            if (order.laundry_status === 'selesai') {
                if (existing) existing.remove();
                ensureEmptyState();
                return;
            }

            const html = buildOrderCardHtml(order);
            if (existing) {
                existing.outerHTML = html;
            } else {
                const emptyEl = document.getElementById('active-orders-empty');
                if (emptyEl) emptyEl.remove();
                container.insertAdjacentHTML('afterbegin', html);
            }

            ensureEmptyState();
            window.createLucideIcons?.();
        }

        function updateActiveOrdersUI(orders) {
            if (!container || !Array.isArray(orders)) return;
            const activeIds = new Set(orders.map((o) => String(o.id)));

            container.querySelectorAll('[data-order-card]').forEach((card) => {
                if (!activeIds.has(String(card.getAttribute('data-order-id')))) {
                    card.remove();
                }
            });

            orders.slice().reverse().forEach((order) => upsertOrderCard(order));
            ensureEmptyState();
        }

        async function pollActiveOrders() {
            try {
                const res = await fetch('/api/pelanggan/cucian-aktif', {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                if (!res.ok) return;

                const json = await res.json();
                if (json.status === 'success' && Array.isArray(json.data)) {
                    updateActiveOrdersUI(json.data);
                }
            } catch (e) {
                console.warn('Live polling error:', e);
            }
        }

        let subscribed = false;
        function setupRealtime() {
            if (subscribed || !window.KleanRealtime) return;
            subscribed = true;

            window.KleanRealtime.onConnectionChange((state) => {
                if (!statusText || !statusDot) return;
                if (state === 'connected') {
                    statusText.textContent = 'Real-Time Live (WebSocket)';
                    statusDot.className = 'w-2.5 h-2.5 rounded-full bg-emerald-400 animate-pulse';
                } else {
                    statusText.textContent = 'Auto-Refresh Live Polling (8s)';
                    statusDot.className = 'w-2.5 h-2.5 rounded-full bg-amber-400 animate-pulse';
                }
            });

            const userId = document.querySelector('meta[name="auth-user-id"]')?.getAttribute('content');
            if (userId) {
                window.KleanRealtime.subscribePrivate('pelanggan.' + userId, {
                    TransaksiDibuat: (e) => e?.transaction && upsertOrderCard(e.transaction),
                    TahapanDiperbarui: (e) => e?.transaction && upsertOrderCard(e.transaction),
                    PembayaranDiperbarui: (e) => e?.transaction && upsertOrderCard(e.transaction),
                });
            }
        }

        document.addEventListener('DOMContentLoaded', setupRealtime);
        window.addEventListener('klean:realtime-ready', setupRealtime);
        setupRealtime();

        // Fallback polling 8 detik (tetap aktif jika WebSocket terputus)
        setInterval(() => {
            if (!window.KleanRealtime?.isConnected()) {
                pollActiveOrders();
            }
        }, 8000);
    })();
</script>
@endsection
