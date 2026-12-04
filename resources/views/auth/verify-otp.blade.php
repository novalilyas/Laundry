@extends('layouts.guest')

@section('minimal_header', '1')
@section('title', 'Verifikasi Email — Klean Glass Laundry')

@section('content')
<div class="flex-1 flex items-center justify-center p-4 sm:p-6">
    <div class="w-full max-w-md bg-slate-900/80 border border-slate-700/60 rounded-3xl p-6 sm:p-8 shadow-2xl">
        <div class="text-center mb-6">
            <div class="inline-flex items-center justify-center w-12 h-12 rounded-2xl bg-gradient-to-tr from-blue-600 to-indigo-500 text-white font-black text-xl mb-3">KG</div>
            <h1 class="text-2xl font-black text-white">Verifikasi Email</h1>
            <p class="text-sm text-slate-400 mt-2">Masukkan kode 6 digit yang dikirim ke <span class="text-slate-200">{{ $user->email }}</span>.</p>
            <p class="text-xs text-slate-500 mt-1">Kode berlaku 5 menit dan maksimal 5 percobaan.</p>
        </div>
        @if(session('success'))<div class="mb-4 p-3 rounded-xl bg-emerald-950/70 border border-emerald-500/40 text-emerald-300 text-xs">{{ session('success') }}</div>@endif
        @if($errors->any())<div class="mb-4 p-3 rounded-xl bg-rose-950/70 border border-rose-500/40 text-rose-300 text-xs">{{ $errors->first() }}</div>@endif
        <form method="POST" action="{{ route('otp.verify') }}" class="space-y-4">
            @csrf
            <label for="otp" class="block text-xs font-semibold text-slate-300">Kode OTP</label>
            <input id="otp" name="otp" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required class="w-full px-4 py-3 rounded-xl bg-slate-800 border border-slate-700 text-white text-center text-2xl tracking-[0.5em]" placeholder="000000">
            <button class="w-full py-3 rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 text-white font-bold">Verifikasi Email</button>
        </form>
        <form method="POST" action="{{ route('otp.resend') }}" class="mt-3">
            @csrf
            <button class="w-full py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 text-slate-200 text-sm">Kirim Ulang Kode</button>
        </form>
    </div>
</div>
@endsection
