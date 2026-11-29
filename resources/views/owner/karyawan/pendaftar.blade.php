@extends('layouts.app')

@section('title', 'Persetujuan Pendaftar Karyawan')
@section('page_title', 'Pendaftar Karyawan')
@section('page_description', 'Tinjau pendaftar karyawan yang telah memverifikasi email')

@section('content')
<div class="space-y-5">
    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-950/70 border border-emerald-500/40 text-emerald-300 text-sm">{{ session('success') }}</div>
    @endif

    <div class="bg-slate-900/80 border border-slate-700/60 rounded-2xl overflow-hidden">
        @forelse($applications as $applicant)
            <div class="p-5 border-b border-slate-800 last:border-b-0 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div>
                    <div class="font-bold text-white">{{ $applicant->name }} <span class="text-xs text-blue-300 uppercase">{{ $applicant->role }}</span></div>
                    <div class="text-sm text-slate-400">{{ $applicant->email }} · {{ $applicant->phone }}</div>
                    <div class="text-xs text-emerald-400 mt-1">Email terverifikasi</div>
                </div>
                <div class="flex gap-2">
                    <form method="POST" action="{{ route('owner.staff-applications.update', $applicant) }}">
                        @csrf @method('PATCH')
                        <input type="hidden" name="approval_status" value="approved">
                        <button class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-sm font-semibold">Setujui</button>
                    </form>
                    <form method="POST" action="{{ route('owner.staff-applications.update', $applicant) }}">
                        @csrf @method('PATCH')
                        <input type="hidden" name="approval_status" value="rejected">
                        <button class="px-4 py-2 rounded-lg bg-rose-700 hover:bg-rose-600 text-white text-sm font-semibold">Tolak</button>
                    </form>
                </div>
            </div>
        @empty
            <div class="p-8 text-center text-slate-400">Belum ada pendaftar karyawan yang menunggu persetujuan.</div>
        @endforelse
    </div>
</div>
@endsection
