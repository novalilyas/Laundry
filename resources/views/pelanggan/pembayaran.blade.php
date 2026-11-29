@extends('layouts.app')

@section('title', 'Pembayaran Tagihan — ' . $transaction->invoice_number)

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <div class="flex items-center space-x-3">
        <a href="{{ route('pelanggan.dashboard') }}" class="p-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 border border-slate-700 transition">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
        </a>
        <div>
            <h2 class="text-base font-bold text-white tracking-tight">Selesaikan Pembayaran Laundry</h2>
            <p class="text-xs text-slate-400 mt-0.5">Tagihan No. Resi: <strong class="text-blue-400 font-mono">{{ $transaction->invoice_number }}</strong></p>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-5 gap-6">
        <!-- Billing Details (2 Cols) -->
        <div class="md:col-span-2 space-y-4">
            <div class="bg-slate-900/80 backdrop-blur-xl border border-slate-800/80 rounded-2xl p-5 shadow-lg">
                <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-3">Ringkasan Tagihan</h3>

                <div class="space-y-2 text-xs border-b border-slate-800 pb-3">
                    <div class="flex justify-between text-slate-300">
                        <span>Subtotal:</span>
                        <span class="font-semibold text-white">Rp {{ number_format($transaction->subtotal, 0, ',', '.') }}</span>
                    </div>
                    @if($transaction->speed_charge > 0)
                        <div class="flex justify-between text-slate-300">
                            <span>Kecepatan:</span>
                            <span class="font-semibold text-amber-400">Rp {{ number_format($transaction->speed_charge, 0, ',', '.') }}</span>
                        </div>
                    @endif
                    @if($transaction->addon_total > 0)
                        <div class="flex justify-between text-slate-300">
                            <span>Add-on:</span>
                            <span class="font-semibold text-indigo-300">Rp {{ number_format($transaction->addon_total, 0, ',', '.') }}</span>
                        </div>
                    @endif
                </div>

                <div class="py-3 border-b border-slate-800">
                    <div class="text-[10px] text-slate-400 font-semibold uppercase">Total Tagihan:</div>
                    <div class="text-2xl font-black text-white">Rp {{ number_format($transaction->grand_total, 0, ',', '.') }}</div>
                    @if($transaction->remaining_amount > 0 && $transaction->remaining_amount < $transaction->grand_total)
                        <div class="text-xs text-rose-400 font-bold mt-1">Sisa yang harus dibayar: Rp {{ number_format($transaction->remaining_amount, 0, ',', '.') }}</div>
                    @endif
                </div>

                <!-- Payment Accounts Info -->
                <div class="pt-3 space-y-2.5 text-xs">
                    <div class="font-bold text-slate-300">Tujuan Rekening Pembayaran:</div>
                    <div class="p-2.5 rounded-xl bg-slate-800/70 border border-slate-700/60">
                        <div class="text-[10px] text-blue-400 font-bold">BCA (Bank Central Asia)</div>
                        <div class="text-white font-mono font-bold text-sm tracking-wide">8830-1928-3341</div>
                        <div class="text-[10px] text-slate-400 mt-0.5">a.n. Klean Glass Laundry</div>
                    </div>
                    <div class="p-2.5 rounded-xl bg-slate-800/70 border border-slate-700/60">
                        <div class="text-[10px] text-emerald-400 font-bold">QRIS (Semua E-Wallet)</div>
                        <div class="text-[11px] text-slate-300">Scan QRIS Klean Glass di outlet atau hubungi admin</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Upload Form (3 Cols) -->
        <div class="md:col-span-3">
            <div class="bg-slate-900/90 backdrop-blur-2xl border border-slate-700/80 rounded-3xl p-6 shadow-2xl">
                <h3 class="text-sm font-bold text-white mb-1 flex items-center">
                    <i data-lucide="upload" class="w-4 h-4 mr-2 text-blue-400"></i>
                    Form Konfirmasi & Upload Bukti Transfer
                </h3>
                <p class="text-xs text-slate-400 mb-5">Unggah foto atau tangkapan layar (screenshot) bukti transfer Anda</p>

                <form action="{{ route('pelanggan.pembayaran.proses', $transaction->invoice_number) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf

                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">Metode Pembayaran Yang Digunakan</label>
                        <select name="payment_method" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-800 border border-slate-700 text-white text-xs focus:ring-2 focus:ring-blue-500">
                            <option value="transfer">Transfer Bank (BCA / Mandiri / BRI)</option>
                            <option value="qris">QRIS (GoPay / ShopeePay / OVO)</option>
                            <option value="ewallet">E-Wallet Lainnya</option>
                        </select>
                        @error('payment_method')
                            <p class="text-rose-400 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">Upload Bukti Transfer / Pembayaran</label>
                        <div class="relative border-2 border-dashed border-slate-700 hover:border-blue-500 rounded-2xl p-5 text-center transition bg-slate-800/40">
                            <input type="file" name="bukti_bayar" id="bukti_bayar" accept="image/*" required class="absolute inset-0 w-full h-full opacity-0 cursor-pointer" onchange="previewImage(this)">
                            <div id="upload-placeholder">
                                <i data-lucide="image" class="w-8 h-8 mx-auto mb-2 text-slate-500"></i>
                                <span class="text-xs font-semibold text-slate-300 block">Pilih Foto atau Tarik ke Sini</span>
                                <span class="text-[10px] text-slate-500 mt-0.5 block">Format: JPG, JPEG, PNG, WEBP (Maksimal 2 MB)</span>
                            </div>
                            <div id="image-preview-container" class="hidden">
                                <img id="image-preview" src="" alt="Preview" class="max-h-40 rounded-lg mx-auto border border-slate-700 object-contain mb-2">
                                <span class="text-[11px] text-emerald-400 font-bold block" id="file-name"></span>
                            </div>
                        </div>
                        @error('bukti_bayar')
                            <p class="text-rose-400 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">Catatan Tambahan (Opsional)</label>
                        <textarea name="notes" rows="2" placeholder="Nama pemilik rekening pengirim atau informasi lainnya..." class="w-full px-3.5 py-2 rounded-xl bg-slate-800 border border-slate-700 text-white text-xs"></textarea>
                    </div>

                    <button type="submit" class="w-full py-3.5 rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-500 hover:to-indigo-500 text-white font-bold text-xs tracking-wide shadow-xl shadow-blue-600/30 transition transform active:scale-[0.98]">
                        Kirim Bukti Pembayaran
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    function previewImage(input) {
        if (input.files && input.files[0]) {
            const file = input.files[0];
            const reader = new FileReader();
            reader.onload = function(e) {
                document.getElementById('upload-placeholder').classList.add('hidden');
                const prev = document.getElementById('image-preview');
                prev.src = e.target.result;
                document.getElementById('file-name').textContent = file.name;
                document.getElementById('image-preview-container').classList.remove('hidden');
            }
            reader.readAsDataURL(file);
        }
    }
</script>
@endsection
