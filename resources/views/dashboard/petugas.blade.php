@extends('layouts.app')

@section('title', 'Dashboard Petugas — Klean Glass Laundry')
@section('page_title', 'Dashboard Operasional Petugas')
@section('page_description', 'Pantau status pengerjaan laundry dari cuci hingga siap diambil')

@section('content')
<div class="space-y-6">
    <!-- Top Action Banner -->
    <div class="bg-white rounded-xl p-6 border border-slate-200 shadow-sm flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-base font-bold text-slate-900">Alur Kerja Pengerjaan Laundry</h2>
            <p class="text-xs text-slate-500 mt-0.5">Kelola dan perbarui tahapan cucian pelanggan melalui papan Kanban interaktif.</p>
        </div>
        <a href="{{ route('operational.kanban') }}" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs shadow-sm transition inline-flex items-center">
            <i data-lucide="kanban" class="w-4 h-4 mr-2"></i>
            Buka Papan Kanban Operasional
        </a>
    </div>

    <!-- 5 Stage Queue Metric Cards -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
        <!-- 1. Barang Masuk -->
        <div class="bg-white rounded-xl p-4 border border-slate-200 shadow-sm text-center">
            <div class="w-8 h-8 rounded-lg bg-slate-100 text-slate-600 mx-auto flex items-center justify-center mb-2">
                <i data-lucide="inbox" class="w-4 h-4"></i>
            </div>
            <div class="text-2xl font-bold text-slate-800">{{ $counts['masuk'] }}</div>
            <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider mt-1">Barang Masuk</div>
        </div>

        <!-- 2. Dicuci -->
        <div class="bg-white rounded-xl p-4 border border-blue-200 shadow-sm text-center bg-blue-50/20">
            <div class="w-8 h-8 rounded-lg bg-blue-100 text-blue-600 mx-auto flex items-center justify-center mb-2">
                <i data-lucide="waves" class="w-4 h-4"></i>
            </div>
            <div class="text-2xl font-bold text-blue-700">{{ $counts['dicuci'] }}</div>
            <div class="text-[11px] font-semibold text-blue-600 uppercase tracking-wider mt-1">Dicuci</div>
        </div>

        <!-- 3. Dijemur -->
        <div class="bg-white rounded-xl p-4 border border-cyan-200 shadow-sm text-center bg-cyan-50/20">
            <div class="w-8 h-8 rounded-lg bg-cyan-100 text-cyan-600 mx-auto flex items-center justify-center mb-2">
                <i data-lucide="sun" class="w-4 h-4"></i>
            </div>
            <div class="text-2xl font-bold text-cyan-700">{{ $counts['dijemur'] }}</div>
            <div class="text-[11px] font-semibold text-cyan-600 uppercase tracking-wider mt-1">Dijemur / Dikeringkan</div>
        </div>

        <!-- 4. Disetrika -->
        <div class="bg-white rounded-xl p-4 border border-indigo-200 shadow-sm text-center bg-indigo-50/20">
            <div class="w-8 h-8 rounded-lg bg-indigo-100 text-indigo-600 mx-auto flex items-center justify-center mb-2">
                <i data-lucide="sparkles" class="w-4 h-4"></i>
            </div>
            <div class="text-2xl font-bold text-indigo-700">{{ $counts['disetrika'] }}</div>
            <div class="text-[11px] font-semibold text-indigo-600 uppercase tracking-wider mt-1">Disetrika</div>
        </div>

        <!-- 5. Siap Ambil -->
        <div class="bg-white rounded-xl p-4 border border-emerald-200 shadow-sm text-center bg-emerald-50/20">
            <div class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-600 mx-auto flex items-center justify-center mb-2">
                <i data-lucide="check-check" class="w-4 h-4"></i>
            </div>
            <div class="text-2xl font-bold text-emerald-700">{{ $counts['siap_ambil'] }}</div>
            <div class="text-[11px] font-semibold text-emerald-600 uppercase tracking-wider mt-1">Siap Diambil</div>
        </div>
    </div>

    <!-- Urgent Orders Queue -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-slate-200 flex items-center justify-between">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Antrean Prioritas Pengerjaan</h3>
                <p class="text-xs text-slate-500">Urutan pesanan berdasarkan batas estimasi selesai terdekat</p>
            </div>
            <a href="{{ route('operational.kanban') }}" class="text-xs text-blue-600 hover:text-blue-800 font-semibold flex items-center">
                Buka Kanban <i data-lucide="chevron-right" class="w-4 h-4 ml-0.5"></i>
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50/70 text-slate-500 font-semibold border-b border-slate-200 uppercase tracking-wider text-[11px]">
                    <tr>
                        <th class="py-3 px-4">No. Resi</th>
                        <th class="py-3 px-4">Pelanggan</th>
                        <th class="py-3 px-4">Layanan / Paket</th>
                        <th class="py-3 px-4">Status Sekarang</th>
                        <th class="py-3 px-4">Estimasi Selesai</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($urgentOrders as $order)
                    <tr class="hover:bg-slate-50/50 transition">
                        <td class="py-3 px-4 font-mono font-semibold text-slate-900">
                            {{ $order->invoice_number }}
                        </td>
                        <td class="py-3 px-4 font-medium text-slate-800">
                            {{ $order->customer->name ?? '-' }}
                        </td>
                        <td class="py-3 px-4">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold {{ $order->multiplier_rate > 1 ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-700' }}">
                                {{ $order->multiplier_name }}
                            </span>
                        </td>
                        <td class="py-3 px-4">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-blue-50 text-blue-700">
                                {{ $order->status_label }}
                            </span>
                        </td>
                        <td class="py-3 px-4">
                            @if($order->estimated_completion_at)
                                <div class="font-medium text-slate-800">{{ $order->estimated_completion_at->isoFormat('D MMM Y, HH:mm') }}</div>
                                <div class="text-[10px] text-slate-500">{{ $order->estimated_completion_at->diffForHumans() }}</div>
                            @else
                                <span class="text-slate-400">-</span>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-right">
                            <a href="{{ route('operational.kanban') }}" class="inline-flex items-center px-2.5 py-1 rounded bg-blue-600 hover:bg-blue-700 text-white font-medium text-xs transition">
                                Update Status
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="py-8 text-center text-slate-400">Tidak ada antrean cucian aktif saat ini.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
