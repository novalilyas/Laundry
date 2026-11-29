@extends('layouts.guest')

@php($employee = $employee ?? false)
@section('title', $employee ? 'Login Karyawan — Klean Glass Laundry' : 'Login Pelanggan — Klean Glass Laundry')

@section('content')
<div class="flex-1 flex items-center justify-center p-4 sm:p-6 relative overflow-hidden">
    <div class="absolute top-1/4 left-1/4 w-96 h-96 bg-blue-600/15 rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute bottom-1/4 right-1/4 w-96 h-96 bg-indigo-600/15 rounded-full blur-3xl pointer-events-none"></div>
    <div class="w-full max-w-md relative">
        <div class="bg-slate-900/80 backdrop-blur-2xl border border-slate-700/60 rounded-3xl p-6 sm:p-8 shadow-2xl">
            <div class="text-center mb-6">
                <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-gradient-to-tr from-blue-600 to-indigo-500 text-white font-black text-2xl shadow-lg shadow-blue-500/30 border border-blue-400/30 mb-3">KG</div>
                <h1 class="text-2xl font-black text-white tracking-tight">Klean Glass Laundry</h1>
                <p class="text-xs text-slate-400 mt-1">{{ $employee ? 'Masuk untuk mengakses dashboard karyawan' : 'Masuk untuk mengakses layanan pelanggan Anda' }}</p>
            </div>

            @if(session('error'))<div class="mb-4 p-3.5 rounded-xl bg-rose-950/70 border border-rose-500/40 text-rose-300 text-xs">{{ session('error') }}</div>@endif
            @if(session('success'))<div class="mb-4 p-3.5 rounded-xl bg-emerald-950/70 border border-emerald-500/40 text-emerald-300 text-xs">{{ session('success') }}</div>@endif

            <form action="{{ $employee ? route('karyawan.login.submit') : route('login.submit') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label for="email" class="block text-xs font-semibold text-slate-300 mb-1.5">Email Akun</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus class="w-full px-4 py-2.5 rounded-xl bg-slate-800/90 border border-slate-700 text-white placeholder-slate-500 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="nama@email.com">
                    @error('email')<p class="text-rose-400 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="password" class="block text-xs font-semibold text-slate-300 mb-1.5">Kata Sandi</label>
                    <input type="password" id="password" name="password" required class="w-full px-4 py-2.5 rounded-xl bg-slate-800/90 border border-slate-700 text-white placeholder-slate-500 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="••••••••">
                    @error('password')<p class="text-rose-400 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
                <label class="flex items-center space-x-2 cursor-pointer text-xs text-slate-400"><input type="checkbox" name="remember" class="rounded bg-slate-800 border-slate-700 text-blue-600"><span>Ingat saya</span></label>
                <button type="submit" class="w-full py-3 rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-500 hover:to-indigo-500 text-white font-bold text-sm tracking-wide shadow-lg shadow-blue-600/30">Masuk sebagai {{ $employee ? 'Karyawan' : 'Pelanggan' }}</button>
            </form>

            <div class="mt-6 pt-5 border-t border-slate-800/80 text-center text-xs text-slate-400">
                @if($employee)
                    Belum punya akun? <a href="{{ route('karyawan.register') }}" class="text-blue-400 hover:text-blue-300 font-semibold">Daftar sebagai karyawan</a>
                    <div class="mt-3"><a href="{{ route('login') }}" class="text-slate-300 hover:text-white">← Login sebagai pelanggan</a></div>
                @else
                    Belum punya akun pelanggan? <a href="{{ route('register') }}" class="text-blue-400 hover:text-blue-300 font-semibold">Daftar Akun Baru</a>
                    <div class="mt-3"><a href="{{ route('karyawan.login') }}" class="text-slate-300 hover:text-white">Login sebagai karyawan →</a></div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
