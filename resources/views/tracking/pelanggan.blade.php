@extends('layouts.app')

@section('title', 'Tracking Publik')

@section('content')
<div class="max-w-4xl mx-auto px-4 py-8 sm:py-12 space-y-8 flex-1">
    <!-- Header Hero -->
    <div class="text-center max-w-xl mx-auto">
        <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-gradient-to-tr from-blue-600 to-indigo-500 text-white font-black text-2xl shadow-lg shadow-blue-500/30 mb-3 border border-blue-400/30">
            KG
        </div>
        <h1 class="text-2xl sm:text-3xl font-black text-white tracking-tight">Pelacakan Pesanan Real-Time</h1>
        <p class="text-xs sm:text-sm text-slate-400 mt-1">Masukkan nomor invoice atau nomor WhatsApp Anda untuk melihat progress pencucian pakaian secara akurat.</p>
    </div>

    <!-- Search Form -->
    <div class="bg-slate-900/80 backdrop-blur-xl border border-slate-700/80 rounded-3xl p-4 sm:p-6 shadow-2xl max-w-2xl mx-auto">
        <form action="{{ route('tracking.index') }}" method="GET" class="flex flex-col sm:flex-row gap-3">
            <div class="relative flex-1">
                <input type="text" name="q" value="{{ $search }}" required placeholder="Contoh: INV-20261123-0001 atau 0812345678"
                    class="w-full pl-10 pr-4 py-3 rounded-2xl bg-slate-800 border border-slate-700 text-white text-xs sm:text-sm placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-500">
                <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-3.5"></i>
            </div>
            <button type="submit" class="py-3 px-6 rounded-2xl bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-500 hover:to-indigo-500 text-white font-bold text-xs sm:text-sm shadow-lg shadow-blue-600/30 transition transform active:scale-95 whitespace-nowrap">
                Lacak Sekarang
            </button>
        </form>
    </div>

    <!-- Tracking Result (Portal Pelanggan) -->
    @if($searched)
        @if($transaction)
            <div class="bg-slate-900/90 backdrop-blur-2xl border border-slate-700/80 rounded-3xl p-6 sm:p-8 shadow-2xl max-w-2xl mx-auto space-y-6">
                <!-- Header Card -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-800 pb-5">
                    <div>
                        <div class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Hasil Pelacakan:</div>
                        <h2 class="text-xl font-black text-white font-mono mt-0.5">{{ $transaction->invoice_number }}</h2>
                        <div class="text-xs text-slate-300 mt-1">Pelanggan: <strong class="text-white">{{ $customerDisplayName }}</strong></div>
                    </div>

                    <div class="flex flex-col sm:items-end">
                        <span class="px-3 py-1 rounded-full text-xs font-bold uppercase
                            @if($transaction->laundry_status === 'siap_ambil') bg-emerald-500/20 text-emerald-300 border border-emerald-500/30
                            @elseif($transaction->laundry_status === 'proses') bg-blue-500/20 text-blue-300 border border-blue-500/30
                            @elseif($transaction->laundry_status === 'selesai') bg-slate-800 text-slate-300 border border-slate-700
                            @else bg-amber-500/20 text-amber-300 border border-amber-500/30
                            @endif">
                            {{ $transaction->status_label }}
                        </span>
                        <span class="text-[10px] text-slate-400 mt-1">Estimasi Selesai: {{ $transaction->estimated_completion_at ? $transaction->estimated_completion_at->format('d M Y H:i') : '-' }}</span>
                    </div>
                </div>

                <!-- Step Timeline -->
                <div>
                    <div class="text-xs font-bold text-white mb-3">Status Tahapan Pengerjaan:</div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="p-3.5 rounded-xl border {{ $transaction->butuh_cuci ? ($transaction->cuci_selesai_at ? 'bg-emerald-950/40 border-emerald-500/40 text-emerald-200' : 'bg-slate-800/80 border-slate-700 text-slate-300') : 'bg-slate-900/40 border-slate-800 text-slate-600' }}">
                            <div class="text-xs font-bold mb-1">1. Pencucian</div>
                            <div class="text-[11px] text-slate-400">
                                {{ $transaction->butuh_cuci ? ($transaction->cuci_selesai_at ? '✓ Selesai (' . $transaction->cuci_selesai_at->format('H:i') . ')' : 'Sedang/menunggu antrian') : 'Tidak diperlukan' }}
                            </div>
                        </div>

                        <div class="p-3.5 rounded-xl border {{ $transaction->butuh_kering ? ($transaction->kering_selesai_at ? 'bg-emerald-950/40 border-emerald-500/40 text-emerald-200' : 'bg-slate-800/80 border-slate-700 text-slate-300') : 'bg-slate-900/40 border-slate-800 text-slate-600' }}">
                            <div class="text-xs font-bold mb-1">2. Pengeringan</div>
                            <div class="text-[11px] text-slate-400">
                                {{ $transaction->butuh_kering ? ($transaction->kering_selesai_at ? '✓ Selesai (' . $transaction->kering_selesai_at->format('H:i') . ')' : 'Sedang/menunggu antrian') : 'Tidak diperlukan' }}
                            </div>
                        </div>

                        <div class="p-3.5 rounded-xl border {{ $transaction->butuh_setrika ? ($transaction->setrika_selesai_at ? 'bg-emerald-950/40 border-emerald-500/40 text-emerald-200' : 'bg-slate-800/80 border-slate-700 text-slate-300') : 'bg-slate-900/40 border-slate-800 text-slate-600' }}">
                            <div class="text-xs font-bold mb-1">3. Penyetrikaan</div>
                            <div class="text-[11px] text-slate-400">
                                {{ $transaction->butuh_setrika ? ($transaction->setrika_selesai_at ? '✓ Selesai (' . $transaction->setrika_selesai_at->format('H:i') . ')' : 'Sedang/menunggu antrian') : 'Tidak diperlukan' }}
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Billing Snapshot -->
                @if($canViewFullDetails)
                    <div class="p-4 rounded-2xl bg-slate-800/60 border border-slate-700/60 flex items-center justify-between text-xs">
                        <div>
                            <div class="text-slate-400 text-[10px]">Status Tagihan:</div>
                            <div class="font-bold text-white text-sm">
                                Rp {{ number_format($transaction->grand_total, 0, ',', '.') }}
                                <span class="text-xs ml-1 font-semibold uppercase
                                    {{ $transaction->payment_status === 'lunas' ? 'text-emerald-400' : 'text-rose-400' }}">
                                    ({{ $transaction->payment_status_label }})
                                </span>
                            </div>
                        </div>

                        <a href="{{ route('nota.public', $transaction->invoice_number) }}" target="_blank" class="px-3.5 py-1.5 rounded-xl bg-slate-700 hover:bg-slate-600 text-white font-semibold text-xs border border-slate-600 inline-flex items-center transition">
                            <i data-lucide="receipt" class="w-3.5 h-3.5 mr-1 text-blue-400"></i> Struk Digital
                        </a>
                    </div>
                @else
                    <div class="p-4 rounded-2xl bg-slate-800/60 border border-slate-700/60 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                        <div>
                            <div class="text-slate-400 text-[10px]">Status Pembayaran:</div>
                            <div class="font-bold text-sm uppercase {{ $transaction->payment_status === 'lunas' ? 'text-emerald-400' : 'text-rose-400' }}">
                                {{ $transaction->payment_status_label }}
                            </div>
                        </div>
                        <div class="text-[11px] text-slate-400">
                            Rincian biaya &amp; struk hanya ditampilkan untuk pemilik pesanan.
                        </div>
                    </div>
                @endif
            </div>
        @else
            <div class="bg-slate-900/80 backdrop-blur-xl border border-slate-800 rounded-3xl p-8 text-center text-slate-400 text-xs max-w-2xl mx-auto">
                <i data-lucide="file-question" class="w-10 h-10 mx-auto mb-2 text-slate-600"></i>
                <div class="font-bold text-white text-sm">Nomor Resi / Invoice Tidak Ditemukan</div>
                <p class="mt-1">Pastikan Anda memasukkan nomor invoice lengkap (contoh: <code>INV-20261123-0001</code>) atau nomor HP yang terdaftar saat transaksi.</p>
            </div>
        @endif
    @endif
</div>
@endsection
