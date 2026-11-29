@extends('layouts.guest')

@section('title', 'Masuk ke Sistem — Klean Glass Laundry')

@section('content')
<div class="flex-1 flex items-center justify-center p-4 sm:p-6 relative overflow-hidden">
    <!-- Ambient Glass Lighting -->
    <div class="absolute top-1/4 left-1/4 w-96 h-96 bg-blue-600/15 rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute bottom-1/4 right-1/4 w-96 h-96 bg-indigo-600/15 rounded-full blur-3xl pointer-events-none"></div>

    <div class="w-full max-w-md relative">
        <div class="bg-slate-900/80 backdrop-blur-2xl border border-slate-700/60 rounded-3xl p-6 sm:p-8 shadow-2xl">
            <!-- Header -->
            <div class="text-center mb-6">
                <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-gradient-to-tr from-blue-600 to-indigo-500 text-white font-black text-2xl shadow-lg shadow-blue-500/30 border border-blue-400/30 mb-3">
                    KG
                </div>
                <h1 class="text-2xl font-black text-white tracking-tight">Klean Glass Laundry</h1>
                <p class="text-xs text-slate-400 mt-1">Masuk untuk mengakses dashboard operasional & layanan Anda</p>
            </div>

            <!-- Flash Error -->
            @if(session('error'))
                <div class="mb-4 p-3.5 rounded-xl bg-rose-950/70 border border-rose-500/40 text-rose-300 text-xs">
                    {{ session('error') }}
                </div>
            @endif

            @if(session('success'))
                <div class="mb-4 p-3.5 rounded-xl bg-emerald-950/70 border border-emerald-500/40 text-emerald-300 text-xs">
                    {{ session('success') }}
                </div>
            @endif

            <!-- 1-Click Role Login Demo Panel -->
            <div class="mb-6 p-3.5 rounded-2xl bg-slate-800/80 border border-slate-700/80">
                <div class="text-[11px] uppercase tracking-wider font-bold text-slate-400 mb-2 flex items-center justify-between">
                    <span>1-Click Demo Login</span>
                    <span class="text-[10px] text-blue-400">Pass: password123</span>
                </div>
                <div class="grid grid-cols-2 gap-2 text-xs">
                    <button type="button" onclick="fillLogin('owner@kleanglass.com', 'password123')" class="px-2.5 py-1.5 rounded-lg bg-purple-950/60 hover:bg-purple-900/70 border border-purple-800/50 text-purple-300 font-semibold text-left transition flex items-center space-x-1.5">
                        <span class="w-2 h-2 rounded-full bg-purple-400"></span>
                        <span class="truncate">Owner</span>
                    </button>
                    <button type="button" onclick="fillLogin('kasir@kleanglass.com', 'password123')" class="px-2.5 py-1.5 rounded-lg bg-emerald-950/60 hover:bg-emerald-900/70 border border-emerald-800/50 text-emerald-300 font-semibold text-left transition flex items-center space-x-1.5">
                        <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                        <span class="truncate">Kasir</span>
                    </button>
                    <button type="button" onclick="fillLogin('petugas@kleanglass.com', 'password123')" class="px-2.5 py-1.5 rounded-lg bg-amber-950/60 hover:bg-amber-900/70 border border-amber-800/50 text-amber-300 font-semibold text-left transition flex items-center space-x-1.5">
                        <span class="w-2 h-2 rounded-full bg-amber-400"></span>
                        <span class="truncate">Petugas</span>
                    </button>
                    <button type="button" onclick="fillLogin('pelanggan@kleanglass.com', 'password123')" class="px-2.5 py-1.5 rounded-lg bg-blue-950/60 hover:bg-blue-900/70 border border-blue-800/50 text-blue-300 font-semibold text-left transition flex items-center space-x-1.5">
                        <span class="w-2 h-2 rounded-full bg-blue-400"></span>
                        <span class="truncate">Pelanggan</span>
                    </button>
                </div>
            </div>

            <!-- Login Form -->
            <form action="{{ route('login') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label for="email" class="block text-xs font-semibold text-slate-300 mb-1.5">Email Akun</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus
                        class="w-full px-4 py-2.5 rounded-xl bg-slate-800/90 border border-slate-700 text-white placeholder-slate-500 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition"
                        placeholder="nama@kleanglass.com">
                    @error('email')
                        <p class="text-rose-400 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="password" class="block text-xs font-semibold text-slate-300">Kata Sandi</label>
                    </div>
                    <input type="password" id="password" name="password" required
                        class="w-full px-4 py-2.5 rounded-xl bg-slate-800/90 border border-slate-700 text-white placeholder-slate-500 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition"
                        placeholder="••••••••">
                    @error('password')
                        <p class="text-rose-400 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center justify-between text-xs text-slate-400">
                    <label class="flex items-center space-x-2 cursor-pointer">
                        <input type="checkbox" name="remember" class="rounded bg-slate-800 border-slate-700 text-blue-600 focus:ring-blue-500">
                        <span>Ingat saya</span>
                    </label>
                </div>

                <button type="submit" class="w-full py-3 rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-500 hover:to-indigo-500 text-white font-bold text-sm tracking-wide shadow-lg shadow-blue-600/30 transition transform active:scale-[0.98]">
                    Masuk Sekarang
                </button>
            </form>

            <div class="mt-6 pt-5 border-t border-slate-800/80 text-center text-xs text-slate-400">
                Belum punya akun pelanggan?
                <a href="{{ route('register') }}" class="text-blue-400 hover:text-blue-300 font-semibold ml-1">Daftar Akun Baru</a>
            </div>
        </div>
    </div>
</div>

<script>
    function fillLogin(email, password) {
        document.getElementById('email').value = email;
        document.getElementById('password').value = password;
    }
</script>
@endsection
