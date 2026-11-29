@extends('layouts.app')

@section('title', 'Board Operasional Kanban — Klean Glass Laundry')
@section('page_title', 'Papan Operasional Laundry (Kanban)')
@section('page_description', 'Pantau dan perbarui tahapan pencucian secara visual dengan alur tervalidasi')

@section('content')
<div class="space-y-4">
    <!-- Top Filter & Legend -->
    <div class="bg-white rounded-xl p-4 border border-slate-200 shadow-sm flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 text-xs">
        <div class="flex items-center space-x-2 text-slate-600">
            <i data-lucide="info" class="w-4 h-4 text-blue-600"></i>
            <span>Alur Resmi: <strong>Masuk → Cuci → Jemur → Setrika → Siap Ambil → Diambil</strong></span>
        </div>
        <div class="flex items-center space-x-3 text-slate-500">
            <span class="flex items-center"><span class="w-2 h-2 rounded-full bg-emerald-500 mr-1.5"></span> Lunas</span>
            <span class="flex items-center"><span class="w-2 h-2 rounded-full bg-amber-500 mr-1.5"></span> DP / Belum Lunas</span>
        </div>
    </div>

    <!-- 6 Columns Kanban Board Container with horizontal scroll -->
    <div class="flex gap-4 overflow-x-auto pb-6 items-start">
        @php
            $stageColors = [
                'masuk' => ['border' => 'border-slate-300', 'bg' => 'bg-slate-100', 'text' => 'text-slate-800'],
                'dicuci' => ['border' => 'border-blue-300', 'bg' => 'bg-blue-100', 'text' => 'text-blue-800'],
                'dijemur' => ['border' => 'border-cyan-300', 'bg' => 'bg-cyan-100', 'text' => 'text-cyan-800'],
                'disetrika' => ['border' => 'border-indigo-300', 'bg' => 'bg-indigo-100', 'text' => 'text-indigo-800'],
                'siap_ambil' => ['border' => 'border-emerald-300', 'bg' => 'bg-emerald-100', 'text' => 'text-emerald-800'],
                'diambil' => ['border' => 'border-slate-400', 'bg' => 'bg-slate-200', 'text' => 'text-slate-700'],
            ];

            $nextActionLabels = [
                'masuk' => ['next' => 'dicuci', 'label' => 'Mulai Cuci'],
                'dicuci' => ['next' => 'dijemur', 'label' => 'Proses Jemur'],
                'dijemur' => ['next' => 'disetrika', 'label' => 'Mulai Setrika'],
                'disetrika' => ['next' => 'siap_ambil', 'label' => 'Siap Diambil'],
                'siap_ambil' => ['next' => 'diambil', 'label' => 'Serahkan ke Pelanggan'],
                'diambil' => null,
            ];
        @endphp

        @foreach($statuses as $statusCode => $statusTitle)
            @php
                $ordersInStage = $boardTransactions->get($statusCode, collect());
                $color = $stageColors[$statusCode];
                $action = $nextActionLabels[$statusCode];
            @endphp

            <div class="w-80 shrink-0 bg-slate-100/90 rounded-xl border border-slate-200 flex flex-col max-h-[calc(100vh-210px)]">
                <!-- Column Header -->
                <div class="p-3.5 border-b border-slate-200 flex items-center justify-between bg-white rounded-t-xl">
                    <div class="flex items-center space-x-2">
                        <span class="w-2.5 h-2.5 rounded-full {{ str_replace('text-', 'bg-', $color['text']) }}"></span>
                        <h4 class="text-xs font-bold text-slate-800 uppercase tracking-wide">{{ $statusTitle }}</h4>
                    </div>
                    <span class="px-2 py-0.5 rounded-full text-xs font-bold {{ $color['bg'] }} {{ $color['text'] }}">
                        {{ $ordersInStage->count() }}
                    </span>
                </div>

                <!-- Column Card List -->
                <div class="p-3 overflow-y-auto space-y-3 flex-1">
                    @forelse($ordersInStage as $order)
                    <div class="bg-white rounded-lg p-3.5 border border-slate-200 shadow-xs hover:shadow transition space-y-2.5">
                        <!-- Card Resi & Payment Badge -->
                        <div class="flex items-start justify-between">
                            <a href="{{ route('transactions.show', $order->id) }}" class="font-mono text-xs font-bold text-blue-600 hover:underline">
                                {{ $order->invoice_number }}
                            </a>
                            @if($order->payment_status === 'lunas')
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                Lunas
                            </span>
                            @else
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                DP
                            </span>
                            @endif
                        </div>

                        <!-- Customer Info -->
                        <div>
                            <div class="text-xs font-bold text-slate-900">{{ $order->customer->name ?? '-' }}</div>
                            <div class="text-[11px] text-slate-500 font-mono">{{ $order->customer->phone ?? '' }}</div>
                        </div>

                        <!-- Order Summary -->
                        <div class="text-[11px] text-slate-600 bg-slate-50 p-2 rounded border border-slate-100 space-y-0.5">
                            <div class="flex justify-between">
                                <span>Paket:</span>
                                <span class="font-semibold text-slate-800">{{ ucfirst($order->order_type) }} • {{ $order->multiplier_name }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span>Estimasi:</span>
                                <span class="font-semibold text-slate-800">{{ $order->estimated_completion_at ? $order->estimated_completion_at->isoFormat('D MMM, HH:mm') : '-' }}</span>
                            </div>
                        </div>

                        <!-- Advance Status Button (Petugas & Admin only) -->
                        @if((Auth::user()->isAdmin() || Auth::user()->isPetugas()) && $action)
                        <form action="{{ route('operational.status', $order->id) }}" method="POST" onsubmit="return confirm('Pindahkan status pesanan {{ $order->invoice_number }} ke tahap {{ $statuses[$action['next']] }}?')">
                            @csrf
                            <input type="hidden" name="new_status" value="{{ $action['next'] }}">
                            <button type="submit" class="w-full py-1.5 px-3 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs flex items-center justify-center transition shadow-xs">
                                <span>{{ $action['label'] }}</span>
                                <i data-lucide="arrow-right" class="w-3.5 h-3.5 ml-1"></i>
                            </button>
                        </form>
                        @elseif($statusCode === 'diambil')
                        <div class="text-center text-[11px] font-semibold text-slate-400 py-1">
                            ✓ Pesanan Selesai Diambil
                        </div>
                        @else
                        <div class="text-center text-[11px] text-slate-400 py-1">
                            Mode Lihat Saja
                        </div>
                        @endif
                    </div>
                    @empty
                    <div class="py-8 text-center text-xs text-slate-400">
                        Tidak ada pakaian di tahap ini
                    </div>
                    @endforelse
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection
