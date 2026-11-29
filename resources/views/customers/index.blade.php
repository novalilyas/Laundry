@extends('layouts.app')

@section('title', 'Manajemen Pelanggan — Klean Glass Laundry')
@section('page_title', 'Data Pelanggan')
@section('page_description', 'Kelola database pelanggan, kontak WhatsApp, dan pantau riwayat pencucian')

@section('content')
<div class="space-y-5">
    <!-- Header with Search & Add button -->
    <div class="bg-white rounded-xl p-4 sm:p-5 border border-slate-200 shadow-sm flex flex-col sm:flex-row items-center justify-between gap-3">
        <form method="GET" action="{{ route('customers.index') }}" class="w-full sm:w-80">
            <div class="relative">
                <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                    <i data-lucide="search" class="w-4 h-4"></i>
                </span>
                <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama, WhatsApp, alamat..."
                    class="w-full pl-9 pr-3 py-2 rounded-lg border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 bg-slate-50/50">
            </div>
        </form>

        <a href="{{ route('customers.create') }}" class="w-full sm:w-auto px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs shadow-sm transition flex items-center justify-center">
            <i data-lucide="user-plus" class="w-4 h-4 mr-1.5"></i>
            Tambah Pelanggan Baru
        </a>
    </div>

    <!-- Customers Table -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50 text-slate-500 font-semibold border-b border-slate-200 uppercase tracking-wider text-[11px]">
                    <tr>
                        <th class="py-3.5 px-4">Nama Pelanggan</th>
                        <th class="py-3.5 px-4">Nomor WhatsApp</th>
                        <th class="py-3.5 px-4">Alamat</th>
                        <th class="py-3.5 px-4 text-center">Total Order</th>
                        <th class="py-3.5 px-4">Tanggal Daftar</th>
                        <th class="py-3.5 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($customers as $c)
                    <tr class="hover:bg-slate-50/60 transition">
                        <td class="py-3.5 px-4 font-bold text-slate-900">
                            <a href="{{ route('customers.show', $c->id) }}" class="hover:text-blue-600">
                                {{ $c->name }}
                            </a>
                        </td>
                        <td class="py-3.5 px-4 font-mono text-slate-700">
                            <a href="https://wa.me/{{ preg_replace('/^0/', '62', preg_replace('/[^0-9]/', '', $c->phone)) }}" target="_blank" class="text-emerald-700 hover:underline flex items-center">
                                <i data-lucide="message-circle" class="w-3.5 h-3.5 mr-1 text-emerald-600"></i>
                                {{ $c->phone }}
                            </a>
                        </td>
                        <td class="py-3.5 px-4 text-slate-500 max-w-xs truncate">
                            {{ $c->address ?: '-' }}
                        </td>
                        <td class="py-3.5 px-4 text-center">
                            <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700">
                                {{ $c->transactions_count }}
                            </span>
                        </td>
                        <td class="py-3.5 px-4 text-slate-500">
                            {{ $c->created_at->format('d/m/Y') }}
                        </td>
                        <td class="py-3.5 px-4 text-right space-x-1 whitespace-nowrap">
                            <a href="{{ route('customers.show', $c->id) }}" class="inline-flex items-center px-2 py-1 rounded bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-semibold transition">
                                Riwayat
                            </a>
                            <a href="{{ route('customers.edit', $c->id) }}" class="inline-flex items-center px-2 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-medium transition">
                                Edit
                            </a>
                            @if(Auth::user()->isAdmin())
                            <form action="{{ route('customers.destroy', $c->id) }}" method="POST" class="inline" onsubmit="return confirm('Hapus pelanggan ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="inline-flex items-center px-2 py-1 rounded bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-medium transition">
                                    Hapus
                                </button>
                            </form>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="py-12 text-center text-slate-400">Tidak ada data pelanggan yang ditemukan.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($customers->hasPages())
        <div class="p-4 border-t border-slate-200">
            {{ $customers->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
