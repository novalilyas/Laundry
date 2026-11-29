<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Keuangan Klean Glass Laundry ({{ $startDate }} s/d {{ $endDate }})</title>
    <style>
        body { font-family: 'Helvetica Neue', Arial, sans-serif; font-size: 12px; color: #1e293b; margin: 20px; line-height: 1.4; }
        .header { text-align: center; margin-bottom: 25px; border-bottom: 2px solid #0f172a; padding-bottom: 12px; }
        .header h1 { margin: 0; font-size: 20px; text-transform: uppercase; letter-spacing: 1px; }
        .header p { margin: 4px 0 0; color: #64748b; font-size: 11px; }
        .summary-box { display: flex; justify-content: space-between; margin-bottom: 20px; background: #f8fafc; border: 1px solid #e2e8f0; padding: 12px 16px; border-radius: 6px; }
        .summary-item { font-size: 11px; }
        .summary-item strong { display: block; font-size: 15px; color: #0f172a; margin-top: 2px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; font-size: 11px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; }
        th { background: #f1f5f9; font-weight: bold; text-transform: uppercase; font-size: 10px; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .footer { margin-top: 30px; display: flex; justify-content: space-between; font-size: 11px; }
        .sign-area { width: 200px; text-align: center; margin-top: 40px; }
        @media print {
            .no-print { display: none; }
            body { margin: 0; }
        }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom: 15px;">
        <button onclick="window.print()" style="padding: 8px 16px; background: #2563eb; color: white; border: none; border-radius: 4px; cursor: pointer; font-weight: bold;">
            Cetak / Simpan PDF
        </button>
    </div>

    <div class="header">
        <h1>Klean Glass Laundry</h1>
        <p>Rekapitulasi Laporan Transaksi & Keuangan</p>
        <p>Periode: <strong>{{ date('d F Y', strtotime($startDate)) }}</strong> sampai <strong>{{ date('d F Y', strtotime($endDate)) }}</strong></p>
    </div>

    <div class="summary-box">
        <div class="summary-item">Total Transaksi: <strong>{{ $transactions->count() }} Order</strong></div>
        <div class="summary-item">Total Berat Cucian: <strong>{{ number_format($totalWeight, 1) }} Kg</strong></div>
        <div class="summary-item">Total Nilai Tagihan: <strong>Rp {{ number_format($totalGross, 0, ',', '.') }}</strong></div>
        <div class="summary-item">Total Penerimaan Kas: <strong>Rp {{ number_format($totalPaid, 0, ',', '.') }}</strong></div>
    </div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>No. Invoice</th>
                <th>Tanggal</th>
                <th>Pelanggan</th>
                <th>Layanan</th>
                <th>Metode</th>
                <th class="text-right">Tagihan</th>
                <th class="text-right">Terbayar</th>
                <th class="text-center">Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach($transactions as $index => $tx)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td><strong>{{ $tx->invoice_number }}</strong></td>
                    <td>{{ $tx->created_at->format('d/m/Y') }}</td>
                    <td>{{ $tx->customer->name ?? '-' }}</td>
                    <td>{{ ucfirst($tx->order_type) }} ({{ $tx->multiplier_name }})</td>
                    <td class="text-center" style="text-transform: uppercase;">{{ $tx->payment_method }}</td>
                    <td class="text-right">Rp {{ number_format($tx->grand_total, 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format($tx->paid_amount, 0, ',', '.') }}</td>
                    <td class="text-center">{{ $tx->payment_status_label }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">
        <div>
            Dicetak secara otomatis pada: {{ now()->translatedFormat('d F Y H:i:s') }}
        </div>
        <div class="sign-area">
            <div>Mengetahui,</div>
            <div style="height: 50px;"></div>
            <div><strong>Owner / Manajemen</strong></div>
        </div>
    </div>
</body>
</html>
