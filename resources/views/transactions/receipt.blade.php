<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk Transaksi {{ $transaction->invoice_number }} — Klean Glass Laundry</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: 'Courier New', Courier, monospace, monospace;
            background-color: #f1f5f9;
            color: #000;
            font-size: 12px;
            line-height: 1.35;
            padding: 20px;
        }
        .receipt-container {
            max-width: 340px;
            margin: 0 auto;
            background: #fff;
            padding: 20px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .font-bold { font-weight: bold; }
        .divider {
            border-top: 1px dashed #000;
            margin: 10px 0;
        }
        .divider-double {
            border-top: 2px dashed #000;
            margin: 10px 0;
        }
        .flex {
            display: flex;
            justify-content: space-between;
        }
        .mt-1 { margin-top: 4px; }
        .mt-2 { margin-top: 8px; }
        .mt-3 { margin-top: 12px; }
        .mb-1 { margin-bottom: 4px; }
        .title {
            font-size: 16px;
            font-weight: bold;
            letter-spacing: 1px;
        }
        .subtitle {
            font-size: 10px;
        }
        .item-row {
            margin-bottom: 4px;
        }
        .badge {
            display: inline-block;
            padding: 2px 6px;
            font-size: 10px;
            font-weight: bold;
            border: 1px solid #000;
        }
        .no-print {
            max-width: 340px;
            margin: 0 auto 15px auto;
            display: flex;
            gap: 10px;
        }
        .btn {
            flex: 1;
            padding: 8px;
            background: #2563eb;
            color: #fff;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-family: sans-serif;
            font-size: 12px;
            font-weight: bold;
            text-align: center;
            text-decoration: none;
        }
        .btn-outline {
            background: #fff;
            color: #334155;
            border: 1px solid #cbd5e1;
        }
        @media print {
            body {
                background: none;
                padding: 0;
            }
            .receipt-container {
                max-width: 100%;
                border: none;
                box-shadow: none;
                padding: 0;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>

    <div class="no-print">
        <button onclick="window.print()" class="btn">Cetak Struk</button>
        <button onclick="window.close()" class="btn btn-outline">Tutup</button>
    </div>

    <div class="receipt-container">
        <!-- Brand Header -->
        <div class="text-center">
            <div class="title">{{ $settings['app_name'] }}</div>
            <div class="subtitle">{{ $settings['app_tagline'] }}</div>
            <div class="subtitle">{{ $settings['app_address'] }}</div>
            <div class="subtitle">WA: {{ $settings['app_phone'] }}</div>
        </div>

        <div class="divider"></div>

        <!-- Meta Info -->
        <div>
            <div class="flex">
                <span>NO RESI :</span>
                <span class="font-bold">{{ $transaction->invoice_number }}</span>
            </div>
            <div class="flex">
                <span>TANGGAL :</span>
                <span>{{ $transaction->created_at->format('d/m/Y H:i') }}</span>
            </div>
            <div class="flex">
                <span>KASIR   :</span>
                <span>{{ $transaction->user->name ?? 'Staff' }}</span>
            </div>
            <div class="flex">
                <span>PELANGGAN:</span>
                <span class="font-bold">{{ $transaction->customer->name ?? '-' }}</span>
            </div>
            <div class="flex">
                <span>WHATSAPP :</span>
                <span>{{ $transaction->customer->phone ?? '-' }}</span>
            </div>
            <div class="flex">
                <span>ESTIMASI :</span>
                <span>{{ $transaction->estimated_completion_at ? $transaction->estimated_completion_at->format('d/m/Y H:i') : '-' }}</span>
            </div>
        </div>

        <div class="divider"></div>

        <!-- Items -->
        <div>
            <div class="font-bold mb-1">RINCIAN PESANAN:</div>
            @foreach($transaction->items as $it)
            <div class="item-row">
                <div>{{ $it->item_name }}</div>
                <div class="flex">
                    <span>{{ (float) $it->quantity }} {{ $it->unit }} x {{ number_format($it->unit_price, 0, ',', '.') }}</span>
                    <span class="font-bold">{{ number_format($it->subtotal, 0, ',', '.') }}</span>
                </div>
            </div>
            @endforeach

            @if($transaction->addons->isNotEmpty())
            <div class="mt-2 font-bold">ADD-ON:</div>
            @foreach($transaction->addons as $addon)
            <div class="flex">
                <span>+ {{ $addon->addon_name }}</span>
                <span>{{ number_format($addon->price, 0, ',', '.') }}</span>
            </div>
            @endforeach
            @endif
        </div>

        <div class="divider"></div>

        <!-- Totals -->
        <div>
            <div class="flex">
                <span>Subtotal Cucian</span>
                <span>Rp {{ number_format($transaction->subtotal, 0, ',', '.') }}</span>
            </div>
            @if($transaction->multiplier_rate > 1)
            <div class="flex">
                <span>Kecepatan ({{ $transaction->multiplier_name }})</span>
                <span>Rp {{ number_format($transaction->speed_charge, 0, ',', '.') }}</span>
            </div>
            @endif
            @if($transaction->addon_total > 0)
            <div class="flex">
                <span>Total Add-on</span>
                <span>Rp {{ number_format($transaction->addon_total, 0, ',', '.') }}</span>
            </div>
            @endif

            <div class="divider"></div>

            <div class="flex font-bold" style="font-size: 14px;">
                <span>TOTAL AKHIR</span>
                <span>Rp {{ number_format($transaction->grand_total, 0, ',', '.') }}</span>
            </div>

            <div class="flex mt-1">
                <span>Total Dibayar</span>
                <span>Rp {{ number_format($transaction->paid_amount, 0, ',', '.') }}</span>
            </div>

            <div class="flex font-bold mt-1">
                <span>SISA TAGIHAN</span>
                <span>Rp {{ number_format($transaction->remaining_amount, 0, ',', '.') }}</span>
            </div>
        </div>

        <div class="divider-double"></div>

        <!-- Payment Status Badge -->
        <div class="text-center my-2">
            @if($transaction->payment_status === 'lunas')
                <span class="badge">*** STATUS: LUNAS ***</span>
            @else
                <span class="badge">*** STATUS: BELUM LUNAS (DP) ***</span>
            @endif
        </div>

        <!-- Footer Notice -->
        <div class="text-center subtitle mt-2">
            <p>{{ $settings['receipt_footer'] }}</p>
            <p class="mt-1">Cek status cucian secara real-time:</p>
            <p class="font-bold">{{ url('/cek-status?resi=' . $transaction->invoice_number) }}</p>
        </div>
    </div>

</body>
</html>
