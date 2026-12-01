<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Nota Transaksi {{ $transaction->invoice_number }} — Klean Glass Laundry</title>
    <style>
        body {
            font-family: 'Courier New', Courier, monospace;
            font-size: 12px;
            color: #000;
            background: #fff;
            margin: 0;
            padding: 15px;
            max-width: 320px;
            margin: auto;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .font-bold { font-weight: bold; }
        .divider { border-top: 1px dashed #000; margin: 8px 0; }
        table { width: 100%; border-collapse: collapse; font-size: 11px; }
        th, td { padding: 3px 0; }
        .qr-placeholder {
            margin: 10px auto;
            display: inline-block;
            padding: 6px;
            border: 2px solid #000;
            font-size: 10px;
            text-align: center;
        }
        @media print {
            .no-print { display: none; }
            body { padding: 0; max-width: 100%; }
        }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom: 12px; text-align: center; display: flex; flex-wrap: wrap; gap: 6px; justify-content: center;">
        <button onclick="window.print()" style="padding: 6px 12px; background: #000; color: #fff; border: none; border-radius: 4px; cursor: pointer; font-size: 11px; font-weight: bold;">
            Cetak Nota (Print)
        </button>
        @if((float) $transaction->remaining_amount > 0 && $transaction->payment_status !== \App\Models\Transaction::PAYMENT_LUNAS)
            <button type="button" id="nota-open-qris-btn" onclick="window.openKasirQrisModal()" style="padding: 6px 12px; background: #2563eb; color: #fff; border: none; border-radius: 4px; cursor: pointer; font-size: 11px; font-weight: bold;">
                QRIS / Tandai Lunas
            </button>
        @endif
        <a href="{{ route('kasir.transaksi.show', $transaction->id) }}" style="padding: 6px 10px; background: #e2e8f0; color: #0f172a; text-decoration: none; border-radius: 4px; font-size: 11px; font-weight: bold;">
            Detail Transaksi
        </a>
    </div>

    <div class="text-center">
        <h2 style="margin: 0; font-size: 15px; letter-spacing: 1px;">KLEAN GLASS LAUNDRY</h2>
        <div style="font-size: 10px;">Layanan Laundry Bersih, Cepat & Terpercaya</div>
        <div style="font-size: 10px;">WA: 0812-3456-7890 • Jakarta</div>
    </div>

    <div class="divider"></div>

    <table style="font-size: 11px;">
        <tr>
            <td>No. Invoice</td>
            <td class="text-right font-bold">{{ $transaction->invoice_number }}</td>
        </tr>
        <tr>
            <td>Tanggal</td>
            <td class="text-right">{{ $transaction->created_at->format('d/m/Y H:i') }}</td>
        </tr>
        <tr>
            <td>Pelanggan</td>
            <td class="text-right font-bold">{{ $transaction->customer->name ?? '-' }}</td>
        </tr>
        <tr>
            <td>No. HP</td>
            <td class="text-right">{{ $transaction->customer->phone ?? '-' }}</td>
        </tr>
        <tr>
            <td>Kecepatan</td>
            <td class="text-right">{{ $transaction->multiplier_name }}</td>
        </tr>
        <tr>
            <td>Kasir</td>
            <td class="text-right">{{ $transaction->user->name ?? 'Kasir' }}</td>
        </tr>
    </table>

    <div class="divider"></div>

    <table>
        <thead>
            <tr style="border-bottom: 1px solid #000;">
                <th>Item</th>
                <th class="text-center">Qty</th>
                <th class="text-right">Harga</th>
                <th class="text-right">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($transaction->items as $item)
                <tr>
                    <td>{{ $item->item_name }}</td>
                    <td class="text-center">{{ $item->quantity }}{{ $item->unit }}</td>
                    <td class="text-right">{{ number_format($item->unit_price, 0, ',', '.') }}</td>
                    <td class="text-right">{{ number_format($item->subtotal, 0, ',', '.') }}</td>
                </tr>
            @endforeach
            @foreach($transaction->addons as $addon)
                <tr>
                    <td colspan="3">+ {{ $addon->addon_name }}</td>
                    <td class="text-right">{{ number_format($addon->price, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="divider"></div>

    <table>
        <tr>
            <td>Subtotal:</td>
            <td class="text-right">Rp {{ number_format($transaction->subtotal, 0, ',', '.') }}</td>
        </tr>
        @if($transaction->speed_charge > 0)
            <tr>
                <td>Kecepatan ({{ $transaction->multiplier_name }}):</td>
                <td class="text-right">Rp {{ number_format($transaction->speed_charge, 0, ',', '.') }}</td>
            </tr>
        @endif
        @if($transaction->addon_total > 0)
            <tr>
                <td>Add-on:</td>
                <td class="text-right">Rp {{ number_format($transaction->addon_total, 0, ',', '.') }}</td>
            </tr>
        @endif
        <tr class="font-bold">
            <td>TOTAL TAGIHAN:</td>
            <td class="text-right">Rp {{ number_format($transaction->grand_total, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td>Sudah Dibayar (<span id="nota-paid-method">{{ strtoupper($transaction->payment_method) }}</span>):</td>
            <td class="text-right" id="nota-paid-amount">Rp {{ number_format($transaction->paid_amount, 0, ',', '.') }}</td>
        </tr>
        <tr class="font-bold">
            <td>SISA TAGIHAN:</td>
            <td class="text-right" id="nota-remaining-amount">Rp {{ number_format($transaction->remaining_amount, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td>Status Bayar:</td>
            <td class="text-right font-bold" id="nota-payment-status">{{ strtoupper($transaction->payment_status_label) }}</td>
        </tr>
    </table>

    <div class="divider"></div>

    <!-- QR Code / Public Tracking Link Section -->
    <div class="text-center">
        <div style="font-size: 10px; font-weight: bold; margin-bottom: 4px;">SCAN / CEK STATUS LIVE:</div>
        <div class="qr-placeholder">
            [ QR RESI ]<br>
            {{ url('/nota/' . $transaction->invoice_number) }}
        </div>
        <div style="font-size: 9px; color: #444; margin-top: 4px;">
            Lacak cucian real-time & bayar online di:<br>
            <strong>{{ url('/cek-status?q=' . $transaction->invoice_number) }}</strong>
        </div>
    </div>

    <div class="divider"></div>

    <div class="text-center" style="font-size: 9px; line-height: 1.3;">
        Terima kasih atas kepercayaan Anda!<br>
        Barang tidak diambil >30 hari di luar tanggung jawab kami.<br>
        Simpan struk ini untuk bukti pengambilan.
    </div>

    @include('kasir.transaksi._qris_modal', [
        'transaction' => $transaction,
        'autoOpen' => (bool) session('open_qris_modal', false),
    ])
</body>
</html>
