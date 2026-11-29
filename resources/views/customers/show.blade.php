@extends('layouts.app')

@section('title', 'Profil Pelanggan: ' . $customer->name . ' — Klean Glass Laundry')
@section('page_title', 'Profil Pelanggan')
@section('page_description', 'Riwayat order cucian dan status pembayaran atas nama ' . $customer->name)

@section('content')
<div class="space-y-6">
    <!-- Customer Header Card -->
    <div class="bg-white rounded-xl p-6 border border-slate-200 shadow-sm flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center space-x-3">
                <div class="w-12 h-12 rounded-xl bg-blue-100 text-blue-700 flex items-center justify-center font-bold text-lg">
                    {{ substr($customer->name, 0, 2) }}
                </div>
                <div>
                    <h2 class="text-lg font-bold text-slate-900">{{ $customer->name }}</h2>
                    <div class="text-xs text-slate-500 flex items-center mt-0.5 space-x-3">
                        <span class="font-mono text-slate-700">{{ $customer->phone }}</span>
                        <span>•</span>
                        <span>Terdaftar sejak {{ $customer->created_at->format('d M Y') }}</span>
                    </div>
                </div>
            </div>
            @if($customer->address)
            <div class="text-xs text-slate-600 mt-3">
                <span class="font-semibold text-slate-700">Alamat:</span> {{ $customer->address }}
            </div>
            @endif
        </div>

        <div class="flex items-center space-x-2">
            <a href="https://wa.me/{{ preg_replace('/^0/', '62', preg_replace('/[^0-9]/', '', $customer->phone)) }}" target="_blank"
                class="px-3.5 py-2 rounded-lg bg-emerald-50 text-emerald-700 hover:bg-emerald-100 font-semibold text-xs transition flex items-center">
                <i data-lucide="message-circle" class="w-4 h-4 mr-1.5"></i>
                WhatsApp
            </a>
            <a href="{{ route('customers.edit', $customer->id) }}" class="px-3.5 py-2 rounded-lg border border-slate-200 text-slate-700 text-xs font-semibold hover:bg-slate-50 transition">
                Edit
            </a>
            <a href="{{ route('customers.index') }}" class="px-3.5 py-2 rounded-lg border border-slate-200 text-slate-700 text-xs font-semibold hover:bg-slate-50 transition">
                Kembali
            </a>
        </div>
    </div>

    <!-- 2 Stats Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Transaksi</span>
            <div class="text-2xl font-bold text-slate-900 mt-2">{{ $customer->transactions->count() }} <span class="text-xs font-normal text-slate-500">Order</span></div>
        </div>

        <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Pengeluaran (Sudah Bayar)</span>
            <div class="text-2xl font-bold text-emerald-600 mt-2">Rp {{ number_format($totalSpent, 0, ',', '.') }}</div>
        </div>

        <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Sisa Tagihan Belum Lunas</span>
            <div class="text-2xl font-bold text-rose-600 mt-2">Rp {{ number_format($totalUnpaid, 0, ',', '.') }}</div>
        </div>
    </div>

    <!-- Transaction History Table -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-slate-200">
            <h3 class="text-sm font-bold text-slate-900">Riwayat Pesanan Laundry</h3>
            <p class="text-xs text-slate-500">Daftar transaksi yang dilakukan oleh {{ $customer->name }}</p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50 text-slate-500 font-semibold border-b border-slate-200 uppercase tracking-wider text-[11px]">
                    <tr>
                        <th class="py-3 px-4">No. Resi</th>
                        <th class="py-3 px-4">Tanggal Masuk</th>
                        <th class="py-3 px-4">Paket</th>
                        <th class="py-3 px-4">Total Biaya</th>
                        <th class="py-3 px-4">Status Bayar</th>
                        <th class="py-3 px-4">Status Laundry</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($customer->transactions as $trx)
                    <tr class="hover:bg-slate-50/50 transition">
                        <td class="py-3 px-4 font-mono font-bold text-slate-900">
                            {{ $trx->invoice_number }}
                        </td>
                        <td class="py-3 px-4 text-slate-500">
                            {{ $trx->created_at->format('d/m/Y H:i') }}
                        </td>
                        <td class="py-3 px-4">
                            {{ ucfirst($trx->order_type) }} • {{ $trx->multiplier_name }}
                        </td>
                        <td class="py-3 px-4 font-semibold text-slate-900">
                            Rp {{ number_format($trx->grand_total, 0, ',', '.') }}
                        </td>
                        <td class="py-3 px-4">
                            @if($trx->payment_status === 'lunas')
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                Lunas
                            </span>
                            @else
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                Belum Lunas
                            </span>
                            @endif
                        </td>
                        <td class="py-3 px-4">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-slate-100 text-slate-700">
                                {{ $trx->status_label }}
                            </span>
                        </td>
                        <td class="py-3 px-4 text-right space-x-1">
                            <a href="{{ route('transactions.receipt', $trx->id) }}" target="_blank" class="inline-flex items-center px-2 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-medium transition" title="Struk">
                                <i data-lucide="printer" class="w-3.5 h-3.5 mr-1"></i>
                                Struk
                            </a>
                            <a href="{{ route('transactions.show', $trx->id) }}" class="inline-flex items-center px-2.5 py-1 rounded bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-semibold transition">
                                Detail
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="py-8 text-center text-slate-400">Belum ada riwayat pesanan untuk pelanggan ini.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
