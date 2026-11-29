<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Klean Glass Laundry') — Tracking & Layanan</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/glassmorphism.css') }}">

    <style>
    </style>
    @stack('styles')
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 flex flex-col antialiased font-sans">
    <!-- Navbar -->
    <header class="bg-white/80 border-b border-slate-200 sticky top-0 z-30 backdrop-blur-xl">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
            <a href="{{ route('tracking.index') }}" class="flex items-center space-x-3">
                <div class="w-8 h-8 rounded-lg bg-blue-600 flex items-center justify-center text-white font-bold text-base">
                    KG
                </div>
                <div>
                    <span class="font-bold text-slate-900 tracking-tight text-base sm:text-lg">Klean Glass Laundry</span>
                    <span class="hidden sm:inline-block ml-2 px-2 py-0.5 text-[10px] font-semibold bg-blue-50 text-blue-700 border border-blue-200 rounded">Public Tracking</span>
                </div>
            </a>

            <div class="flex items-center space-x-3 text-sm">
                <a href="{{ route('tracking.index') }}" class="text-slate-600 hover:text-blue-600 font-medium px-2 py-1">
                    Cek Status
                </a>
                @auth
                    <a href="{{ route('dashboard') }}" class="inline-flex items-center px-4 py-2 rounded-lg bg-blue-600 text-white font-medium hover:bg-blue-700 transition">
                        <i data-lucide="layout-dashboard" class="w-4 h-4 mr-2"></i>
                        Dashboard
                    </a>
                @else
                    <a href="{{ route('login') }}" class="inline-flex items-center px-4 py-2 rounded-lg bg-slate-900 text-white font-medium hover:bg-slate-800 transition">
                        <i data-lucide="log-in" class="w-4 h-4 mr-2"></i>
                        Login Staff
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <!-- Content -->
    <main class="flex-1 max-w-6xl w-full mx-auto px-4 sm:px-6 py-8">
        @if(session('success'))
        <div class="mb-6 p-4 rounded-lg bg-emerald-50 border border-emerald-200 flex items-start space-x-3 text-emerald-800">
            <i data-lucide="check-circle-2" class="w-5 h-5 text-emerald-600 shrink-0 mt-0.5"></i>
            <div class="text-sm font-medium">{{ session('success') }}</div>
        </div>
        @endif

        @if(session('error'))
        <div class="mb-6 p-4 rounded-lg bg-rose-50 border border-rose-200 flex items-start space-x-3 text-rose-800">
            <i data-lucide="alert-circle" class="w-5 h-5 text-rose-600 shrink-0 mt-0.5"></i>
            <div class="text-sm font-medium">{{ session('error') }}</div>
        </div>
        @endif

        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="bg-white/80 border-t border-slate-200 py-6 mt-auto backdrop-blur-xl">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 text-center text-xs text-slate-500 space-y-1">
            <p class="font-semibold text-slate-700">Klean Glass Laundry Management System</p>
            <p>Bersih Higienis, Rapi Sempurna, Cepat & Terpercaya • WhatsApp: 0812-3456-7890</p>
            <p class="text-slate-400">© {{ date('Y') }} Klean Glass Laundry. Seluruh hak cipta dilindungi undang-undang.</p>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
