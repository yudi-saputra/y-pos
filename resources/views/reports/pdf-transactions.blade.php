{{-- Halaman cetak daftar transaksi: tanpa CSS/aset eksternal, siap "Simpan sebagai PDF". --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Transaksi {{ $periodLabel }} | {{ config('app.name', 'Y-POS') }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 24px; font-family: -apple-system, "Segoe UI", Roboto, Arial, sans-serif; color: #0F172A; font-size: 12px; }
        h1 { font-size: 18px; margin: 0 0 2px; }
        .muted { color: #64748B; margin: 0; }
        .head { border-bottom: 2px solid {{ \App\Models\BusinessSetting::THEMES[\App\Models\BusinessSetting::themeKey()]['meta'] }}; padding-bottom: 10px; margin-bottom: 16px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: 5px 6px; border-bottom: 1px solid #E2E8F0; font-size: 10px; }
        th { background: #F8FAFC; font-weight: 600; }
        .num { text-align: right; font-variant-numeric: tabular-nums; }
        .total td { font-weight: 700; font-size: 11px; }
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
        <h1>Daftar Transaksi</h1>
        <p class="muted">{{ config('app.name', 'Y-POS') }} &bull; {{ $periodLabel }} &bull; {{ $filterLabel }} &bull; Dicetak {{ now()->format('d/m/Y H:i') }}</p>
    </div>

    <table>
        <thead>
            <tr>
                @foreach (\App\Exports\TransactionsExport::HEADINGS as $heading)
                    <th @class(['num' => $loop->last])>{{ $heading }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    @foreach ($row as $cell)
                        <td @class(['num' => $loop->last])>{{ $loop->last ? $rp($cell) : $cell }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="9" class="muted">Tidak ada transaksi.</td></tr>
            @endforelse
            <tr class="total"><td colspan="8">Total ({{ count($rows) }} transaksi)</td><td class="num">{{ $rp(array_sum(array_column($rows, 8))) }}</td></tr>
        </tbody>
    </table>
</body>
</html>
