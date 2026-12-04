<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Klean Glass Laundry')</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/glassmorphism.css') }}">
    @stack('styles')
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 flex flex-col antialiased font-sans">
    <!-- Navbar Public -->
    <header class="border-b border-slate-800 bg-slate-900/80 backdrop-blur-xl sticky top-0 z-30">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
            <a href="{{ route('tracking.index') }}" class="flex items-center space-x-3">
                <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-blue-600 to-indigo-500 flex items-center justify-center text-white font-black text-lg shadow-lg shadow-blue-500/30 border border-blue-400/30">
                    KG
                </div>
                <div>
                    <span class="font-extrabold text-base text-white tracking-tight leading-none block">Klean Glass</span>
                    <span class="text-[10px] text-blue-400 font-semibold tracking-wider uppercase block">Laundry Management</span>
                </div>
            </a>

            @if(View::hasSection('header_actions'))
                <div class="flex items-center space-x-3 text-sm">
                    @yield('header_actions')
                </div>
            @elseif(!View::hasSection('minimal_header'))
                <div class="flex items-center space-x-3 text-sm">
                    <a href="{{ route('tracking.index') }}" class="px-3 py-1.5 rounded-xl text-slate-300 hover:text-white hover:bg-slate-800 transition">
                        Cek Resi
                    </a>
                    @if(Auth::check())
                        <a href="{{ route('login') }}" class="px-4 py-1.5 rounded-xl bg-blue-600 hover:bg-blue-500 text-white font-semibold transition shadow-lg shadow-blue-600/30">
                            Dashboard
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="px-3.5 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 font-semibold border border-slate-700 transition">
                            Masuk
                        </a>
                        <a href="{{ route('register') }}" class="px-3.5 py-1.5 rounded-xl bg-blue-600 hover:bg-blue-500 text-white font-semibold transition shadow-lg shadow-blue-600/30">
                            Daftar
                        </a>
                    @endif
                </div>
            @endif
        </div>
    </header>

    <!-- Main Content -->
    <main class="flex-1 flex flex-col">
        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="border-t border-slate-800 bg-slate-950 py-6 text-center text-xs text-slate-500">
        <div class="max-w-7xl mx-auto px-4">
            &copy; {{ date('Y') }} Klean Glass Laundry. Solusi Cerdas Pengelolaan Laundry Berbasis Cloud & Lokal.
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
