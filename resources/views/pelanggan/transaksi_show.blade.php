@extends('layouts.app')

@section('title', 'Struk & Detail Transaksi ' . $transaction->invoice_number)

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <div class="flex items-center space-x-3">
        <a href="{{ route('pelanggan.dashboard') }}" class="p-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 border border-slate-700 transition">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
        </a>
        <div>
            <h2 class="text-base font-bold text-white tracking-tight">Detail Cucian & Struk Digital</h2>
            <p class="text-xs text-slate-400 mt-0.5">Invoice: <strong class="text-blue-400 font-mono">{{ $transaction->invoice_number }}</strong></p>
        </div>
    </div>

    <!-- Digital Receipt Card -->
    <div class="bg-slate-900/90 backdrop-blur-2xl border border-slate-700/80 rounded-3xl p-6 sm:p-8 shadow-2xl space-y-6">
        <!-- Receipt Header -->
        <div class="text-center border-b border-slate-800 pb-5">
            <div class="inline-flex items-center justify-center w-12 h-12 rounded-2xl bg-gradient-to-tr from-blue-600 to-indigo-500 text-white font-black text-xl shadow-lg shadow-blue-500/30 mb-2">
                KG
            </div>
            <h1 class="text-lg font-black text-white">KLEAN GLASS LAUNDRY</h1>
            <p class="text-xs text-slate-400 mt-0.5">Nota Resmi Layanan Laundry</p>
        </div>

        <!-- Order Information Table -->
        <div class="grid grid-cols-2 gap-3 text-xs border-b border-slate-800 pb-4">
            <div>
                <span class="text-slate-400 block text-[10px]">No. Invoice:</span>
                <span class="font-mono font-bold text-blue-400">{{ $transaction->invoice_number }}</span>
            </div>
            <div class="text-right">
                <span class="text-slate-400 block text-[10px]">Tanggal:</span>
                <span class="text-white font-semibold">{{ $transaction->created_at->format('d/m/Y H:i') }}</span>
            </div>
            <div>
                <span class="text-slate-400 block text-[10px]">Pelanggan:</span>
                <span class="text-white font-semibold">{{ $transaction->customer->name ?? '-' }}</span>
            </div>
            <div class="text-right">
                <span class="text-slate-400 block text-[10px]">Status Cucian:</span>
                <span class="font-bold text-emerald-400 uppercase text-[11px]">{{ $transaction->status_label }}</span>
            </div>
        </div>

        <!-- Items -->
        <div class="space-y-2 text-xs border-b border-slate-800 pb-4">
            <div class="font-bold text-slate-300 uppercase tracking-wider text-[10px] mb-2">Rincian Item:</div>
            @foreach($transaction->items as $it)
                <div class="flex justify-between items-center text-slate-200">
                    <div>
                        <div class="font-semibold">{{ $it->item_name }}</div>
                        <div class="text-[10px] text-slate-400">{{ $it->quantity }} {{ $it->unit }} @ Rp {{ number_format($it->unit_price, 0, ',', '.') }}</div>
                    </div>
                    <div class="font-bold">Rp {{ number_format($it->subtotal, 0, ',', '.') }}</div>
                </div>
            @endforeach
            @foreach($transaction->addons as $ad)
                <div class="flex justify-between items-center text-indigo-300">
                    <div>+ {{ $ad->addon_name }}</div>
                    <div class="font-bold">Rp {{ number_format($ad->price, 0, ',', '.') }}</div>
                </div>
            @endforeach
        </div>

        <!-- Financial Summary -->
        <div class="space-y-2 text-xs border-b border-slate-800 pb-4">
            <div class="flex justify-between text-slate-300">
                <span>Total Tagihan:</span>
                <span class="font-extrabold text-white text-sm">Rp {{ number_format($transaction->grand_total, 0, ',', '.') }}</span>
            </div>
            <div class="flex justify-between text-emerald-400">
                <span>Sudah Dibayar:</span>
                <span class="font-bold">Rp {{ number_format($transaction->paid_amount, 0, ',', '.') }}</span>
            </div>
            <div class="flex justify-between text-slate-300">
                <span>Status Pembayaran:</span>
                <span class="font-bold uppercase text-[11px] text-emerald-300">{{ $transaction->payment_status_label }}</span>
            </div>
        </div>

        <!-- QR Code Placeholder -->
        <div class="text-center pt-2">
            <div class="inline-block p-3 rounded-2xl bg-white text-slate-900 text-center font-mono text-[10px] font-bold shadow-lg">
                [ QR CODE TRACKING ]<br>
                {{ $transaction->invoice_number }}
            </div>
            <p class="text-[10px] text-slate-400 mt-2">Pindai kode QR untuk melihat pelacakan publik secara mandiri.</p>
        </div>
    </div>
</div>
@endsection
