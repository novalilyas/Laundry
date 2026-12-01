@extends('layouts.app')

@section('title', 'Detail Transaksi ' . $transaction->invoice_number)

@section('content')
<div class="space-y-6">
    <!-- Top Action Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-center space-x-3">
            <a href="{{ route('kasir.transaksi.index') }}" class="p-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 border border-slate-700 transition">
                <i data-lucide="arrow-left" class="w-4 h-4"></i>
            </a>
            <div>
                <div class="flex items-center space-x-2">
                    <h2 class="text-lg font-black text-white font-mono">{{ $transaction->invoice_number }}</h2>
                    <span id="show-payment-badge" class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase
                        @if($transaction->payment_status === 'lunas') bg-emerald-500/20 text-emerald-300 border border-emerald-500/30
                        @elseif($transaction->payment_status === 'menunggu_verifikasi') bg-amber-500/20 text-amber-300 border border-amber-500/30
                        @else bg-rose-500/20 text-rose-300 border border-rose-500/30
                        @endif">
                        {{ $transaction->payment_status_label }}
                    </span>
                    <span id="show-laundry-badge" class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-slate-800 text-slate-300 border border-slate-700">
                        {{ $transaction->status_label }}
                    </span>
                </div>
                <p class="text-xs text-slate-400 mt-0.5">Dibuat pada {{ $transaction->created_at->translatedFormat('d F Y H:i') }}</p>
            </div>
        </div>

        <div class="flex items-center space-x-2">
            <a href="{{ route('kasir.transaksi.nota', $transaction->id) }}" target="_blank" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-white font-semibold text-xs border border-slate-700 flex items-center transition">
                <i data-lucide="printer" class="w-4 h-4 mr-1.5 text-blue-400"></i> Cetak Struk
            </a>

            @if($transaction->laundry_status === 'siap_ambil' && $transaction->payment_status === 'lunas')
                <form action="{{ route('kasir.transaksi.diambil', $transaction->id) }}" method="POST" onsubmit="return confirm('Serahkan cucian kepada pelanggan dan tandai Selesai?')">
                    @csrf
                    <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs shadow-lg shadow-emerald-600/30 flex items-center transition">
                        <i data-lucide="check-circle" class="w-4 h-4 mr-1.5"></i> Serahkan Cucian (Selesai)
                    </button>
                </form>
            @endif
        </div>
    </div>

    <!-- Verification Alert Banner if Pending -->
    @if($transaction->payment_status === 'menunggu_verifikasi')
        <div class="p-5 rounded-2xl bg-amber-950/70 border border-amber-500/50 shadow-xl backdrop-blur-xl">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="flex items-start space-x-3">
                    <div class="w-10 h-10 rounded-xl bg-amber-500/20 border border-amber-500/30 text-amber-400 flex items-center justify-center shrink-0">
                        <i data-lucide="alert-triangle" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-white">Pelanggan Telah Mengunggah Bukti Pembayaran Online</h3>
                        <p class="text-xs text-amber-200/80 mt-0.5">Periksa bukti transfer di bawah ini lalu konfirmasi penerimaan dana untuk mengubah status menjadi Lunas.</p>
                        @if($transaction->bukti_bayar)
                            <div class="mt-3">
                                <a href="{{ asset('storage/' . $transaction->bukti_bayar) }}" target="_blank" class="inline-flex items-center text-xs text-blue-400 hover:text-blue-300 font-semibold underline">
                                    <i data-lucide="image" class="w-3.5 h-3.5 mr-1"></i> Buka Foto Bukti Transfer di Tab Baru
                                </a>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="flex items-center space-x-2 shrink-0">
                    <form action="{{ route('kasir.transaksi.verifikasi', $transaction->id) }}" method="POST" onsubmit="return confirm('Setujui bukti pembayaran dan tandai transaksi LUNAS?')">
                        @csrf
                        <input type="hidden" name="action" value="setuju">
                        <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs shadow-lg shadow-emerald-600/30 transition flex items-center">
                            <i data-lucide="check" class="w-4 h-4 mr-1.5"></i> Setujui (Lunas)
                        </button>
                    </form>

                    <form action="{{ route('kasir.transaksi.verifikasi', $transaction->id) }}" method="POST" onsubmit="return confirm('Tolak bukti pembayaran ini?')">
                        @csrf
                        <input type="hidden" name="action" value="tolak">
                        <button type="submit" class="px-4 py-2 rounded-xl bg-rose-600/80 hover:bg-rose-600 text-white font-bold text-xs transition flex items-center">
                            <i data-lucide="x" class="w-4 h-4 mr-1.5"></i> Tolak
                        </button>
                    </form>
                </div>
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main: Items & Tasks (2 Cols) -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Production Tasks Progress -->
            <div class="bg-slate-900/70 backdrop-blur-xl border border-slate-800/80 rounded-2xl p-5 shadow-lg">
                <h3 class="text-sm font-bold text-white mb-3 flex items-center">
                    <i data-lucide="activity" class="w-4 h-4 mr-2 text-blue-400"></i>
                    Tahapan Pengerjaan Cucian (Non-Linear)
                </h3>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <!-- Cuci -->
                    <div class="p-3.5 rounded-xl border {{ $transaction->butuh_cuci ? ($transaction->cuci_selesai_at ? 'bg-emerald-950/40 border-emerald-500/40 text-emerald-200' : 'bg-slate-800/60 border-slate-700 text-slate-300') : 'bg-slate-900/40 border-slate-800/50 text-slate-500' }}">
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-xs font-bold">1. Pencucian</span>
                            @if(!$transaction->butuh_cuci)
                                <span class="text-[10px] text-slate-500 font-semibold">Tidak Butuh</span>
                            @elseif($transaction->cuci_selesai_at)
                                <span class="text-[10px] text-emerald-400 font-bold flex items-center"><i data-lucide="check" class="w-3 h-3 mr-0.5"></i> Selesai</span>
                            @else
                                <span class="text-[10px] text-amber-400 font-semibold">Menunggu</span>
                            @endif
                        </div>
                        <div class="text-[11px] text-slate-400">
                            {{ $transaction->cuci_selesai_at ? $transaction->cuci_selesai_at->format('d/m/Y H:i') : ($transaction->butuh_cuci ? 'Belum dicuci' : 'Dilewati') }}
                        </div>
                    </div>

                    <!-- Kering -->
                    <div class="p-3.5 rounded-xl border {{ $transaction->butuh_kering ? ($transaction->kering_selesai_at ? 'bg-emerald-950/40 border-emerald-500/40 text-emerald-200' : 'bg-slate-800/60 border-slate-700 text-slate-300') : 'bg-slate-900/40 border-slate-800/50 text-slate-500' }}">
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-xs font-bold">2. Pengeringan</span>
                            @if(!$transaction->butuh_kering)
                                <span class="text-[10px] text-slate-500 font-semibold">Tidak Butuh</span>
                            @elseif($transaction->kering_selesai_at)
                                <span class="text-[10px] text-emerald-400 font-bold flex items-center"><i data-lucide="check" class="w-3 h-3 mr-0.5"></i> Selesai</span>
                            @else
                                <span class="text-[10px] text-amber-400 font-semibold">Menunggu</span>
                            @endif
                        </div>
                        <div class="text-[11px] text-slate-400">
                            {{ $transaction->kering_selesai_at ? $transaction->kering_selesai_at->format('d/m/Y H:i') : ($transaction->butuh_kering ? 'Belum dikeringkan' : 'Dilewati') }}
                        </div>
                    </div>

                    <!-- Setrika -->
                    <div class="p-3.5 rounded-xl border {{ $transaction->butuh_setrika ? ($transaction->setrika_selesai_at ? 'bg-emerald-950/40 border-emerald-500/40 text-emerald-200' : 'bg-slate-800/60 border-slate-700 text-slate-300') : 'bg-slate-900/40 border-slate-800/50 text-slate-500' }}">
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-xs font-bold">3. Penyetrikaan</span>
                            @if(!$transaction->butuh_setrika)
                                <span class="text-[10px] text-slate-500 font-semibold">Tidak Butuh</span>
                            @elseif($transaction->setrika_selesai_at)
                                <span class="text-[10px] text-emerald-400 font-bold flex items-center"><i data-lucide="check" class="w-3 h-3 mr-0.5"></i> Selesai</span>
                            @else
                                <span class="text-[10px] text-amber-400 font-semibold">Menunggu</span>
                            @endif
                        </div>
                        <div class="text-[11px] text-slate-400">
                            {{ $transaction->setrika_selesai_at ? $transaction->setrika_selesai_at->format('d/m/Y H:i') : ($transaction->butuh_setrika ? 'Belum disetrika' : 'Dilewati') }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- Items Table -->
            <div class="bg-slate-900/70 backdrop-blur-xl border border-slate-800/80 rounded-2xl p-5 shadow-lg">
                <h3 class="text-sm font-bold text-white mb-3 flex items-center">
                    <i data-lucide="layers" class="w-4 h-4 mr-2 text-blue-400"></i>
                    Rincian Item Pakaian & Layanan
                </h3>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-slate-800 text-slate-400 uppercase tracking-wider text-[10px]">
                                <th class="py-2.5 px-3">Nama Layanan</th>
                                <th class="py-2.5 px-3">Tarif</th>
                                <th class="py-2.5 px-3 text-center">Jumlah</th>
                                <th class="py-2.5 px-3 text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800/60">
                            @foreach($transaction->items as $item)
                                <tr>
                                    <td class="py-3 px-3">
                                        <div class="font-bold text-white">{{ $item->item_name }}</div>
                                        <div class="text-[10px] text-slate-400">
                                            Tahap: 
                                            {{ $item->butuh_cuci ? 'Cuci' : '' }} 
                                            {{ $item->butuh_kering ? '+ Kering' : '' }} 
                                            {{ $item->butuh_setrika ? '+ Setrika' : '' }}
                                        </div>
                                    </td>
                                    <td class="py-3 px-3 text-slate-300">Rp {{ number_format($item->unit_price, 0, ',', '.') }} / {{ $item->unit }}</td>
                                    <td class="py-3 px-3 text-center font-bold text-white">{{ $item->quantity }} {{ $item->unit }}</td>
                                    <td class="py-3 px-3 text-right font-bold text-white">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach

                            @foreach($transaction->addons as $addon)
                                <tr class="text-indigo-300">
                                    <td class="py-2.5 px-3 font-semibold">+ Add-on: {{ $addon->addon_name }}</td>
                                    <td class="py-2.5 px-3 text-slate-400">-</td>
                                    <td class="py-2.5 px-3 text-center font-semibold">1 pkg</td>
                                    <td class="py-2.5 px-3 text-right font-bold">Rp {{ number_format($addon->price, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Payment Histories -->
            <div class="bg-slate-900/70 backdrop-blur-xl border border-slate-800/80 rounded-2xl p-5 shadow-lg">
                <h3 class="text-sm font-bold text-white mb-3 flex items-center">
                    <i data-lucide="receipt" class="w-4 h-4 mr-2 text-emerald-400"></i>
                    Riwayat Pembayaran
                </h3>

                <div class="space-y-2">
                    @forelse($transaction->payments as $p)
                        <div class="p-3 rounded-xl bg-slate-800/60 border border-slate-700/60 flex items-center justify-between text-xs">
                            <div>
                                <div class="font-bold text-white flex items-center space-x-2">
                                    <span>{{ $p->payment_code }}</span>
                                    <span class="px-2 py-0.2 rounded text-[10px] uppercase font-bold
                                        @if($p->status === 'verified') bg-emerald-500/20 text-emerald-300
                                        @elseif($p->status === 'pending') bg-amber-500/20 text-amber-300
                                        @else bg-rose-500/20 text-rose-300
                                        @endif">
                                        {{ $p->status }}
                                    </span>
                                </div>
                                <div class="text-[11px] text-slate-400 mt-0.5">
                                    Metode: <strong class="uppercase text-slate-300">{{ $p->payment_method }}</strong> • {{ $p->paid_at ? $p->paid_at->format('d/m/Y H:i') : '-' }}
                                    @if($p->notes) — <em>"{{ $p->notes }}"</em> @endif
                                </div>
                            </div>
                            <div class="text-right">
                                <span class="font-bold text-sm text-emerald-400">Rp {{ number_format($p->amount, 0, ',', '.') }}</span>
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-4 text-slate-500 text-xs">Belum ada catatan pembayaran</div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Sidebar Details & Pelunasan Box (1 Col) -->
        <div class="space-y-6">
            <!-- Customer Card -->
            <div class="bg-slate-900/70 backdrop-blur-xl border border-slate-800/80 rounded-2xl p-5 shadow-lg">
                <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-3">Informasi Pelanggan</h3>
                <div class="space-y-2 text-xs">
                    <div>
                        <div class="text-slate-400 text-[10px]">Nama Pelanggan</div>
                        <div class="text-white font-bold text-sm">{{ $transaction->customer->name ?? '-' }}</div>
                    </div>
                    <div>
                        <div class="text-slate-400 text-[10px]">No. WhatsApp / HP</div>
                        <div class="text-slate-200 font-mono font-semibold">{{ $transaction->customer->phone ?? '-' }}</div>
                    </div>
                    <div>
                        <div class="text-slate-400 text-[10px]">Alamat</div>
                        <div class="text-slate-300">{{ $transaction->customer->address ?? 'Tidak ada catatan alamat' }}</div>
                    </div>
                    <div>
                        <div class="text-slate-400 text-[10px]">Kasir Penanggung Jawab</div>
                        <div class="text-slate-200">{{ $transaction->user->name ?? 'Kasir Sistem' }}</div>
                    </div>
                </div>
            </div>

            <!-- Billing Breakdown -->
            <div class="bg-slate-900/90 backdrop-blur-2xl border border-slate-700/80 rounded-3xl p-6 shadow-2xl">
                <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-3">Rincian Finansial</h3>

                <div class="space-y-2.5 text-xs border-b border-slate-800 pb-4">
                    <div class="flex justify-between text-slate-300">
                        <span>Subtotal:</span>
                        <span class="font-semibold text-white">Rp {{ number_format($transaction->subtotal, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between text-slate-300">
                        <span>Kecepatan ({{ $transaction->multiplier_name }}):</span>
                        <span class="font-semibold text-amber-400">Rp {{ number_format($transaction->speed_charge, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between text-slate-300">
                        <span>Add-on:</span>
                        <span class="font-semibold text-indigo-300">Rp {{ number_format($transaction->addon_total, 0, ',', '.') }}</span>
                    </div>
                </div>

                <div class="py-3 border-b border-slate-800 flex justify-between items-baseline">
                    <span class="text-xs text-slate-400 font-semibold uppercase">Total Tagihan</span>
                    <span class="text-2xl font-black text-white">Rp {{ number_format($transaction->grand_total, 0, ',', '.') }}</span>
                </div>

                <div class="py-3 border-b border-slate-800 space-y-1.5 text-xs">
                    <div class="flex justify-between text-emerald-400">
                        <span>Sudah Dibayar:</span>
                        <span class="font-bold">Rp {{ number_format($transaction->paid_amount, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between text-rose-400">
                        <span>Sisa Tagihan:</span>
                        <span class="font-bold">Rp {{ number_format($transaction->remaining_amount, 0, ',', '.') }}</span>
                    </div>
                </div>

                <!-- Settle Button/Form if remaining > 0 -->
                @if($transaction->remaining_amount > 0)
                    <div class="pt-4 space-y-2.5">
                        <button type="button" onclick="window.openKasirQrisModal()" class="w-full py-3 rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-500 hover:to-indigo-500 text-white font-bold text-xs tracking-wide shadow-lg shadow-blue-600/30 transition flex items-center justify-center">
                            <i data-lucide="qr-code" class="w-4 h-4 mr-1.5"></i> Tampilkan QRIS / Tandai Lunas
                        </button>
                        <button type="button" onclick="document.getElementById('settle-modal').classList.remove('hidden'); document.getElementById('settle-modal').classList.add('flex');" class="w-full py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 text-emerald-300 font-bold text-xs tracking-wide transition">
                            Pelunasan Bertahap / Tunai Kasir
                        </button>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Modal Pelunasan Kasir -->
<div id="settle-modal" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm hidden items-center justify-center p-4">
    <div class="bg-slate-900 border border-slate-700 rounded-3xl w-full max-w-sm p-6 shadow-2xl relative">
        <div class="flex items-center justify-between mb-4 border-b border-slate-800 pb-3">
            <h3 class="text-sm font-bold text-white">Pelunasan Tagihan Kasir</h3>
            <button onclick="document.getElementById('settle-modal').classList.add('hidden')" class="text-slate-400 hover:text-white">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <form action="{{ route('kasir.transaksi.pelunasan', $transaction->id) }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-400 mb-1">Sisa Tagihan</label>
                <div class="text-xl font-black text-rose-400 font-mono">Rp {{ number_format($transaction->remaining_amount, 0, ',', '.') }}</div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Jumlah Yang Diterima (Rp)</label>
                <input type="number" name="amount" value="{{ (int)$transaction->remaining_amount }}" min="1" max="{{ (int)$transaction->remaining_amount }}" required class="w-full px-3.5 py-2 rounded-xl bg-slate-800 border border-slate-700 text-white text-sm font-bold text-right">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Metode Pembayaran</label>
                <select name="payment_method" class="w-full px-3.5 py-2 rounded-xl bg-slate-800 border border-slate-700 text-white text-xs">
                    <option value="tunai">Tunai / Cash</option>
                    <option value="qris">QRIS</option>
                    <option value="transfer">Transfer Bank</option>
                    <option value="ewallet">E-Wallet</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Catatan</label>
                <input type="text" name="notes" placeholder="Pelunasan saat pengambilan" class="w-full px-3.5 py-2 rounded-xl bg-slate-800 border border-slate-700 text-white text-xs">
            </div>

            <div class="flex items-center justify-end space-x-2 pt-2">
                <button type="button" onclick="document.getElementById('settle-modal').classList.add('hidden')" class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300 text-xs font-semibold">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 text-white text-xs font-bold hover:bg-emerald-500 shadow-lg shadow-emerald-600/30">Konfirmasi Pelunasan</button>
            </div>
        </form>
    </div>
</div>

@include('kasir.transaksi._qris_modal', [
    'transaction' => $transaction,
    'autoOpen' => false,
])

<script>
    (function () {
        const targetId = {{ $transaction->id }};
        const payBadge = document.getElementById('show-payment-badge');
        const laundryBadge = document.getElementById('show-laundry-badge');

        function handleUpdate(e) {
            const tx = e?.transaction;
            if (!tx || Number(tx.id) !== targetId) return;

            if (payBadge) {
                payBadge.textContent = tx.payment_status_label;
                const cls = tx.payment_status === 'lunas'
                    ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30'
                    : (tx.payment_status === 'menunggu_verifikasi'
                        ? 'bg-amber-500/20 text-amber-300 border border-amber-500/30'
                        : 'bg-rose-500/20 text-rose-300 border border-rose-500/30');
                payBadge.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase ' + cls;
            }

            if (laundryBadge) {
                laundryBadge.textContent = tx.status_label;
            }
        }

        let subscribed = false;
        function setupRealtime() {
            if (subscribed || !window.KleanRealtime) return;
            subscribed = true;
            window.KleanRealtime.subscribePrivate('operasional', {
                TahapanDiperbarui: handleUpdate,
                PembayaranDiperbarui: handleUpdate,
            });
        }

        document.addEventListener('DOMContentLoaded', setupRealtime);
        window.addEventListener('klean:realtime-ready', setupRealtime);
        setupRealtime();
    })();
</script>
@endsection
