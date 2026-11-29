<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 - Akses Ditolak | Klean Glass Laundry</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/glassmorphism.css') }}">
</head>
<body class="min-h-screen bg-gradient-to-br from-slate-900 via-slate-800 to-indigo-950 text-slate-100 flex items-center justify-center p-4 antialiased">
    <div class="relative w-full max-w-lg">
        <!-- Glass Decorative Glow -->
        <div class="absolute -top-10 -left-10 w-48 h-48 bg-rose-500/20 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute -bottom-10 -right-10 w-48 h-48 bg-blue-500/20 rounded-full blur-3xl pointer-events-none"></div>

        <div class="relative bg-slate-900/70 backdrop-blur-xl border border-slate-700/60 rounded-3xl p-8 sm:p-10 shadow-2xl text-center">
            <div class="inline-flex items-center justify-center w-20 h-20 rounded-2xl bg-rose-500/10 border border-rose-500/20 text-rose-400 mb-6 shadow-inner">
                <i data-lucide="shield-alert" class="w-10 h-10"></i>
            </div>

            <div class="text-xs uppercase font-bold tracking-widest text-rose-400 mb-2">Error 403 Forbidden</div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight mb-3">
                Akses Divisi Ditolak
            </h1>

            <p class="text-slate-300 text-sm leading-relaxed mb-6">
                {{ $exception->getMessage() ?: 'Anda tidak memiliki hak akses untuk membuka halaman atau divisi kerja ini. Setiap role terkunci pada batas otorisasinya masing-masing.' }}
            </p>

            <div class="p-4 rounded-xl bg-slate-800/80 border border-slate-700/50 mb-8 text-left text-xs text-slate-400">
                <div class="flex items-center justify-between mb-1">
                    <span>Role Anda Saat Ini:</span>
                    <span class="font-bold text-amber-300 uppercase">{{ Auth::check() ? Auth::user()->role : 'Guest' }}</span>
                </div>
                <div class="flex items-center justify-between">
                    <span>Status Keamanan:</span>
                    <span class="text-emerald-400 font-semibold">Strict Role Isolation Active</span>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row items-center justify-center gap-3">
                @if(Auth::check())
                    @php
                        $targetRoute = match(Auth::user()->role) {
                            'owner' => route('owner.dashboard'),
                            'kasir' => route('kasir.dashboard'),
                            'petugas' => route('petugas.dashboard'),
                            'pelanggan' => route('pelanggan.dashboard'),
                            default => route('login'),
                        };
                    @endphp
                    <a href="{{ $targetRoute }}" class="w-full sm:w-auto px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-500 text-white font-semibold text-sm transition shadow-lg shadow-blue-600/30">
                        Kembali ke Workspace Saya
                    </a>
                @else
                    <a href="{{ route('login') }}" class="w-full sm:w-auto px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-500 text-white font-semibold text-sm transition shadow-lg shadow-blue-600/30">
                        Masuk ke Akun
                    </a>
                @endif
                <a href="{{ route('tracking.index') }}" class="w-full sm:w-auto px-6 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 font-medium text-sm transition border border-slate-700">
                    Cek Status Resi
                </a>
            </div>
        </div>
    </div>
</body>
</html>
