<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Struk Digital Resmi — {{ $transaction->invoice_number }}</title>
    <style>
        body {
            font-family: 'Helvetica Neue', Arial, sans-serif;
            font-size: 13px;
            color: #1e293b;
            background: #f8fafc;
            margin: 0;
            padding: 20px;
        }
        .container {
            max-width: 480px;
            margin: 20px auto;
            background: #fff;
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1);
            border: 1px solid #e2e8f0;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .font-bold { font-weight: bold; }
        .divider { border-top: 1px dashed #cbd5e1; margin: 15px 0; }
        table { width: 100%; border-collapse: collapse; font-size: 12px; }
        th, td { padding: 6px 0; }
        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 9999px;
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .badge-green { background: #dcfce7; color: #15803d; }
        .badge-blue { background: #dbeafe; color: #1e40af; }
    </style>
</head>
<body>
    <div class="container">
        <div class="text-center">
            <h2 style="margin: 0; color: #1e40af; font-size: 18px;">KLEAN GLASS LAUNDRY</h2>
            <div style="font-size: 11px; color: #64748b; margin-top: 3px;">Struk Digital Resmi Transaksi</div>
            <div style="margin-top: 8px;">
                <span class="badge badge-green">{{ $transaction->payment_status_label }}</span>
                <span class="badge badge-blue">{{ $transaction->status_label }}</span>
            </div>
        </div>

        <div class="divider"></div>

        <table>
            <tr>
                <td style="color: #64748b;">No. Invoice</td>
                <td class="text-right font-bold">{{ $transaction->invoice_number }}</td>
            </tr>
            <tr>
                <td style="color: #64748b;">Tanggal Masuk</td>
                <td class="text-right">{{ $transaction->created_at->format('d F Y H:i') }}</td>
            </tr>
            <tr>
                <td style="color: #64748b;">Pelanggan</td>
                <td class="text-right font-bold">{{ $transaction->customer->name ?? '-' }}</td>
            </tr>
            <tr>
                <td style="color: #64748b;">Layanan</td>
                <td class="text-right">{{ ucfirst($transaction->order_type) }} ({{ $transaction->multiplier_name }})</td>
            </tr>
        </table>

        <div class="divider"></div>

        <table>
            <thead>
                <tr style="border-bottom: 1px solid #e2e8f0; color: #64748b; font-size: 11px;">
                    <th>Item</th>
                    <th class="text-center">Qty</th>
                    <th class="text-right">Harga</th>
                    <th class="text-right">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($transaction->items as $it)
                    <tr>
                        <td>{{ $it->item_name }}</td>
                        <td class="text-center">{{ $it->quantity }} {{ $it->unit }}</td>
                        <td class="text-right">Rp {{ number_format($it->unit_price, 0, ',', '.') }}</td>
                        <td class="text-right font-bold">Rp {{ number_format($it->subtotal, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
                @foreach($transaction->addons as $ad)
                    <tr>
                        <td colspan="3">+ {{ $ad->addon_name }}</td>
                        <td class="text-right font-bold">Rp {{ number_format($ad->price, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="divider"></div>

        <table>
            <tr>
                <td style="color: #64748b;">Subtotal</td>
                <td class="text-right font-bold">Rp {{ number_format($transaction->subtotal, 0, ',', '.') }}</td>
            </tr>
            @if($transaction->speed_charge > 0)
                <tr>
                    <td style="color: #64748b;">Biaya Kecepatan</td>
                    <td class="text-right font-bold">Rp {{ number_format($transaction->speed_charge, 0, ',', '.') }}</td>
                </tr>
            @endif
            @if($transaction->addon_total > 0)
                <tr>
                    <td style="color: #64748b;">Biaya Add-on</td>
                    <td class="text-right font-bold">Rp {{ number_format($transaction->addon_total, 0, ',', '.') }}</td>
                </tr>
            @endif
            <tr style="font-size: 14px;">
                <td class="font-bold">Total Pembayaran</td>
                <td class="text-right font-bold" style="color: #1e40af;">Rp {{ number_format($transaction->grand_total, 0, ',', '.') }}</td>
            </tr>
        </table>

        <div class="divider"></div>

        <div class="text-center" style="font-size: 11px; color: #64748b;">
            Terima kasih telah mempercayakan pakaian Anda pada Klean Glass Laundry.<br>
            Cek status cucian real-time di web resmi kami.
        </div>
    </div>
</body>
</html>
