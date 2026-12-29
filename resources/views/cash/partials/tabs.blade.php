{{-- Segmented tab bersama: Transaksi / Kas / Laporan --}}
<div class="mb-4 grid grid-cols-3 gap-1 rounded-[var(--radius-md)] bg-[var(--color-border)]/40 p-1">
    <a href="{{ route('reports.transactions') }}" @class([
        'rounded-[var(--radius-sm)] py-2.5 text-center text-sm font-medium',
        'bg-[var(--color-primary-600)] text-white' => ($active ?? '') === 'transaksi',
        'text-[var(--color-text-muted)]' => ($active ?? '') !== 'transaksi',
    ]) @if (($active ?? '') === 'transaksi') aria-current="page" @endif>Transaksi</a>

    <a href="{{ route('reports.cash') }}" @class([
        'rounded-[var(--radius-sm)] py-2.5 text-center text-sm font-medium',
        'bg-[var(--color-primary-600)] text-white' => ($active ?? '') === 'kas',
        'text-[var(--color-text-muted)]' => ($active ?? '') !== 'kas',
    ]) @if (($active ?? '') === 'kas') aria-current="page" @endif>Kas</a>

    <a href="{{ route('reports.index') }}" @class([
        'rounded-[var(--radius-sm)] py-2.5 text-center text-sm font-medium',
        'bg-[var(--color-primary-600)] text-white' => ($active ?? '') === 'laporan',
        'text-[var(--color-text-muted)]' => ($active ?? '') !== 'laporan',
    ]) @if (($active ?? '') === 'laporan') aria-current="page" @endif>Laporan</a>
</div>
