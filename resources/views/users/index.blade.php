@extends('layouts.app')

@section('title', 'Kelola Pengguna — Klean Glass Laundry')
@section('page_title', 'Kelola Pengguna Sistem')
@section('page_description', 'Manajemen akun staf Admin, Kasir, Petugas Laundry, dan Owner')

@section('content')
<div class="space-y-5">
    <div class="bg-white rounded-xl p-4 sm:p-5 border border-slate-200 shadow-sm flex items-center justify-between">
        <div>
            <h3 class="text-sm font-bold text-slate-900">Daftar Akun Pengguna</h3>
            <p class="text-xs text-slate-500">Hak akses dibatasi berdasarkan role masing-masing</p>
        </div>
        <a href="{{ route('users.create') }}" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs shadow-sm transition flex items-center">
            <i data-lucide="user-plus" class="w-4 h-4 mr-1.5"></i>
            Tambah Pengguna Baru
        </a>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50 text-slate-500 font-semibold border-b border-slate-200 uppercase tracking-wider text-[11px]">
                    <tr>
                        <th class="py-3.5 px-4">Nama Staf</th>
                        <th class="py-3.5 px-4">Email</th>
                        <th class="py-3.5 px-4">Role / Hak Akses</th>
                        <th class="py-3.5 px-4">No. Telepon</th>
                        <th class="py-3.5 px-4 text-center">Status</th>
                        <th class="py-3.5 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($users as $u)
                    <tr class="hover:bg-slate-50/50 transition">
                        <td class="py-3.5 px-4 font-bold text-slate-900 flex items-center space-x-2">
                            <span class="w-7 h-7 rounded-full bg-slate-200 text-slate-700 flex items-center justify-center font-bold text-[10px] uppercase">
                                {{ substr($u->name, 0, 2) }}
                            </span>
                            <span>{{ $u->name }}</span>
                        </td>
                        <td class="py-3.5 px-4 font-mono text-slate-700">{{ $u->email }}</td>
                        <td class="py-3.5 px-4">
                            <span class="px-2.5 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider
                                @if($u->role === 'admin') bg-rose-50 text-rose-700 border border-rose-200
                                @elseif($u->role === 'kasir') bg-emerald-50 text-emerald-700 border border-emerald-200
                                @elseif($u->role === 'petugas') bg-amber-50 text-amber-700 border border-amber-200
                                @else bg-purple-50 text-purple-700 border border-purple-200
                                @endif">
                                {{ $u->role }}
                            </span>
                        </td>
                        <td class="py-3.5 px-4 text-slate-600">{{ $u->phone ?: '-' }}</td>
                        <td class="py-3.5 px-4 text-center">
                            @if($u->is_active)
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                Aktif
                            </span>
                            @else
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                Nonaktif
                            </span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-right space-x-1 whitespace-nowrap">
                            <a href="{{ route('users.edit', $u->id) }}" class="inline-flex items-center px-2 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-medium transition">
                                Edit
                            </a>
                            @if($u->id !== Auth::id())
                            <form action="{{ route('users.destroy', $u->id) }}" method="POST" class="inline" onsubmit="return confirm('Hapus / nonaktifkan pengguna {{ $u->name }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="inline-flex items-center px-2 py-1 rounded bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-medium transition">
                                    Hapus
                                </button>
                            </form>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
