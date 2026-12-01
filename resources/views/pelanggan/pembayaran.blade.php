@extends('layouts.app')

@section('title', 'Pembayaran Tagihan — ' . $transaction->invoice_number)

@push('styles')
<style>
    #gateway-qris-img { width: 14rem; height: 14rem; }
    @media (min-width: 40rem) {
        #gateway-qris-img { width: 16rem; height: 16rem; }
    }
</style>
@endpush

@section('content')
@php
    $amountToPay = (float) ($transaction->remaining_amount > 0 ? $transaction->remaining_amount : $transaction->grand_total);
    $initialMethod = in_array($transaction->payment_method, ['qris', 'transfer', 'ewallet'], true)
        ? $transaction->payment_method
        : 'qris';
    $isSandbox = $isSandbox ?? (!config('payment.midtrans.is_production'));
    $supportedBanks = $supportedBanks ?? [
        'bca' => 'BCA Virtual Account',
        'bni' => 'BNI Virtual Account',
        'bri' => 'BRI Virtual Account',
        'permata' => 'Permata Virtual Account',
        'cimb' => 'CIMB Niaga Virtual Account',
    ];
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 space-y-6">
    <!-- Top Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-center space-x-3">
            <a href="{{ route('pelanggan.dashboard') }}" class="p-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 border border-slate-700 transition">
                <i data-lucide="arrow-left" class="w-4 h-4"></i>
            </a>
            <div>
                <div class="flex items-center gap-2 flex-wrap">
                    <h2 class="text-base font-bold text-white tracking-tight">Selesaikan Pembayaran Laundry</h2>
                    @if($isSandbox)
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-amber-500/20 text-amber-300 border border-amber-500/40">
                            MODE SANDBOX
                        </span>
                    @endif
                </div>
                <p class="text-xs text-slate-400 mt-0.5">Tagihan No. Resi: <strong class="text-blue-400 font-mono">{{ $transaction->invoice_number }}</strong></p>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
        <!-- Billing Details (Left Column) -->
        <div class="min-w-0 space-y-4">
            <div class="bg-slate-900/80 backdrop-blur-xl border border-slate-800/80 rounded-2xl p-5 shadow-lg">
                <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-3">Ringkasan Tagihan</h3>

                <div class="space-y-2 text-xs border-b border-slate-800 pb-3">
                    <div class="flex justify-between text-slate-300">
                        <span>Subtotal:</span>
                        <span class="font-semibold text-white">Rp {{ number_format($transaction->subtotal, 0, ',', '.') }}</span>
                    </div>
                    @if($transaction->speed_charge > 0)
                        <div class="flex justify-between text-slate-300">
                            <span>Kecepatan ({{ $transaction->multiplier_name }}):</span>
                            <span class="font-semibold text-amber-400">Rp {{ number_format($transaction->speed_charge, 0, ',', '.') }}</span>
                        </div>
                    @endif
                    @if($transaction->addon_total > 0)
                        <div class="flex justify-between text-slate-300">
                            <span>Add-on:</span>
                            <span class="font-semibold text-indigo-300">Rp {{ number_format($transaction->addon_total, 0, ',', '.') }}</span>
                        </div>
                    @endif
                    @if($transaction->paid_amount > 0)
                        <div class="flex justify-between text-emerald-400">
                            <span>Sudah Dibayar:</span>
                            <span class="font-semibold">Rp {{ number_format($transaction->paid_amount, 0, ',', '.') }}</span>
                        </div>
                    @endif
                </div>

                <!-- Nominal Otomatis (Read-Only) -->
                <div class="py-4 border-b border-slate-800">
                    <div class="text-[10px] text-slate-400 font-semibold uppercase mb-1">Nominal Harus Dibayar (Otomatis):</div>
                    <div class="flex items-center justify-between gap-2">
                        <div id="readonly-amount-text" class="text-2xl font-black text-emerald-400 tracking-tight">
                            Rp {{ number_format($amountToPay, 0, ',', '.') }}
                        </div>
                        <button type="button" onclick="copyText('{{ (int) round($amountToPay) }}', this, 'Salin Nominal')" class="px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 border border-slate-700 text-[11px] font-bold text-blue-300 transition shrink-0">
                            Salin Nominal
                        </button>
                    </div>
                    <p class="text-[10px] text-slate-500 mt-1">Nominal dikunci sesuai tagihan sistem dan tidak perlu diketik ulang.</p>
                </div>

                <!-- Items Summary -->
                <div class="pt-3 space-y-1.5 text-xs">
                    <div class="font-bold text-slate-400 text-[10px] uppercase tracking-wider">Rincian Layanan:</div>
                    @foreach($transaction->items as $item)
                        <div class="flex justify-between text-slate-300 text-[11px]">
                            <span class="truncate mr-2">• {{ $item->item_name }}</span>
                            <span class="font-semibold text-white shrink-0">{{ $item->quantity }} {{ $item->unit }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Automatic Gateway Payment + Preserved Manual Fallback (Right Column) -->
        <div class="min-w-0 space-y-5">
            <!-- Primary Card: Midtrans Instant Payment -->
            <div class="bg-slate-900/90 backdrop-blur-2xl border border-slate-700/80 rounded-3xl p-5 sm:p-6 shadow-2xl space-y-4">
                <div class="w-full">
                    <h3 class="text-sm sm:text-base font-bold text-white flex items-center leading-tight">
                        <i data-lucide="zap" class="w-4 h-4 mr-2 text-emerald-400 shrink-0"></i>
                        <span>Pembayaran Otomatis (QRIS & Virtual Account)</span>
                    </h3>
                    <p class="text-xs text-slate-400 mt-1">Pilih metode di bawah; kode pembayaran tampil otomatis dan terverifikasi tanpa menunggu manual.</p>
                </div>

                <!-- Method Selector -->
                <div class="w-full space-y-3">
                    <div class="w-full">
                        <label for="gateway_payment_method" class="block text-xs font-semibold text-slate-300 mb-1">Pilih Metode Pembayaran</label>
                        <select id="gateway_payment_method" onchange="onGatewayMethodChange()" class="block w-full px-3.5 py-2.5 rounded-xl bg-slate-800 border border-slate-700 text-white text-xs focus:ring-2 focus:ring-blue-500">
                            <option value="qris" {{ $initialMethod === 'qris' ? 'selected' : '' }}>QRIS (GoPay / ShopeePay / OVO / DANA / m-Banking)</option>
                            <option value="transfer" {{ $initialMethod === 'transfer' ? 'selected' : '' }}>Transfer Bank Virtual Account (BCA / BNI / BRI / Permata / CIMB)</option>
                            <option value="ewallet" {{ $initialMethod === 'ewallet' ? 'selected' : '' }}>E-Wallet Lainnya (QRIS Universal)</option>
                        </select>
                    </div>

                    <!-- Bank Selector for Virtual Account -->
                    <div id="va-bank-selector-wrap" class="w-full {{ $initialMethod === 'transfer' ? '' : 'hidden' }}">
                        <label for="gateway_bank" class="block text-xs font-semibold text-slate-300 mb-1">Pilih Bank Tujuan Virtual Account</label>
                        <select id="gateway_bank" onchange="initiateGatewayPayment()" class="block w-full px-3.5 py-2.5 rounded-xl bg-slate-800 border border-slate-700 text-white text-xs focus:ring-2 focus:ring-blue-500">
                            @foreach($supportedBanks as $bankCode => $bankLabel)
                                <option value="{{ $bankCode }}">{{ $bankLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- Dynamic Instruction Display Panel -->
                <div id="gateway-display-card" class="rounded-2xl bg-slate-950/70 border border-slate-800 p-5 text-center space-y-3">
                    <!-- Loading State -->
                    <div id="gateway-loading" class="py-8 text-xs text-slate-400 font-medium">
                        Menyiapkan instruksi pembayaran otomatis...
                    </div>

                    <!-- QRIS / E-Wallet View -->
                    <div id="gateway-qris-panel" class="hidden">
                        <div class="flex flex-col items-center space-y-3 w-full">
                            <div class="bg-white p-4 rounded-2xl shadow-lg mx-auto">
                                <img id="gateway-qris-img" src="" alt="QRIS {{ $transaction->invoice_number }}" class="w-56 h-56 sm:w-64 sm:h-64 object-contain mx-auto">
                            </div>
                            <p class="text-xs text-slate-300 max-w-md mx-auto">
                                Scan dari m-banking, e-wallet, atau aplikasi apa pun yang mendukung QRIS
                            </p>
                            @if($isSandbox)
                                <div class="w-full">
                                    <button type="button" id="pelanggan-copy-qr-url" onclick="copyQrSimulatorUrl(this)" class="w-full py-2.5 px-4 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 text-xs font-semibold text-amber-300 transition">
                                        Salin URL QR (Simulator Sandbox)
                                    </button>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- Virtual Account View -->
                    <div id="gateway-va-panel" class="hidden space-y-3 text-left">
                        <div class="p-4 rounded-2xl bg-slate-900 border border-slate-800 space-y-3">
                            <div class="flex items-center justify-between">
                                <span class="text-[11px] font-bold uppercase tracking-wider text-blue-400" id="va-bank-badge">BCA VIRTUAL ACCOUNT</span>
                                <span class="text-[10px] text-slate-400">Verifikasi Otomatis</span>
                            </div>
                            <div>
                                <div class="text-[10px] text-slate-400 mb-1">Nomor Virtual Account:</div>
                                <div class="flex items-center justify-between gap-2 bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2.5">
                                    <span id="va-number-text" class="font-mono font-black text-base sm:text-lg text-white tracking-wider">-</span>
                                    <button type="button" id="copy-va-btn" onclick="copyCurrentVa(this)" class="px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold transition shrink-0">
                                        Salin
                                    </button>
                                </div>
                            </div>
                            <div>
                                <div class="text-[10px] text-slate-400 mb-1">Nominal Pembayaran (Otomatis):</div>
                                <div class="flex items-center justify-between gap-2 bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2.5">
                                    <span id="va-amount-text" class="font-bold text-sm text-emerald-400">Rp {{ number_format($amountToPay, 0, ',', '.') }}</span>
                                    <button type="button" onclick="copyCurrentAmount(this)" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 border border-slate-700 text-blue-300 text-xs font-bold transition shrink-0">
                                        Salin
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Expiry & Live Status -->
                    <div id="gateway-expiry-text" class="hidden text-[11px] text-slate-400 font-medium"></div>
                    <div id="gateway-status-banner" class="p-2.5 rounded-xl bg-slate-900 border border-slate-800 text-xs text-slate-300">
                        Menunggu pembayaran...
                    </div>
                </div>

                <!-- Gateway Actions -->
                <div class="flex flex-col gap-2.5 w-full">
                    <button type="button" id="btn-check-paid" onclick="checkGatewayStatus(true)" class="w-full py-3 px-4 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 text-white font-bold text-xs tracking-wide shadow-lg shadow-emerald-600/30 transition">
                        Saya Sudah Bayar (Cek Status)
                    </button>
                    <button type="button" id="btn-regenerate-payment" onclick="initiateGatewayPayment()" class="hidden w-full py-3 px-4 rounded-xl bg-blue-600 hover:bg-blue-500 text-white font-bold text-xs tracking-wide shadow-lg shadow-blue-600/30 transition">
                        Buat Ulang Kode Pembayaran
                    </button>
                </div>
            </div>

            <!-- Secondary Preserved Card: Manual Proof Upload -->
            <details class="group bg-slate-900/80 backdrop-blur-xl border border-slate-800/90 rounded-3xl p-5 shadow-xl" {{ $errors->any() ? 'open' : '' }}>
                <summary class="cursor-pointer list-none flex items-center justify-between text-xs font-bold text-slate-300 hover:text-white">
                    <span class="flex items-center">
                        <i data-lucide="upload" class="w-4 h-4 mr-2 text-blue-400"></i>
                        Alternatif: Konfirmasi & Upload Bukti Pembayaran Manual
                    </span>
                    <span class="text-[11px] text-slate-400 group-open:rotate-180 transition-transform">▼</span>
                </summary>

                <div class="pt-4 mt-4 border-t border-slate-800">
                    <p class="text-xs text-slate-400 mb-4">Gunakan formulir ini hanya jika Anda membutuhkan verifikasi bukti transfer secara manual oleh kasir.</p>

                    <form action="{{ route('pelanggan.pembayaran.proses', $transaction->invoice_number) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                        @csrf

                        <div>
                            <label class="block text-xs font-semibold text-slate-300 mb-1">Metode Pembayaran Yang Digunakan</label>
                            <select name="payment_method" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-800 border border-slate-700 text-white text-xs focus:ring-2 focus:ring-blue-500">
                                <option value="transfer">Transfer Bank Virtual Account (BCA / BNI / BRI / Permata / CIMB)</option>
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
                                <input
                                    type="file"
                                    name="bukti_bayar"
                                    id="bukti_bayar"
                                    accept="image/*"
                                    required
                                    title="Pilih foto bukti pembayaran"
                                    oninvalid="this.setCustomValidity('Silakan pilih file bukti pembayaran terlebih dahulu.')"
                                    oninput="this.setCustomValidity('')"
                                    onchange="this.setCustomValidity(''); previewImage(this)"
                                    class="absolute inset-0 w-full h-full opacity-0 cursor-pointer"
                                >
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
                            <textarea name="notes" rows="2" placeholder="Nama pemilik rekening pengirim atau informasi lainnya..." class="w-full px-3.5 py-2 rounded-xl bg-slate-800 border border-slate-700 text-white text-xs">{{ old('notes') }}</textarea>
                        </div>

                        <button type="submit" class="w-full py-3 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 text-white font-bold text-xs tracking-wide transition">
                            Kirim Bukti Pembayaran Manual
                        </button>
                    </form>
                </div>
            </details>
        </div>
    </div>
</div>

<script>
    const initiateEndpoint = @json(route('midtrans.initiate', $transaction->id, false));
    const dashboardUrl = @json(route('pelanggan.dashboard', [], false));
    const targetTxId = {{ (int) $transaction->id }};
    let activeAttempt = null;
    let statusInterval = null;
    let expiryInterval = null;
    let paymentCompleted = false;

    function formatRp(val) {
        return 'Rp ' + Math.round(Number(val) || 0).toLocaleString('id-ID');
    }

    function copyText(text, btn, defaultLabel) {
        if (!text || !navigator.clipboard) return;
        navigator.clipboard.writeText(String(text)).then(() => {
            if (!btn) return;
            const original = defaultLabel || btn.textContent;
            btn.textContent = 'Tersalin!';
            setTimeout(() => { btn.textContent = original; }, 1800);
        });
    }

    function copyCurrentVa(btn) {
        if (activeAttempt?.va_number) {
            copyText(activeAttempt.va_number, btn, 'Salin');
        }
    }

    function copyCurrentAmount(btn) {
        const raw = activeAttempt?.amount ?? {{ (int) round($amountToPay) }};
        copyText(Math.round(Number(raw)), btn, 'Salin');
    }

    function copyQrSimulatorUrl(btn) {
        if (activeAttempt?.qr_code_url) {
            copyText(activeAttempt.qr_code_url, btn, 'Salin URL QR (Simulator Sandbox)');
        }
    }

    function setGatewayBanner(message, tone = 'neutral') {
        const el = document.getElementById('gateway-status-banner');
        if (!el) return;
        el.textContent = message;
        if (tone === 'success') {
            el.className = 'p-3 rounded-xl bg-emerald-950/70 border border-emerald-500/40 text-xs font-bold text-emerald-300';
        } else if (tone === 'error') {
            el.className = 'p-3 rounded-xl bg-rose-950/70 border border-rose-500/40 text-xs font-semibold text-rose-300';
        } else {
            el.className = 'p-2.5 rounded-xl bg-slate-900 border border-slate-800 text-xs text-slate-300';
        }
    }

    function markPaymentSuccess() {
        if (paymentCompleted) return;
        paymentCompleted = true;
        if (statusInterval) clearInterval(statusInterval);
        if (expiryInterval) clearInterval(expiryInterval);

        setGatewayBanner('Pembayaran berhasil dikonfirmasi LUNAS! Mengalihkan ke dashboard...', 'success');
        document.getElementById('btn-check-paid')?.classList.add('hidden');
        document.getElementById('btn-regenerate-payment')?.classList.add('hidden');

        setTimeout(() => {
            window.location.href = dashboardUrl;
        }, 1800);
    }

    function startAttemptCountdown(expiresAtIso) {
        if (expiryInterval) clearInterval(expiryInterval);
        const expiryEl = document.getElementById('gateway-expiry-text');
        if (!expiresAtIso || !expiryEl) return;

        const tick = () => {
            if (paymentCompleted) return;
            const diff = Math.floor((new Date(expiresAtIso).getTime() - Date.now()) / 1000);
            if (diff <= 0) {
                expiryEl.classList.remove('hidden');
                expiryEl.textContent = 'Masa berlaku kode pembayaran telah habis.';
                document.getElementById('btn-regenerate-payment')?.classList.remove('hidden');
                setGatewayBanner('Kode pembayaran telah kedaluwarsa. Klik "Buat Ulang Kode Pembayaran".', 'error');
                clearInterval(expiryInterval);
                return;
            }
            const hours = Math.floor(diff / 3600);
            const mins = Math.floor((diff % 3600) / 60);
            const secs = diff % 60;
            expiryEl.classList.remove('hidden');
            expiryEl.textContent = hours > 0
                ? `Batas waktu pembayaran: ${hours}j ${mins}m ${String(secs).padStart(2, '0')}d`
                : `Batas waktu pembayaran: ${mins}m ${String(secs).padStart(2, '0')}d`;
        };

        tick();
        expiryInterval = setInterval(tick, 1000);
    }

    function onGatewayMethodChange() {
        const method = document.getElementById('gateway_payment_method')?.value || 'qris';
        const bankWrap = document.getElementById('va-bank-selector-wrap');
        if (bankWrap) {
            bankWrap.classList.toggle('hidden', method !== 'transfer');
        }
        initiateGatewayPayment();
    }

    async function initiateGatewayPayment() {
        if (paymentCompleted) return;
        const method = document.getElementById('gateway_payment_method')?.value || 'qris';
        const bank = document.getElementById('gateway_bank')?.value || 'bca';
        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        const loadingEl = document.getElementById('gateway-loading');
        const qrisPanel = document.getElementById('gateway-qris-panel');
        const vaPanel = document.getElementById('gateway-va-panel');
        const regenBtn = document.getElementById('btn-regenerate-payment');
        const checkBtn = document.getElementById('btn-check-paid');

        loadingEl?.classList.remove('hidden');
        qrisPanel?.classList.add('hidden');
        vaPanel?.classList.add('hidden');
        regenBtn?.classList.add('hidden');
        checkBtn?.classList.remove('hidden');
        setGatewayBanner('Menghubungi gateway pembayaran Midtrans...', 'neutral');

        try {
            const payload = { payment_method: method };
            if (method === 'transfer') {
                payload.bank = bank;
            }

            const res = await fetch(initiateEndpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify(payload),
            });

            const json = await res.json();
            if (!res.ok || json.status !== 'success') {
                throw new Error(json.message || 'Gagal menyiapkan pembayaran otomatis.');
            }

            activeAttempt = json.data.attempt;
            const tx = json.data.transaction;

            if (tx?.payment_status === 'lunas') {
                markPaymentSuccess();
                return;
            }

            loadingEl?.classList.add('hidden');

            if (method === 'transfer') {
                document.getElementById('va-bank-badge').textContent = String(activeAttempt.bank || bank).toUpperCase() + ' VIRTUAL ACCOUNT';
                document.getElementById('va-number-text').textContent = activeAttempt.va_number || '-';
                document.getElementById('va-amount-text').textContent = formatRp(activeAttempt.amount);
                vaPanel?.classList.remove('hidden');
            } else {
                const qrImg = document.getElementById('gateway-qris-img');
                if (qrImg && activeAttempt.qr_code_url) {
                    qrImg.src = activeAttempt.qr_code_url;
                }
                qrisPanel?.classList.remove('hidden');
            }

            if (activeAttempt.is_expired) {
                regenBtn?.classList.remove('hidden');
                setGatewayBanner('Kode pembayaran kedaluwarsa. Klik "Buat Ulang Kode Pembayaran".', 'error');
            } else {
                setGatewayBanner('Menunggu pembayaran... Status akan berubah otomatis setelah Anda membayar.', 'neutral');
                startAttemptCountdown(activeAttempt.expires_at);
            }
        } catch (err) {
            loadingEl?.classList.remove('hidden');
            if (loadingEl) loadingEl.textContent = err.message || 'Tidak dapat memuat kode pembayaran saat ini.';
            regenBtn?.classList.remove('hidden');
            setGatewayBanner(err.message || 'Gagal memuat pembayaran otomatis. Anda dapat mencoba lagi atau mengunggah bukti manual di bawah.', 'error');
        }
    }

    async function checkGatewayStatus(manual = false) {
        if (paymentCompleted || !activeAttempt?.id) return;
        if (manual) {
            setGatewayBanner('Memeriksa status pembayaran ke server...', 'neutral');
        }

        try {
            const res = await fetch('/pembayaran/midtrans/attempt/' + encodeURIComponent(activeAttempt.id) + '/status', {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            if (!res.ok) return;
            const json = await res.json();
            if (json.status !== 'success') return;

            activeAttempt = json.data.attempt;
            const tx = json.data.transaction;

            if (tx?.payment_status === 'lunas' || ['settlement', 'capture'].includes(activeAttempt.status)) {
                markPaymentSuccess();
            } else if (activeAttempt.is_expired || ['expire', 'cancel', 'deny', 'failure'].includes(activeAttempt.status)) {
                document.getElementById('btn-regenerate-payment')?.classList.remove('hidden');
                setGatewayBanner('Status pembayaran: ' + activeAttempt.status + '. Silakan buat ulang kode pembayaran.', 'error');
            } else if (manual) {
                setGatewayBanner('Pembayaran masih berstatus pending. Pastikan transaksi telah diselesaikan di aplikasi bank/e-wallet Anda.', 'neutral');
            }
        } catch (e) {
            if (manual) {
                setGatewayBanner('Belum dapat memeriksa status saat ini. Silakan coba beberapa saat lagi.', 'error');
            }
        }
    }

    function previewImage(input) {
        if (input.files && input.files[0]) {
            const file = input.files[0];
            const reader = new FileReader();
            reader.onload = function (e) {
                document.getElementById('upload-placeholder').classList.add('hidden');
                const prev = document.getElementById('image-preview');
                prev.src = e.target.result;
                document.getElementById('file-name').textContent = file.name;
                document.getElementById('image-preview-container').classList.remove('hidden');
            };
            reader.readAsDataURL(file);
        }
    }

    let realtimeBound = false;
    function setupPelangganPaymentRealtime() {
        if (realtimeBound || !window.KleanRealtime) return;
        realtimeBound = true;
        const userId = document.querySelector('meta[name="auth-user-id"]')?.getAttribute('content');
        if (!userId) return;

        window.KleanRealtime.subscribePrivate('pelanggan.' + userId, {
            PembayaranDiperbarui: (e) => {
                const tx = e?.transaction;
                if (tx && Number(tx.id) === targetTxId && tx.payment_status === 'lunas') {
                    markPaymentSuccess();
                }
            },
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        initiateGatewayPayment();
        setupPelangganPaymentRealtime();
        statusInterval = setInterval(() => checkGatewayStatus(false), 8000);
    });
    window.addEventListener('klean:realtime-ready', setupPelangganPaymentRealtime);
</script>
@endsection
