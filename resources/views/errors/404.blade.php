<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 - Halaman Tidak Ditemukan | Klean Glass Laundry</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/glassmorphism.css') }}">
</head>
<body class="min-h-screen bg-gradient-to-br from-slate-900 via-slate-800 to-indigo-950 text-slate-100 flex items-center justify-center p-4 antialiased">
    <div class="relative w-full max-w-lg">
        <div class="absolute -top-10 -right-10 w-48 h-48 bg-blue-500/20 rounded-full blur-3xl pointer-events-none"></div>

        <div class="relative bg-slate-900/70 backdrop-blur-xl border border-slate-700/60 rounded-3xl p-8 sm:p-10 shadow-2xl text-center">
            <div class="inline-flex items-center justify-center w-20 h-20 rounded-2xl bg-blue-500/10 border border-blue-500/20 text-blue-400 mb-6 shadow-inner">
                <i data-lucide="file-question" class="w-10 h-10"></i>
            </div>

            <div class="text-xs uppercase font-bold tracking-widest text-blue-400 mb-2">Error 404 Not Found</div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight mb-3">
                Halaman Tidak Ditemukan
            </h1>

            <p class="text-slate-300 text-sm leading-relaxed mb-8">
                Tautan yang Anda tuju mungkin salah ketik, sudah dipindahkan, atau tidak terdaftar dalam sistem Klean Glass Laundry.
            </p>

            <div class="flex flex-col sm:flex-row items-center justify-center gap-3">
                <a href="{{ route('tracking.index') }}" class="w-full sm:w-auto px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-500 text-white font-semibold text-sm transition shadow-lg shadow-blue-600/30">
                    Halaman Tracking
                </a>
                <a href="{{ route('login') }}" class="w-full sm:w-auto px-6 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 font-medium text-sm transition border border-slate-700">
                    Masuk ke Sistem
                </a>
            </div>
        </div>
    </div>
</body>
</html>
