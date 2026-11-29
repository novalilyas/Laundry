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
        <div class="flex items-center space-x-2 text-xs">
            <span class="px-3 py-1 rounded-xl bg-amber-500/20 text-amber-300 border border-amber-500/30 font-bold">
                {{ $stats['antrian'] }} Antrean
            </span>
            <span class="px-3 py-1 rounded-xl bg-blue-500/20 text-blue-300 border border-blue-500/30 font-bold">
                {{ $stats['proses'] }} Sedang Diproses
            </span>
            <span class="px-3 py-1 rounded-xl bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 font-bold">
                {{ $stats['siap_ambil'] }} Siap Diambil
            </span>
        </div>
    </div>

    <!-- Active Production Cards Grid -->
    @php
        $activeOrders = $prosesOrders->concat($antrianOrders);
    @endphp

    @if($activeOrders->isEmpty())
        <div class="bg-slate-900/70 backdrop-blur-xl border border-slate-800/80 rounded-2xl p-12 text-center shadow-lg">
            <i data-lucide="sparkles" class="w-12 h-12 mx-auto mb-3 text-emerald-400"></i>
            <h3 class="text-base font-bold text-white mb-1">Seluruh Pakaian Telah Selesai Diproduksi!</h3>
            <p class="text-xs text-slate-400 max-w-md mx-auto">Saat ini tidak ada cucian dalam antrean maupun proses pengerjaan. Istirahat sejenak atau periksa pesanan siap diambil.</p>
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach($activeOrders as $tx)
                <div class="bg-slate-900/80 backdrop-blur-xl border {{ $tx->laundry_status === 'proses' ? 'border-blue-500/40' : 'border-slate-800/90' }} rounded-2xl p-5 shadow-xl flex flex-col justify-between relative overflow-hidden">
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
    @endif

    <!-- Section: Order Siap Diambil -->
    @if($siapAmbilOrders->isNotEmpty())
        <div class="bg-slate-900/70 backdrop-blur-xl border border-slate-800/80 rounded-2xl p-5 shadow-lg">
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
                    <tbody class="divide-y divide-slate-800/60">
                        @foreach($siapAmbilOrders as $sTx)
                            <tr class="hover:bg-slate-800/40 transition">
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
    @endif
</div>
@endsection
