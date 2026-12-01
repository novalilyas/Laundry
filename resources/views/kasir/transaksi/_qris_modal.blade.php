@if((float) $transaction->remaining_amount > 0 && $transaction->payment_status !== \App\Models\Transaction::PAYMENT_LUNAS)
<div class="no-print">
    <style>
        .kg-qris-backdrop {
            position: fixed;
            inset: 0;
            z-index: 9999;
            background: rgba(2, 6, 23, 0.78);
            backdrop-filter: blur(8px);
            display: none;
            align-items: center;
            justify-content: center;
            padding: 16px;
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
        }
        .kg-qris-backdrop.is-open { display: flex; }
        .kg-qris-dialog {
            width: 100%;
            max-width: 420px;
            background: #0f172a;
            color: #f8fafc;
            border: 1px solid rgba(51, 65, 85, 0.9);
            border-radius: 24px;
            padding: 22px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.65);
            box-sizing: border-box;
            text-align: left;
        }
        .kg-qris-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            border-bottom: 1px solid #1e293b;
            padding-bottom: 12px;
            margin-bottom: 14px;
        }
        .kg-qris-title { font-size: 15px; font-weight: 800; color: #fff; margin: 0; }
        .kg-sandbox-pill {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 999px;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 0.05em;
            background: rgba(245, 158, 11, 0.18);
            color: #fcd34d;
            border: 1px solid rgba(245, 158, 11, 0.4);
        }
        .kg-qris-close {
            background: #1e293b;
            color: #94a3b8;
            border: 1px solid #334155;
            border-radius: 10px;
            width: 30px;
            height: 30px;
            cursor: pointer;
            font-size: 15px;
            font-weight: 700;
            line-height: 1;
        }
        .kg-qris-close:hover { color: #fff; background: #334155; }
        .kg-qris-meta {
            background: rgba(30, 41, 59, 0.65);
            border: 1px solid rgba(51, 65, 85, 0.8);
            border-radius: 16px;
            padding: 12px 14px;
            margin-bottom: 14px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .kg-qris-label { font-size: 11px; color: #94a3b8; margin-bottom: 2px; }
        .kg-qris-invoice { font-family: monospace; font-size: 13px; font-weight: 800; color: #60a5fa; }
        .kg-qris-amount { font-size: 20px; font-weight: 900; color: #34d399; text-align: right; }
        .kg-qris-box {
            background: #fff;
            color: #0f172a;
            border-radius: 18px;
            padding: 16px;
            text-align: center;
            margin-bottom: 12px;
            min-height: 220px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }
        .kg-qris-box img {
            width: 210px;
            height: 210px;
            object-fit: contain;
            display: block;
            margin: 0 auto;
        }
        .kg-qris-hint {
            font-size: 12px;
            color: #cbd5e1;
            text-align: center;
            line-height: 1.45;
            margin-bottom: 10px;
        }
        .kg-qris-status {
            font-size: 11px;
            text-align: center;
            padding: 7px 10px;
            border-radius: 10px;
            margin-bottom: 12px;
            background: rgba(30, 41, 59, 0.9);
            border: 1px solid #334155;
            color: #cbd5e1;
        }
        .kg-qris-status.is-paid {
            background: rgba(6, 78, 59, 0.65);
            border-color: rgba(16, 185, 129, 0.5);
            color: #6ee7b7;
            font-weight: 700;
        }
        .kg-qris-status.is-error {
            background: rgba(127, 29, 29, 0.55);
            border-color: rgba(244, 63, 94, 0.5);
            color: #fda4af;
        }
        .kg-qris-btn {
            width: 100%;
            padding: 10px 14px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            border: none;
            transition: opacity 0.15s ease;
        }
        .kg-qris-btn:hover { opacity: 0.92; }
        .kg-qris-btn:disabled { opacity: 0.5; cursor: not-allowed; }
        .kg-btn-primary { background: linear-gradient(90deg, #2563eb, #4f46e5); color: #fff; margin-bottom: 8px; }
        .kg-btn-cash { background: #059669; color: #fff; margin-bottom: 8px; }
        .kg-btn-secondary { background: #1e293b; color: #cbd5e1; border: 1px solid #334155; }
        .kg-divider-text {
            text-align: center;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #64748b;
            margin: 8px 0;
        }
        @media print {
            .no-print, .kg-qris-backdrop { display: none !important; }
        }
    </style>

    <div id="kasir-qris-modal" class="kg-qris-backdrop {{ !empty($autoOpen) ? 'is-open' : '' }}" role="dialog" aria-modal="true" aria-labelledby="kg-qris-modal-title">
        <div class="kg-qris-dialog">
            <div class="kg-qris-header">
                <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                    <h3 id="kg-qris-modal-title" class="kg-qris-title">Pembayaran QRIS</h3>
                    @if(!config('payment.midtrans.is_production'))
                        <span class="kg-sandbox-pill">MODE SANDBOX</span>
                    @endif
                </div>
                <button type="button" class="kg-qris-close" onclick="window.closeKasirQrisModal()" title="Tutup">×</button>
            </div>

            <div class="kg-qris-meta">
                <div>
                    <div class="kg-qris-label">Nomor Invoice</div>
                    <div class="kg-qris-invoice">{{ $transaction->invoice_number }}</div>
                </div>
                <div>
                    <div class="kg-qris-label" style="text-align: right;">Tagihan Dibayar</div>
                    <div class="kg-qris-amount" id="kg-qris-amount-display">Rp {{ number_format($transaction->remaining_amount, 0, ',', '.') }}</div>
                </div>
            </div>

            <div class="kg-qris-box" id="kg-qris-box">
                <div id="kg-qris-loading" style="font-size: 12px; color: #475569; font-weight: 600;">
                    Memuat kode QRIS dari Midtrans...
                </div>
                <img id="kg-qris-image" src="" alt="QRIS {{ $transaction->invoice_number }}" style="display: none;">
                <div id="kg-qris-expiry" style="display: none; font-size: 10px; color: #64748b; margin-top: 8px; font-weight: 600;"></div>
                @if(!config('payment.midtrans.is_production'))
                    <button type="button" id="kg-copy-qr-url-btn" onclick="window.copyKasirQrUrl()" style="display: none; margin-top: 6px; padding: 4px 10px; font-size: 10px; font-weight: 700; border-radius: 8px; border: 1px solid #cbd5e1; background: #f1f5f9; color: #334155; cursor: pointer;">
                        Salin URL QR (Simulator Sandbox)
                    </button>
                @endif
            </div>

            <div class="kg-qris-hint">
                Scan dari m-banking, e-wallet, atau aplikasi apa pun yang mendukung QRIS
            </div>

            <div id="kg-qris-status-bar" class="kg-qris-status">
                Menunggu pembayaran pelanggan...
            </div>

            <div id="kg-qris-actions">
                <button type="button" id="kg-check-status-btn" class="kg-qris-btn kg-btn-primary" onclick="window.checkKasirQrisStatus(true)">
                    Cek Status Pembayaran
                </button>

                <button type="button" id="kg-regenerate-qr-btn" class="kg-qris-btn kg-btn-primary" style="display: none;" onclick="window.loadKasirQris(true)">
                    Buat Ulang Kode QRIS
                </button>

                <div class="kg-divider-text">atau pembayaran kasir manual</div>

                <form action="{{ route('kasir.transaksi.lunas_tunai', $transaction->id) }}" method="POST" onsubmit="return confirm('Terima pembayaran TUNAI sebesar Rp {{ number_format($transaction->remaining_amount, 0, ',', '.') }} dan tandai transaksi LUNAS?')">
                    @csrf
                    <button type="submit" id="kg-cash-settle-btn" class="kg-qris-btn kg-btn-cash">
                        Bayar Tunai — Tandai Lunas
                    </button>
                </form>

                <button type="button" class="kg-qris-btn kg-btn-secondary" onclick="window.closeKasirQrisModal()">
                    Tutup / Bayar Nanti
                </button>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const modal = document.getElementById('kasir-qris-modal');
            const loadingEl = document.getElementById('kg-qris-loading');
            const imgEl = document.getElementById('kg-qris-image');
            const expiryEl = document.getElementById('kg-qris-expiry');
            const copyUrlBtn = document.getElementById('kg-copy-qr-url-btn');
            const statusBar = document.getElementById('kg-qris-status-bar');
            const checkBtn = document.getElementById('kg-check-status-btn');
            const regenBtn = document.getElementById('kg-regenerate-qr-btn');
            const amountDisplay = document.getElementById('kg-qris-amount-display');

            const initiateUrl = @json(route('midtrans.initiate', $transaction->id, false));
            const csrfToken = @json(csrf_token());
            let currentAttempt = null;
            let pollTimer = null;
            let countdownTimer = null;
            let isSettled = false;

            function formatRp(num) {
                return 'Rp ' + Math.round(Number(num) || 0).toLocaleString('id-ID');
            }

            function setStatus(text, variant) {
                if (!statusBar) return;
                statusBar.textContent = text;
                statusBar.className = 'kg-qris-status' + (variant ? ' ' + variant : '');
            }

            function startExpiryCountdown(expiresAtIso) {
                if (countdownTimer) clearInterval(countdownTimer);
                if (!expiresAtIso || !expiryEl) return;

                const update = () => {
                    if (isSettled) return;
                    const diffSec = Math.floor((new Date(expiresAtIso).getTime() - Date.now()) / 1000);
                    if (diffSec <= 0) {
                        expiryEl.style.display = 'block';
                        expiryEl.textContent = 'Kode QR telah kedaluwarsa.';
                        imgEl.style.opacity = '0.25';
                        regenBtn.style.display = 'block';
                        checkBtn.style.display = 'none';
                        setStatus('Waktu pembayaran QRIS habis. Silakan buat ulang QR.', 'is-error');
                        clearInterval(countdownTimer);
                        return;
                    }
                    const mins = Math.floor(diffSec / 60);
                    const secs = diffSec % 60;
                    expiryEl.style.display = 'block';
                    expiryEl.textContent = 'Berlaku ' + mins + 'm ' + String(secs).padStart(2, '0') + 'd';
                };

                update();
                countdownTimer = setInterval(update, 1000);
            }

            function handleSettled(txData) {
                if (isSettled) return;
                isSettled = true;
                if (pollTimer) clearInterval(pollTimer);
                if (countdownTimer) clearInterval(countdownTimer);

                setStatus('Pembayaran QRIS berhasil diterima! Status: LUNAS.', 'is-paid');

                // Update printable receipt fields on nota page if present
                const notaPaid = document.getElementById('nota-paid-amount');
                const notaMethod = document.getElementById('nota-paid-method');
                const notaRem = document.getElementById('nota-remaining-amount');
                const notaStatus = document.getElementById('nota-payment-status');
                const openBtn = document.getElementById('nota-open-qris-btn');

                if (notaPaid && txData) notaPaid.textContent = formatRp(txData.paid_amount);
                if (notaMethod && txData?.payment_method) notaMethod.textContent = String(txData.payment_method).toUpperCase();
                if (notaRem) notaRem.textContent = 'Rp 0';
                if (notaStatus) notaStatus.textContent = 'LUNAS';
                if (openBtn) openBtn.style.display = 'none';

                const actionsEl = document.getElementById('kg-qris-actions');
                if (actionsEl) {
                    actionsEl.innerHTML = '<button type="button" class="kg-qris-btn kg-btn-cash" onclick="window.closeKasirQrisModal(); if (!document.getElementById(\'nota-paid-amount\')) window.location.reload();">Selesai & Lanjutkan</button>';
                }
            }

            window.loadKasirQris = async function () {
                if (isSettled) return;
                loadingEl.style.display = 'block';
                loadingEl.textContent = 'Memuat kode QRIS dari Midtrans...';
                imgEl.style.display = 'none';
                imgEl.style.opacity = '1';
                regenBtn.style.display = 'none';
                checkBtn.style.display = 'block';
                setStatus('Menghubungi gateway pembayaran...', '');

                try {
                    const res = await fetch(initiateUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: JSON.stringify({ payment_method: 'qris' }),
                    });

                    const json = await res.json();
                    if (!res.ok || json.status !== 'success') {
                        throw new Error(json.message || 'Gagal memuat QRIS.');
                    }

                    currentAttempt = json.data.attempt;
                    const tx = json.data.transaction;
                    if (tx?.payment_status === 'lunas') {
                        handleSettled(tx);
                        return;
                    }

                    if (amountDisplay && currentAttempt.amount) {
                        amountDisplay.textContent = formatRp(currentAttempt.amount);
                    }

                    if (currentAttempt.qr_code_url) {
                        imgEl.src = currentAttempt.qr_code_url;
                        imgEl.style.display = 'block';
                        loadingEl.style.display = 'none';
                        if (copyUrlBtn) copyUrlBtn.style.display = 'inline-block';
                    } else {
                        loadingEl.textContent = 'QR belum tersedia dari gateway.';
                    }

                    if (currentAttempt.is_expired) {
                        imgEl.style.opacity = '0.25';
                        regenBtn.style.display = 'block';
                        checkBtn.style.display = 'none';
                        setStatus('Kode QR kedaluwarsa. Klik Buat Ulang Kode QRIS.', 'is-error');
                    } else {
                        setStatus('Menunggu pelanggan melakukan scan QRIS...', '');
                        startExpiryCountdown(currentAttempt.expires_at);
                    }
                } catch (err) {
                    loadingEl.style.display = 'block';
                    loadingEl.textContent = err.message || 'Gagal membuat QRIS Midtrans.';
                    regenBtn.style.display = 'block';
                    setStatus(err.message || 'Gagal memuat QRIS. Gunakan tombol coba lagi atau Bayar Tunai.', 'is-error');
                }
            };

            window.checkKasirQrisStatus = async function (manual = false) {
                if (isSettled || !currentAttempt?.id) return;
                if (manual) setStatus('Memeriksa status pembayaran...', '');

                try {
                    const res = await fetch('/pembayaran/midtrans/attempt/' + encodeURIComponent(currentAttempt.id) + '/status', {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                    });
                    if (!res.ok) return;
                    const json = await res.json();
                    if (json.status !== 'success') return;

                    currentAttempt = json.data.attempt;
                    const tx = json.data.transaction;

                    if (tx?.payment_status === 'lunas' || currentAttempt.status === 'settlement' || currentAttempt.status === 'capture') {
                        handleSettled(tx);
                    } else if (currentAttempt.is_expired || ['expire', 'cancel', 'deny', 'failure'].includes(currentAttempt.status)) {
                        imgEl.style.opacity = '0.25';
                        regenBtn.style.display = 'block';
                        checkBtn.style.display = 'none';
                        setStatus('Pembayaran ' + currentAttempt.status + '. Silakan buat ulang kode QRIS.', 'is-error');
                    } else if (manual) {
                        setStatus('Belum ada pembayaran masuk. Menunggu pelanggan scan...', '');
                    }
                } catch (e) {
                    // Abaikan gangguan jaringan sementara saat polling
                }
            };

            window.copyKasirQrUrl = function () {
                if (!currentAttempt?.qr_code_url || !navigator.clipboard) return;
                navigator.clipboard.writeText(currentAttempt.qr_code_url).then(() => {
                    if (copyUrlBtn) {
                        const prev = copyUrlBtn.textContent;
                        copyUrlBtn.textContent = 'URL QR Disalin!';
                        setTimeout(() => { copyUrlBtn.textContent = prev; }, 2000);
                    }
                });
            };

            window.openKasirQrisModal = function () {
                if (!modal) return;
                modal.classList.add('is-open');
                if (!currentAttempt && !isSettled) {
                    window.loadKasirQris();
                }
                if (!pollTimer && !isSettled) {
                    pollTimer = setInterval(() => window.checkKasirQrisStatus(false), 6000);
                }
            };

            window.closeKasirQrisModal = function () {
                if (!modal) return;
                modal.classList.remove('is-open');
                if (pollTimer) {
                    clearInterval(pollTimer);
                    pollTimer = null;
                }
            };

            // Dengarkan event real-time jika Echo tersedia (mis. di halaman show transaksi)
            function bindEchoIfPresent() {
                if (!window.KleanRealtime) return;
                window.KleanRealtime.subscribePrivate('operasional', {
                    PembayaranDiperbarui: (e) => {
                        const tx = e?.transaction;
                        if (tx && Number(tx.id) === {{ (int) $transaction->id }} && tx.payment_status === 'lunas') {
                            handleSettled(tx);
                        }
                    },
                });
            }

            document.addEventListener('DOMContentLoaded', bindEchoIfPresent);
            window.addEventListener('klean:realtime-ready', bindEchoIfPresent);

            @if(!empty($autoOpen))
                document.addEventListener('DOMContentLoaded', () => {
                    window.openKasirQrisModal();
                });
            @endif
        })();
    </script>
</div>
@endif
