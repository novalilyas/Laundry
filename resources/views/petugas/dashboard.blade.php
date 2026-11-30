@extends('layouts.app')

@section('title', 'Workspace Produksi — Petugas Laundry')

@section('content')
<div class="space-y-6">
    <!-- Header & Summary KPI -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-base font-bold text-white tracking-tight">Antrean & Eksekusi Pengerjaan (Non-Linear)</h2>
            <p class="text-xs text-slate-400 mt-0.5">Kerjakan tahapan cuci, kering, atau setrika sesuai kebutuhan pesanan tanpa batasan urutan kaku</p>
        </div>
        <div class="flex flex-wrap items-center gap-2 text-xs">
            <span id="petugas-live-badge" class="px-3 py-1 rounded-xl bg-slate-900/80 text-slate-300 border border-slate-700 font-medium inline-flex items-center space-x-1.5">
                <span id="petugas-live-dot" class="w-2 h-2 rounded-full bg-amber-400 animate-pulse"></span>
                <span id="petugas-live-text">Fallback Polling (8s)</span>
            </span>
            <span class="px-3 py-1 rounded-xl bg-amber-500/20 text-amber-300 border border-amber-500/30 font-bold">
                <span id="stat-antrian">{{ $stats['antrian'] }}</span> Antrean
            </span>
            <span class="px-3 py-1 rounded-xl bg-blue-500/20 text-blue-300 border border-blue-500/30 font-bold">
                <span id="stat-proses">{{ $stats['proses'] }}</span> Sedang Diproses
            </span>
            <span class="px-3 py-1 rounded-xl bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 font-bold">
                <span id="stat-siap-ambil">{{ $stats['siap_ambil'] }}</span> Siap Diambil
            </span>
        </div>
    </div>

    <!-- Active Production Cards Grid -->
    @php
        $activeOrders = $prosesOrders->concat($antrianOrders);
    @endphp

    <div id="petugas-active-empty" class="bg-slate-900/70 backdrop-blur-xl border border-slate-800/80 rounded-2xl p-12 text-center shadow-lg {{ $activeOrders->isEmpty() ? '' : 'hidden' }}">
        <i data-lucide="sparkles" class="w-12 h-12 mx-auto mb-3 text-emerald-400"></i>
        <h3 class="text-base font-bold text-white mb-1">Seluruh Pakaian Telah Selesai Diproduksi!</h3>
        <p class="text-xs text-slate-400 max-w-md mx-auto">Saat ini tidak ada cucian dalam antrean maupun proses pengerjaan. Istirahat sejenak atau periksa pesanan siap diambil.</p>
    </div>

    <div id="petugas-active-grid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5 {{ $activeOrders->isEmpty() ? 'hidden' : '' }}">
        @foreach($activeOrders as $tx)
            <div id="order-card-{{ $tx->id }}" data-order-card data-order-id="{{ $tx->id }}" data-status="{{ $tx->laundry_status }}" class="bg-slate-900/80 backdrop-blur-xl border {{ $tx->laundry_status === 'proses' ? 'border-blue-500/40' : 'border-slate-800/90' }} rounded-2xl p-5 shadow-xl flex flex-col justify-between relative overflow-hidden">
                    <!-- Top Ribbon -->
                    <div>
                        <div class="flex items-center justify-between mb-3">
                            <span class="font-mono font-black text-sm text-blue-400">{{ $tx->invoice_number }}</span>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase
                                {{ $tx->laundry_status === 'proses' ? 'bg-blue-500/20 text-blue-300 border border-blue-500/30' : 'bg-amber-500/20 text-amber-300 border border-amber-500/30' }}">
                                {{ $tx->status_label }}
                            </span>
                        </div>

                        <div class="mb-3">
                            <div class="text-sm font-extrabold text-white">{{ $tx->customer->name ?? '-' }}</div>
                            <div class="text-[11px] text-slate-400 mt-0.5 flex items-center space-x-2">
                                <span>{{ ucfirst($tx->order_type) }}</span>
                                <span>•</span>
                                <span class="text-amber-400 font-semibold">{{ $tx->multiplier_name }}</span>
                                <span>•</span>
                                <span class="font-bold text-slate-200">{{ $tx->total_weight }} Kg</span>
                            </div>
                        </div>

                        <!-- Items Snapshot -->
                        <div class="p-2.5 rounded-xl bg-slate-800/60 border border-slate-700/60 mb-4 text-xs space-y-1">
                            @foreach($tx->items as $it)
                                <div class="flex justify-between text-slate-300 text-[11px]">
                                    <span class="truncate mr-1">• {{ $it->item_name }}</span>
                                    <span class="font-bold text-white shrink-0">{{ $it->quantity }} {{ $it->unit }}</span>
                                </div>
                            @endforeach
                            @if($tx->notes)
                                <div class="text-[10px] text-amber-300 pt-1 border-t border-slate-700/80 italic">
                                    "{{ $tx->notes }}"
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- Non-Linear Task Execution Checklist Buttons -->
                    <div class="pt-3 border-t border-slate-800 space-y-2">
                        <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-2">Checklist Tahapan (Bebas / Non-Linear):</div>

                        <!-- 1. Cuci -->
                        @if($tx->butuh_cuci)
                            <div class="flex items-center justify-between p-2 rounded-xl {{ $tx->cuci_selesai_at ? 'bg-emerald-950/40 border border-emerald-500/40 text-emerald-200' : 'bg-slate-800/80 border border-slate-700 text-slate-300' }}">
                                <div class="flex items-center space-x-2 text-xs">
                                    <i data-lucide="droplet" class="w-4 h-4 {{ $tx->cuci_selesai_at ? 'text-emerald-400' : 'text-blue-400' }}"></i>
                                    <div>
                                        <div class="font-bold">Pencucian</div>
                                        <div class="text-[10px] text-slate-400">{{ $tx->cuci_selesai_at ? 'Selesai: ' . $tx->cuci_selesai_at->format('H:i') : 'Belum selesai' }}</div>
                                    </div>
                                </div>
                                <form action="{{ route('petugas.transaksi.tugas', $tx->id) }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="tugas" value="cuci">
                                    <input type="hidden" name="action" value="{{ $tx->cuci_selesai_at ? 'batal' : 'selesai' }}">
                                    <button type="submit" class="px-2.5 py-1 rounded-lg text-[11px] font-bold transition {{ $tx->cuci_selesai_at ? 'bg-slate-700 text-slate-300 hover:bg-rose-900/50 hover:text-rose-300' : 'bg-blue-600 hover:bg-blue-500 text-white shadow' }}">
                                        {{ $tx->cuci_selesai_at ? 'Batal' : 'Centang Selesai' }}
                                    </button>
                                </form>
                            </div>
                        @endif

                        <!-- 2. Kering -->
                        @if($tx->butuh_kering)
                            <div class="flex items-center justify-between p-2 rounded-xl {{ $tx->kering_selesai_at ? 'bg-emerald-950/40 border border-emerald-500/40 text-emerald-200' : 'bg-slate-800/80 border border-slate-700 text-slate-300' }}">
                                <div class="flex items-center space-x-2 text-xs">
                                    <i data-lucide="sun" class="w-4 h-4 {{ $tx->kering_selesai_at ? 'text-emerald-400' : 'text-amber-400' }}"></i>
                                    <div>
                                        <div class="font-bold">Pengeringan</div>
                                        <div class="text-[10px] text-slate-400">{{ $tx->kering_selesai_at ? 'Selesai: ' . $tx->kering_selesai_at->format('H:i') : 'Belum selesai' }}</div>
                                    </div>
                                </div>
                                <form action="{{ route('petugas.transaksi.tugas', $tx->id) }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="tugas" value="kering">
                                    <input type="hidden" name="action" value="{{ $tx->kering_selesai_at ? 'batal' : 'selesai' }}">
                                    <button type="submit" class="px-2.5 py-1 rounded-lg text-[11px] font-bold transition {{ $tx->kering_selesai_at ? 'bg-slate-700 text-slate-300 hover:bg-rose-900/50 hover:text-rose-300' : 'bg-amber-600 hover:bg-amber-500 text-white shadow' }}">
                                        {{ $tx->kering_selesai_at ? 'Batal' : 'Centang Selesai' }}
                                    </button>
                                </form>
                            </div>
                        @endif

                        <!-- 3. Setrika -->
                        @if($tx->butuh_setrika)
                            <div class="flex items-center justify-between p-2 rounded-xl {{ $tx->setrika_selesai_at ? 'bg-emerald-950/40 border border-emerald-500/40 text-emerald-200' : 'bg-slate-800/80 border border-slate-700 text-slate-300' }}">
                                <div class="flex items-center space-x-2 text-xs">
                                    <i data-lucide="flame" class="w-4 h-4 {{ $tx->setrika_selesai_at ? 'text-emerald-400' : 'text-purple-400' }}"></i>
                                    <div>
                                        <div class="font-bold">Penyetrikaan</div>
                                        <div class="text-[10px] text-slate-400">{{ $tx->setrika_selesai_at ? 'Selesai: ' . $tx->setrika_selesai_at->format('H:i') : 'Belum selesai' }}</div>
                                    </div>
                                </div>
                                <form action="{{ route('petugas.transaksi.tugas', $tx->id) }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="tugas" value="setrika">
                                    <input type="hidden" name="action" value="{{ $tx->setrika_selesai_at ? 'batal' : 'selesai' }}">
                                    <button type="submit" class="px-2.5 py-1 rounded-lg text-[11px] font-bold transition {{ $tx->setrika_selesai_at ? 'bg-slate-700 text-slate-300 hover:bg-rose-900/50 hover:text-rose-300' : 'bg-purple-600 hover:bg-purple-500 text-white shadow' }}">
                                        {{ $tx->setrika_selesai_at ? 'Batal' : 'Centang Selesai' }}
                                    </button>
                                </form>
                            </div>
                        @endif

                        <div class="text-[10px] text-slate-400 text-center pt-1">
                            *Jika seluruh tahapan yang dibutuhkan selesai, status otomatis jadi <strong>Siap Ambil</strong>
                        </div>
                    </div>
            </div>
        @endforeach
    </div>

    <!-- Section: Order Siap Diambil -->
    <div id="petugas-siap-ambil-section" class="bg-slate-900/70 backdrop-blur-xl border border-slate-800/80 rounded-2xl p-5 shadow-lg {{ $siapAmbilOrders->isEmpty() ? 'hidden' : '' }}">
        <h3 class="text-sm font-bold text-white mb-3 flex items-center">
            <i data-lucide="package-check" class="w-4 h-4 mr-2 text-emerald-400"></i>
            Pesanan Telah Siap Diambil (Menunggu Pelanggan Datang)
        </h3>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-800 text-slate-400 uppercase tracking-wider text-[10px]">
                        <th class="py-2.5 px-3">No. Invoice</th>
                        <th class="py-2.5 px-3">Pelanggan</th>
                        <th class="py-2.5 px-3">Berat / Jumlah</th>
                        <th class="py-2.5 px-3 text-center">Status Produksi</th>
                        <th class="py-2.5 px-3 text-right">Waktu Siap</th>
                    </tr>
                </thead>
                <tbody id="petugas-siap-ambil-tbody" class="divide-y divide-slate-800/60">
                    @foreach($siapAmbilOrders as $sTx)
                        <tr id="siap-ambil-row-{{ $sTx->id }}" data-ready-row data-ready-id="{{ $sTx->id }}" class="hover:bg-slate-800/40 transition">
                            <td class="py-3 px-3 font-mono font-bold text-blue-400">{{ $sTx->invoice_number }}</td>
                            <td class="py-3 px-3 font-semibold text-white">{{ $sTx->customer->name ?? '-' }}</td>
                            <td class="py-3 px-3 text-slate-300">{{ $sTx->total_weight }} Kg ({{ $sTx->order_type }})</td>
                            <td class="py-3 px-3 text-center">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                                    Siap Diambil
                                </span>
                            </td>
                            <td class="py-3 px-3 text-right text-slate-400">{{ $sTx->updated_at->diffForHumans() }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    (function () {
        const activeGrid = document.getElementById('petugas-active-grid');
        const activeEmpty = document.getElementById('petugas-active-empty');
        const readySection = document.getElementById('petugas-siap-ambil-section');
        const readyTbody = document.getElementById('petugas-siap-ambil-tbody');
        const statAntrian = document.getElementById('stat-antrian');
        const statProses = document.getElementById('stat-proses');
        const statSiapAmbil = document.getElementById('stat-siap-ambil');
        const liveDot = document.getElementById('petugas-live-dot');
        const liveText = document.getElementById('petugas-live-text');

        const esc = (v) => window.KleanRealtime
            ? window.KleanRealtime.escapeHtml(v)
            : String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[c]));

        const csrf = () => window.KleanRealtime
            ? window.KleanRealtime.getCsrfToken()
            : (document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '');

        function ucfirst(str) {
            const s = String(str || '');
            return s ? s.charAt(0).toUpperCase() + s.slice(1) : '';
        }

        function refreshContainersAndStats(serverStats = null) {
            const activeCards = activeGrid ? activeGrid.querySelectorAll('[data-order-card]') : [];
            const readyRows = readyTbody ? readyTbody.querySelectorAll('[data-ready-row]') : [];

            if (activeGrid && activeEmpty) {
                activeGrid.classList.toggle('hidden', activeCards.length === 0);
                activeEmpty.classList.toggle('hidden', activeCards.length > 0);
            }
            if (readySection) {
                readySection.classList.toggle('hidden', readyRows.length === 0);
            }

            if (serverStats) {
                if (statAntrian) statAntrian.textContent = serverStats.antrian ?? 0;
                if (statProses) statProses.textContent = serverStats.proses ?? 0;
                if (statSiapAmbil) statSiapAmbil.textContent = serverStats.siap_ambil ?? 0;
            } else {
                let antrianCount = 0;
                let prosesCount = 0;
                activeCards.forEach((el) => {
                    if (el.getAttribute('data-status') === 'proses') prosesCount++;
                    else antrianCount++;
                });
                if (statAntrian) statAntrian.textContent = antrianCount;
                if (statProses) statProses.textContent = prosesCount;
                if (statSiapAmbil) statSiapAmbil.textContent = readyRows.length;
            }
        }

        function taskRowHtml(tx, key, label, icon, idleIconClass, idleBtnClass) {
            const task = tx.tasks?.[key];
            if (!task?.needed) return '';

            const done = Boolean(task.done);
            const boxClass = done
                ? 'bg-emerald-950/40 border border-emerald-500/40 text-emerald-200'
                : 'bg-slate-800/80 border border-slate-700 text-slate-300';
            const iconClass = done ? 'text-emerald-400' : idleIconClass;
            const timeText = done ? ('Selesai: ' + (task.time || '-')) : 'Belum selesai';
            const actionVal = done ? 'batal' : 'selesai';
            const btnClass = done
                ? 'bg-slate-700 text-slate-300 hover:bg-rose-900/50 hover:text-rose-300'
                : idleBtnClass;
            const btnText = done ? 'Batal' : 'Centang Selesai';

            return `
                <div class="flex items-center justify-between p-2 rounded-xl ${boxClass}">
                    <div class="flex items-center space-x-2 text-xs">
                        <i data-lucide="${icon}" class="w-4 h-4 ${iconClass}"></i>
                        <div>
                            <div class="font-bold">${esc(label)}</div>
                            <div class="text-[10px] text-slate-400">${esc(timeText)}</div>
                        </div>
                    </div>
                    <form action="/petugas/transaksi/${esc(tx.id)}/tugas" method="POST">
                        <input type="hidden" name="_token" value="${esc(csrf())}">
                        <input type="hidden" name="tugas" value="${esc(key)}">
                        <input type="hidden" name="action" value="${actionVal}">
                        <button type="submit" class="px-2.5 py-1 rounded-lg text-[11px] font-bold transition ${btnClass}">
                            ${btnText}
                        </button>
                    </form>
                </div>
            `;
        }

        function buildActiveCardHtml(tx) {
            const isProses = tx.laundry_status === 'proses';
            const borderClass = isProses ? 'border-blue-500/40' : 'border-slate-800/90';
            const badgeClass = isProses
                ? 'bg-blue-500/20 text-blue-300 border border-blue-500/30'
                : 'bg-amber-500/20 text-amber-300 border border-amber-500/30';

            const itemsHtml = (Array.isArray(tx.items) ? tx.items : []).map((it) => `
                <div class="flex justify-between text-slate-300 text-[11px]">
                    <span class="truncate mr-1">• ${esc(it.item_name)}</span>
                    <span class="font-bold text-white shrink-0">${esc(it.quantity)} ${esc(it.unit)}</span>
                </div>
            `).join('');

            const notesHtml = tx.notes
                ? `<div class="text-[10px] text-amber-300 pt-1 border-t border-slate-700/80 italic">"${esc(tx.notes)}"</div>`
                : '';

            return `
                <div id="order-card-${esc(tx.id)}" data-order-card data-order-id="${esc(tx.id)}" data-status="${esc(tx.laundry_status)}" class="bg-slate-900/80 backdrop-blur-xl border ${borderClass} rounded-2xl p-5 shadow-xl flex flex-col justify-between relative overflow-hidden">
                    <div>
                        <div class="flex items-center justify-between mb-3">
                            <span class="font-mono font-black text-sm text-blue-400">${esc(tx.invoice_number)}</span>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase ${badgeClass}">
                                ${esc(tx.status_label)}
                            </span>
                        </div>
                        <div class="mb-3">
                            <div class="text-sm font-extrabold text-white">${esc(tx.customer_name || '-')}</div>
                            <div class="text-[11px] text-slate-400 mt-0.5 flex items-center space-x-2">
                                <span>${esc(ucfirst(tx.order_type))}</span>
                                <span>•</span>
                                <span class="text-amber-400 font-semibold">${esc(tx.multiplier_name || '-')}</span>
                                <span>•</span>
                                <span class="font-bold text-slate-200">${esc(tx.total_weight ?? 0)} Kg</span>
                            </div>
                        </div>
                        <div class="p-2.5 rounded-xl bg-slate-800/60 border border-slate-700/60 mb-4 text-xs space-y-1">
                            ${itemsHtml}
                            ${notesHtml}
                        </div>
                    </div>
                    <div class="pt-3 border-t border-slate-800 space-y-2">
                        <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-2">Checklist Tahapan (Bebas / Non-Linear):</div>
                        ${taskRowHtml(tx, 'cuci', 'Pencucian', 'droplet', 'text-blue-400', 'bg-blue-600 hover:bg-blue-500 text-white shadow')}
                        ${taskRowHtml(tx, 'kering', 'Pengeringan', 'sun', 'text-amber-400', 'bg-amber-600 hover:bg-amber-500 text-white shadow')}
                        ${taskRowHtml(tx, 'setrika', 'Penyetrikaan', 'flame', 'text-purple-400', 'bg-purple-600 hover:bg-purple-500 text-white shadow')}
                        <div class="text-[10px] text-slate-400 text-center pt-1">
                            *Jika seluruh tahapan yang dibutuhkan selesai, status otomatis jadi <strong>Siap Ambil</strong>
                        </div>
                    </div>
                </div>
            `;
        }

        function buildReadyRowHtml(tx) {
            return `
                <tr id="siap-ambil-row-${esc(tx.id)}" data-ready-row data-ready-id="${esc(tx.id)}" class="hover:bg-slate-800/40 transition">
                    <td class="py-3 px-3 font-mono font-bold text-blue-400">${esc(tx.invoice_number)}</td>
                    <td class="py-3 px-3 font-semibold text-white">${esc(tx.customer_name || '-')}</td>
                    <td class="py-3 px-3 text-slate-300">${esc(tx.total_weight ?? 0)} Kg (${esc(tx.order_type || '')})</td>
                    <td class="py-3 px-3 text-center">
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                            Siap Diambil
                        </span>
                    </td>
                    <td class="py-3 px-3 text-right text-slate-400">${esc(tx.updated_at || 'Baru saja')}</td>
                </tr>
            `;
        }

        function upsertPetugasOrder(tx, skipStats = false) {
            if (!tx || !tx.id) return;
            const existingCard = document.getElementById('order-card-' + tx.id);
            const existingReady = document.getElementById('siap-ambil-row-' + tx.id);

            if (tx.laundry_status === 'antrian' || tx.laundry_status === 'proses') {
                if (existingReady) existingReady.remove();
                const html = buildActiveCardHtml(tx);
                if (existingCard) {
                    existingCard.outerHTML = html;
                } else if (activeGrid) {
                    activeGrid.insertAdjacentHTML('beforeend', html);
                }
            } else if (tx.laundry_status === 'siap_ambil') {
                if (existingCard) existingCard.remove();
                const rowHtml = buildReadyRowHtml(tx);
                if (existingReady) {
                    existingReady.outerHTML = rowHtml;
                } else if (readyTbody) {
                    readyTbody.insertAdjacentHTML('afterbegin', rowHtml);
                }
            } else {
                if (existingCard) existingCard.remove();
                if (existingReady) existingReady.remove();
            }

            if (!skipStats) {
                refreshContainersAndStats();
                window.createLucideIcons?.();
            }
        }

        function syncPetugasOrders(payload) {
            if (!payload) return;
            const activeOrders = Array.isArray(payload.active_orders) ? payload.active_orders : [];
            const readyOrders = Array.isArray(payload.siap_ambil_orders) ? payload.siap_ambil_orders : [];

            const activeIds = new Set(activeOrders.map((o) => String(o.id)));
            const readyIds = new Set(readyOrders.map((o) => String(o.id)));

            if (activeGrid) {
                activeGrid.querySelectorAll('[data-order-card]').forEach((el) => {
                    if (!activeIds.has(String(el.getAttribute('data-order-id')))) el.remove();
                });
            }
            if (readyTbody) {
                readyTbody.querySelectorAll('[data-ready-row]').forEach((el) => {
                    if (!readyIds.has(String(el.getAttribute('data-ready-id')))) el.remove();
                });
            }

            activeOrders.forEach((tx) => upsertPetugasOrder(tx, true));
            readyOrders.slice().reverse().forEach((tx) => upsertPetugasOrder(tx, true));

            refreshContainersAndStats(payload.stats || null);
            window.createLucideIcons?.();
        }

        async function pollPetugasOrders() {
            try {
                const res = await fetch('/api/petugas/antrean', {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });
                if (!res.ok) return;
                const json = await res.json();
                if (json.status === 'success' && json.data) {
                    syncPetugasOrders(json.data);
                }
            } catch (e) {
                console.warn('Petugas polling error:', e);
            }
        }

        let subscribed = false;
        function setupRealtime() {
            if (subscribed || !window.KleanRealtime) return;
            subscribed = true;

            window.KleanRealtime.onConnectionChange((state) => {
                if (!liveText || !liveDot) return;
                if (state === 'connected') {
                    liveText.textContent = 'Real-Time Live (WebSocket)';
                    liveDot.className = 'w-2 h-2 rounded-full bg-emerald-400 animate-pulse';
                } else {
                    liveText.textContent = 'Fallback Polling (8s)';
                    liveDot.className = 'w-2 h-2 rounded-full bg-amber-400 animate-pulse';
                }
            });

            window.KleanRealtime.subscribePrivate('operasional', {
                TransaksiDibuat: (e) => {
                    if (e?.transaction) upsertPetugasOrder(e.transaction);
                },
                TahapanDiperbarui: (e) => {
                    if (e?.transaction) upsertPetugasOrder(e.transaction);
                },
            });
        }

        document.addEventListener('DOMContentLoaded', setupRealtime);
        window.addEventListener('klean:realtime-ready', setupRealtime);
        setupRealtime();

        setInterval(() => {
            if (!window.KleanRealtime?.isConnected()) {
                pollPetugasOrders();
            }
        }, 8000);
    })();
</script>
@endsection
