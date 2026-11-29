@extends('layouts.guest')

@php($type = $type ?? 'customer')
@php($employee = $type === 'employee')
@section('title', $employee ? 'Daftar Akun Karyawan — Klean Glass Laundry' : 'Daftar Akun Pelanggan — Klean Glass Laundry')

@section('content')
<div class="flex-1 flex items-center justify-center p-4 sm:p-6 relative overflow-hidden">
    <div class="absolute top-1/4 right-1/4 w-96 h-96 bg-blue-600/15 rounded-full blur-3xl pointer-events-none"></div>
    <div class="w-full max-w-lg relative">
        <div class="bg-slate-900/80 backdrop-blur-2xl border border-slate-700/60 rounded-3xl p-6 sm:p-8 shadow-2xl">
            <div class="text-center mb-6">
                <div class="inline-flex items-center justify-center w-12 h-12 rounded-2xl bg-gradient-to-tr from-blue-600 to-indigo-500 text-white font-black text-xl shadow-lg mb-2">KG</div>
                <h1 class="text-2xl font-black text-white tracking-tight">Daftar Akun {{ $employee ? 'Karyawan' : 'Pelanggan' }}</h1>
                <p class="text-xs text-slate-400 mt-1">{{ $employee ? 'Pilih Kasir atau Petugas. Akun menunggu persetujuan Owner.' : 'Daftar untuk melacak cucian dan menggunakan pembayaran online' }}</p>
            </div>
            @if(session('error'))<div class="mb-4 p-3.5 rounded-xl bg-rose-950/70 border border-rose-500/40 text-rose-300 text-xs">{{ session('error') }}</div>@endif

            <form action="{{ $employee ? route('karyawan.register.submit') : route('register.submit') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label for="name" class="block text-xs font-semibold text-slate-300 mb-1">Nama Lengkap</label>
                    <input type="text" id="name" name="name" value="{{ old('name') }}" required autofocus class="w-full px-4 py-2.5 rounded-xl bg-slate-800/90 border border-slate-700 text-white text-sm" placeholder="Nama lengkap">
                    @error('name')<p class="text-rose-400 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="email" class="block text-xs font-semibold text-slate-300 mb-1">Email</label>
                        <input type="email" id="email" name="email" value="{{ old('email') }}" required class="w-full px-4 py-2.5 rounded-xl bg-slate-800/90 border border-slate-700 text-white text-sm" placeholder="nama@email.com">
                        @error('email')<p class="text-rose-400 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="phone" class="block text-xs font-semibold text-slate-300 mb-1">Nomor WhatsApp / HP</label>
                        <input type="text" id="phone" name="phone" value="{{ old('phone') }}" required class="w-full px-4 py-2.5 rounded-xl bg-slate-800/90 border border-slate-700 text-white text-sm" placeholder="081234567890">
                        @error('phone')<p class="text-rose-400 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>
                </div>

                @if($employee)
                    <div>
                        <label for="role" class="block text-xs font-semibold text-slate-300 mb-1">Posisi Karyawan</label>
                        <select id="role" name="role" required class="w-full px-4 py-2.5 rounded-xl bg-slate-800/90 border border-slate-700 text-white text-sm">
                            <option value="">Pilih posisi</option>
                            <option value="kasir" {{ old('role') === 'kasir' ? 'selected' : '' }}>Kasir</option>
                            <option value="petugas" {{ old('role') === 'petugas' ? 'selected' : '' }}>Petugas</option>
                        </select>
                        @error('role')<p class="text-rose-400 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>
                @else
                    <div>
                        <label for="address" class="block text-xs font-semibold text-slate-300 mb-1">Alamat Domisili (Opsional)</label>
                        <textarea id="address" name="address" rows="2" class="w-full px-4 py-2.5 rounded-xl bg-slate-800/90 border border-slate-700 text-white text-sm" placeholder="Alamat">{{ old('address') }}</textarea>
                        @error('address')<p class="text-rose-400 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="password" class="block text-xs font-semibold text-slate-300 mb-1">Kata Sandi</label>
                        <input type="password" id="password" name="password" required class="w-full px-4 py-2.5 rounded-xl bg-slate-800/90 border border-slate-700 text-white text-sm" placeholder="Min. 6 karakter">
                        @error('password')<p class="text-rose-400 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="password_confirmation" class="block text-xs font-semibold text-slate-300 mb-1">Konfirmasi Sandi</label>
                        <input type="password" id="password_confirmation" name="password_confirmation" required class="w-full px-4 py-2.5 rounded-xl bg-slate-800/90 border border-slate-700 text-white text-sm" placeholder="Ulangi sandi">
                    </div>
                </div>
                <button type="submit" class="w-full py-3 rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-500 hover:to-indigo-500 text-white font-bold text-sm shadow-lg">Daftar Sebagai {{ $employee ? 'Karyawan' : 'Pelanggan' }}</button>
            </form>

            <div class="mt-6 pt-5 border-t border-slate-800/80 text-center text-xs text-slate-400">
                Sudah memiliki akun? <a href="{{ $employee ? route('karyawan.login') : route('login') }}" class="text-blue-400 hover:text-blue-300 font-semibold">Masuk di sini</a>
                <div class="mt-3"><a href="{{ $employee ? route('register') : route('karyawan.register') }}" class="text-slate-300 hover:text-white">Daftar sebagai {{ $employee ? 'pelanggan' : 'karyawan' }}</a></div>
            </div>
        </div>
    </div>
</div>
@endsection
