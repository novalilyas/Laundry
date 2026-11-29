@extends('layouts.app')

@section('title', 'Riwayat Pelanggan — ' . $customer->name)

@section('content')
<div class="space-y-6">
    <div class="flex items-center space-x-3">
        <a href="{{ route('kasir.pelanggan.index') }}" class="p-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 border border-slate-700 transition">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
        </a>
        <div>
            <h2 class="text-base font-bold text-white tracking-tight">{{ $customer->name }}</h2>
            <p class="text-xs text-slate-400 mt-0.5">{{ $customer->phone }} • {{ $customer->address ?? 'Alamat tidak tersedia' }}</p>
        </div>
    </div>

    <!-- Customer History Table -->
    <div class="bg-slate-900/70 backdrop-blur-xl border border-slate-800/80 rounded-2xl p-5 shadow-lg">
        <h3 class="text-sm font-bold text-white mb-3">Seluruh Riwayat Transaksi Cucian</h3>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-800 text-slate-400 uppercase tracking-wider text-[10px]">
                        <th class="py-3 px-3">No. Invoice</th>
                        <th class="py-3 px-3">Tanggal</th>
                        <th class="py-3 px-3">Jenis</th>
                        <th class="py-3 px-3 text-right">Total Tagihan</th>
                        <th class="py-3 px-3 text-center">Status Bayar</th>
                        <th class="py-3 px-3 text-center">Status Laundry</th>
                        <th class="py-3 px-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60">
                    @forelse($customer->transactions as $tx)
                        <tr class="hover:bg-slate-800/40 transition">
                            <td class="py-3 px-3 font-mono font-bold text-blue-400">{{ $tx->invoice_number }}</td>
                            <td class="py-3 px-3 text-slate-400">{{ $tx->created_at->format('d/m/Y H:i') }}</td>
                            <td class="py-3 px-3 text-slate-300 capitalize">{{ $tx->order_type }} ({{ $tx->multiplier_name }})</td>
                            <td class="py-3 px-3 text-right font-bold text-white">Rp {{ number_format($tx->grand_total, 0, ',', '.') }}</td>
                            <td class="py-3 px-3 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase
                                    @if($tx->payment_status === 'lunas') bg-emerald-500/20 text-emerald-300 border border-emerald-500/30
                                    @elseif($tx->payment_status === 'menunggu_verifikasi') bg-amber-500/20 text-amber-300 border border-amber-500/30
                                    @else bg-rose-500/20 text-rose-300 border border-rose-500/30
                                    @endif">
                                    {{ $tx->payment_status_label }}
                                </span>
                            </td>
                            <td class="py-3 px-3 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-800 text-slate-300 border border-slate-700">
                                    {{ $tx->status_label }}
                                </span>
                            </td>
                            <td class="py-3 px-3 text-right">
                                <a href="{{ route('kasir.transaksi.show', $tx->id) }}" class="p-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-blue-400 border border-slate-700 transition inline-block">
                                    <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-slate-500">Pelanggan belum memiliki transaksi</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
