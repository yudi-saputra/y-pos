{{-- Halaman cetak PDF laporan: tanpa CSS/aset eksternal, siap "Simpan sebagai PDF". --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan {{ $periodLabel }} | {{ config('app.name', 'Y-POS') }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 24px; font-family: -apple-system, "Segoe UI", Roboto, Arial, sans-serif; color: #0F172A; font-size: 12px; }
        h1 { font-size: 18px; margin: 0 0 2px; }
        .muted { color: #64748B; }
        .head { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid {{ \App\Models\BusinessSetting::THEMES[\App\Models\BusinessSetting::themeKey()]['meta'] }}; padding-bottom: 10px; margin-bottom: 16px; }
        .badge { background: {{ \App\Models\BusinessSetting::THEMES[\App\Models\BusinessSetting::themeKey()]['soft'] }}; color: {{ \App\Models\BusinessSetting::THEMES[\App\Models\BusinessSetting::themeKey()]['color'] }}; border-radius: 999px; padding: 4px 10px; font-weight: 600; }
        .grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 8px; margin-bottom: 18px; }
        .card { border: 1px solid #E2E8F0; border-radius: 8px; padding: 10px 12px; }
        .card .label { font-size: 10px; text-transform: uppercase; letter-spacing: .04em; color: #64748B; }
        .card .value { font-size: 15px; font-weight: 700; margin-top: 4px; font-variant-numeric: tabular-nums; }
        h2 { font-size: 13px; margin: 18px 0 8px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: 6px 8px; border-bottom: 1px solid #E2E8F0; font-size: 11px; }
        th { background: #F8FAFC; font-weight: 600; }
        td.num, th.num { text-align: right; font-variant-numeric: tabular-nums; }
        .print { margin-bottom: 16px; }
        .print button { background: {{ \App\Models\BusinessSetting::THEMES[\App\Models\BusinessSetting::themeKey()]['meta'] }}; color: #fff; border: 0; border-radius: 8px; padding: 9px 16px; font-size: 13px; font-weight: 600; cursor: pointer; }
        @media print { .print { display: none; } body { padding: 0; } }
    </style>
</head>
<body>
    @php $rp = fn ($value) => 'Rp'.number_format((float) $value, 0, ',', '.'); @endphp

    <div class="print">
        <button type="button" onclick="window.print()">Cetak / Simpan sebagai PDF</button>
    </div>

    <div class="head">
        <div>
            <h1>Laporan Penjualan</h1>
            <p class="muted" style="margin:0">{{ config('app.name', 'Y-POS') }} &bull; Dicetak {{ $generatedAt->format('d/m/Y H:i') }}</p>
        </div>
        <span class="badge">{{ $periodLabel }}</span>
    </div>

    <div class="grid">
        @foreach ([
            'Penjualan' => $rp($summary['sales']),
            'Transaksi' => number_format($summary['transactions'], 0, ',', '.'),
            'Kasbon (belum lunas)' => $rp($summary['receivable_unpaid']),
            'Rata-rata/Trx' => $rp($summary['average_per_trx']),
            'Modal Terjual' => $rp($summary['cost_sold']),
            'Laba Kotor' => $rp($summary['gross_profit']),
            'Pengeluaran' => $rp($summary['expense']),
            'Pemasukan Kas' => $rp($summary['income']),
            'Laba Bersih' => $rp($summary['net_profit']),
        ] as $label => $value)
            <div class="card">
                <div class="label">{{ $label }}</div>
                <div class="value">{{ $value }}</div>
            </div>
        @endforeach
    </div>

    <h2>Breakdown Metode Pembayaran</h2>
    @if (empty($paymentBreakdown))
        <p class="muted">Belum ada transaksi pada periode ini.</p>
    @else
        <table>
            <thead>
                <tr><th>Metode</th><th class="num">Jumlah Trx</th><th class="num">Total</th></tr>
            </thead>
            <tbody>
                @foreach ($paymentBreakdown as $row)
                    <tr>
                        <td>{{ $paymentMethods[$row['method']] ?? ucfirst($row['method']) }}</td>
                        <td class="num">{{ $row['count'] }}</td>
                        <td class="num">{{ $rp($row['total']) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <h2>Produk Terlaris</h2>
    @if (empty($ranking['top']))
        <p class="muted">Belum ada data penjualan.</p>
    @else
        <table>
            <thead>
                <tr><th>Produk</th><th class="num">Qty</th><th class="num">Total</th></tr>
            </thead>
            <tbody>
                @foreach ($ranking['top'] as $row)
                    <tr>
                        <td>{{ $row['name'] }}</td>
                        <td class="num">{{ $row['qty'] }}</td>
                        <td class="num">{{ $rp($row['total']) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</body>
</html>
