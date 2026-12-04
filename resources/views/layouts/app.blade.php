<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @auth
        <meta name="auth-user-id" content="{{ Auth::id() }}">
        <meta name="auth-user-role" content="{{ Auth::user()->role }}">
    @endauth
    <title>@yield('title', 'Klean Glass Laundry') — Sistem Manajemen Laundry</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/glassmorphism.css') }}">

    <style>
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: #0f172a; }
        ::-webkit-scrollbar-thumb { background: #334155; border-radius: 4px; }
        ::-webkit-scrollbar-thumb:hover { background: #475569; }
    </style>
    @stack('styles')
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 flex flex-col antialiased font-sans">
    <div class="flex h-screen overflow-hidden">
        <!-- Sidebar Overlay (Mobile) -->
        <div id="sidebar-overlay" onclick="toggleSidebar()" class="fixed inset-0 z-30 bg-black/60 backdrop-blur-sm hidden md:hidden"></div>

        <!-- Sidebar Navigation -->
        <aside id="sidebar" class="fixed inset-y-0 left-0 z-40 w-64 bg-slate-900/95 backdrop-blur-xl border-r border-slate-800 text-slate-300 flex flex-col transition-transform duration-200 ease-in-out md:static md:translate-x-0 -translate-x-full shadow-2xl">
            <!-- Sidebar Header / Logo -->
            <div class="h-16 px-6 flex items-center justify-between border-b border-slate-800 bg-slate-950/70">
                <a href="{{ url('/') }}" class="flex items-center space-x-3">
                    <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-blue-600 to-indigo-500 flex items-center justify-center text-white font-black text-lg tracking-wider shadow-lg shadow-blue-500/30 border border-blue-400/30">
                        KG
                    </div>
                    <div>
                        <div class="font-extrabold text-base text-white tracking-tight leading-none">Klean Glass</div>
                        <div class="text-[10px] text-blue-400 font-semibold tracking-wider uppercase mt-1">Laundry Management</div>
                    </div>
                </a>
                <button onclick="toggleSidebar()" class="md:hidden text-slate-400 hover:text-white focus:outline-none p-1">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <!-- Role Indicator Badge -->
            <div class="px-6 py-3 border-b border-slate-800/80 bg-slate-900/60 flex items-center justify-between text-xs">
                <span class="text-slate-400 font-medium">Divisi Otorisasi:</span>
                <span class="px-2.5 py-0.5 rounded-full font-bold uppercase tracking-wider text-[11px]
                    @if(Auth::user()->role === 'owner') bg-purple-500/20 text-purple-300 border border-purple-500/30
                    @elseif(Auth::user()->role === 'kasir') bg-emerald-500/20 text-emerald-300 border border-emerald-500/30
                    @elseif(Auth::user()->role === 'petugas') bg-amber-500/20 text-amber-300 border border-amber-500/30
                    @else bg-blue-500/20 text-blue-300 border border-blue-500/30
                    @endif">
                    {{ Auth::user()->role }}
                </span>
            </div>

            <!-- Navigation Links -->
            <nav class="flex-1 px-4 py-4 space-y-1.5 overflow-y-auto">
                @if(Auth::user()->role === 'owner')
                    <div class="pt-2 pb-1 text-[11px] font-bold text-slate-400 uppercase tracking-wider px-3">Menu Owner</div>
                    <a href="{{ route('owner.dashboard') }}" class="flex items-center px-3 py-2.5 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('owner.dashboard') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/30' : 'text-slate-400 hover:bg-slate-800/80 hover:text-white' }}">
                        <i data-lucide="layout-dashboard" class="w-4 h-4 mr-3"></i>
                        Dashboard Bisnis
                    </a>
                    <a href="{{ route('owner.layanan.index') }}" class="flex items-center px-3 py-2.5 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('owner.layanan.*') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/30' : 'text-slate-400 hover:bg-slate-800/80 hover:text-white' }}">
                        <i data-lucide="layers" class="w-4 h-4 mr-3"></i>
                        Master Layanan
                    </a>
                    <a href="{{ route('owner.karyawan.index') }}" class="flex items-center px-3 py-2.5 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('owner.karyawan.*') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/30' : 'text-slate-400 hover:bg-slate-800/80 hover:text-white' }}">
                        <i data-lucide="user-cog" class="w-4 h-4 mr-3"></i>
                        Kelola Karyawan
                    </a>
                    <a href="{{ route('owner.staff-applications.index') }}" class="flex items-center px-3 py-2.5 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('owner.staff-applications.*') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/30' : 'text-slate-400 hover:bg-slate-800/80 hover:text-white' }}">
                        <i data-lucide="user-check" class="w-4 h-4 mr-3"></i>
                        Persetujuan Pendaftar
                    </a>
                    <a href="{{ route('owner.laporan.index') }}" class="flex items-center px-3 py-2.5 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('owner.laporan.*') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/30' : 'text-slate-400 hover:bg-slate-800/80 hover:text-white' }}">
                        <i data-lucide="line-chart" class="w-4 h-4 mr-3"></i>
                        Laporan Keuangan
                    </a>
                @elseif(Auth::user()->role === 'kasir')
                    <div class="pt-2 pb-1 text-[11px] font-bold text-slate-400 uppercase tracking-wider px-3">Front Office Kasir</div>
                    <a href="{{ route('kasir.dashboard') }}" class="flex items-center px-3 py-2.5 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('kasir.dashboard') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/30' : 'text-slate-400 hover:bg-slate-800/80 hover:text-white' }}">
                        <i data-lucide="layout-dashboard" class="w-4 h-4 mr-3"></i>
                        Dashboard Kasir
                    </a>
                    <a href="{{ route('kasir.transaksi.pos') }}" class="flex items-center px-3 py-2.5 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('kasir.transaksi.pos') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/30' : 'text-slate-400 hover:bg-slate-800/80 hover:text-white' }}">
                        <i data-lucide="shopping-cart" class="w-4 h-4 mr-3"></i>
                        Kasir POS (Order)
                    </a>
                    <a href="{{ route('kasir.transaksi.index') }}" class="flex items-center px-3 py-2.5 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('kasir.transaksi.index', 'kasir.transaksi.show', 'kasir.transaksi.nota') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/30' : 'text-slate-400 hover:bg-slate-800/80 hover:text-white' }}">
                        <i data-lucide="receipt" class="w-4 h-4 mr-3"></i>
                        Daftar Transaksi
                    </a>
                    <a href="{{ route('kasir.pelanggan.index') }}" class="flex items-center px-3 py-2.5 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('kasir.pelanggan.*') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/30' : 'text-slate-400 hover:bg-slate-800/80 hover:text-white' }}">
                        <i data-lucide="users" class="w-4 h-4 mr-3"></i>
                        Data Pelanggan
                    </a>
                @elseif(Auth::user()->role === 'petugas')
                    <div class="pt-2 pb-1 text-[11px] font-bold text-slate-400 uppercase tracking-wider px-3">Divisi Produksi</div>
                    <a href="{{ route('petugas.dashboard') }}" class="flex items-center px-3 py-2.5 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('petugas.dashboard') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/30' : 'text-slate-400 hover:bg-slate-800/80 hover:text-white' }}">
                        <i data-lucide="activity" class="w-4 h-4 mr-3"></i>
                        Workspace Produksi
                    </a>
                @elseif(Auth::user()->role === 'pelanggan')
                    <div class="pt-2 pb-1 text-[11px] font-bold text-slate-400 uppercase tracking-wider px-3">Portal Pelanggan</div>
                    <a href="{{ route('pelanggan.dashboard') }}" class="flex items-center px-3 py-2.5 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('pelanggan.*') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/30' : 'text-slate-400 hover:bg-slate-800/80 hover:text-white' }}">
                        <i data-lucide="sparkles" class="w-4 h-4 mr-3"></i>
                        Cucian & Pesanan Saya
                    </a>
                @endif

                @if(Auth::user()->role !== 'pelanggan')
                    <div class="pt-4 pb-1 text-[11px] font-bold text-slate-400 uppercase tracking-wider px-3">Tautan Eksternal</div>
                    <a href="{{ route('tracking.index') }}" class="flex items-center px-3 py-2.5 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('tracking.index') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/30' : 'text-slate-400 hover:bg-slate-800/80 hover:text-white' }}">
                        <i data-lucide="search" class="w-4 h-4 mr-3"></i>
                        Tracking Publik
                    </a>
                @endif
            </nav>

            <!-- User Info & Logout -->
            <div class="p-4 border-t border-slate-800 bg-slate-950/60">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center space-x-3 overflow-hidden">
                        <div class="w-9 h-9 rounded-xl bg-slate-800 border border-slate-700 flex items-center justify-center font-bold text-blue-400 shrink-0">
                            {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                        </div>
                        <div class="truncate">
                            <div class="text-sm font-bold text-white truncate">{{ Auth::user()->name }}</div>
                            <div class="text-xs text-slate-400 truncate">{{ Auth::user()->email }}</div>
                        </div>
                    </div>
                </div>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full flex items-center justify-center px-3 py-2 rounded-xl text-xs font-bold text-rose-300 bg-rose-950/40 hover:bg-rose-900/50 border border-rose-800/40 transition">
                        <i data-lucide="log-out" class="w-3.5 h-3.5 mr-2"></i>
                        Keluar (Logout)
                    </button>
                </form>
            </div>
        </aside>

        <!-- Main Content Area -->
        <div class="flex-1 flex flex-col min-w-0 overflow-hidden bg-slate-950">
            <!-- Top Navbar -->
            <header class="h-16 bg-slate-900/80 backdrop-blur-xl border-b border-slate-800 flex items-center justify-between px-4 sm:px-6 z-20">
                <div class="flex items-center space-x-3">
                    <button onclick="toggleSidebar()" class="md:hidden text-slate-400 hover:text-white p-2 rounded-lg bg-slate-800 border border-slate-700">
                        <i data-lucide="menu" class="w-5 h-5"></i>
                    </button>
                    <h1 class="text-lg sm:text-xl font-bold text-white tracking-tight">@yield('title')</h1>
                </div>

                <div class="flex items-center space-x-4">
                    <div id="live-clock" class="hidden sm:inline-block px-3 py-1 rounded-lg bg-slate-800/80 border border-slate-700/60 text-xs font-mono font-medium text-slate-300">
                        --:--:-- WIB
                    </div>
                    <div class="flex items-center space-x-2 text-xs">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                        <span class="hidden md:inline text-slate-400 font-medium">Sistem Online (Lokal)</span>
                    </div>
                </div>
            </header>

            <!-- Flash Notifications -->
            @php
                $suppressWelcomeFlash = View::hasSection('suppress_welcome_flash')
                    && str_starts_with((string) session('success'), 'Selamat datang');
            @endphp
            <div class="px-4 sm:px-6 pt-4">
                @if(session('success') && ! $suppressWelcomeFlash)
                    <div class="flex items-center p-4 mb-3 rounded-2xl bg-emerald-950/70 border border-emerald-500/40 text-emerald-200 text-sm shadow-lg backdrop-blur-md">
                        <i data-lucide="check-circle" class="w-5 h-5 mr-3 text-emerald-400 shrink-0"></i>
                        <span>{{ session('success') }}</span>
                    </div>
                @endif

                @if(session('error'))
                    <div class="flex items-center p-4 mb-3 rounded-2xl bg-rose-950/70 border border-rose-500/40 text-rose-200 text-sm shadow-lg backdrop-blur-md">
                        <i data-lucide="alert-circle" class="w-5 h-5 mr-3 text-rose-400 shrink-0"></i>
                        <span>{{ session('error') }}</span>
                    </div>
                @endif

                @if(session('warning'))
                    <div class="flex items-center p-4 mb-3 rounded-2xl bg-amber-950/70 border border-amber-500/40 text-amber-200 text-sm shadow-lg backdrop-blur-md">
                        <i data-lucide="alert-triangle" class="w-5 h-5 mr-3 text-amber-400 shrink-0"></i>
                        <span>{{ session('warning') }}</span>
                    </div>
                @endif
            </div>

            <!-- Page Body -->
            <main class="flex-1 overflow-y-auto px-4 sm:px-6 pb-8">
                @yield('content')
            </main>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
