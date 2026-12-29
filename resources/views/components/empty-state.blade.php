@props(['icon', 'title', 'text' => null, 'compact' => false, 'hidden' => false])

{{--
    Satu tampilan untuk semua data kosong. `compact` dipakai di dalam kartu/drawer,
    slot diisi tombol aksi. Anak diberi margin sendiri (bukan gap) karena drawer draft
    hanya men-toggle `hidden`, sehingga kotaknya bisa tampil tanpa `flex`.
--}}
@php
    $paths = [
        'bag' => '<path d="M6 8h12l1 12H5L6 8Z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/>',
        'box' => '<path d="M12 3 4 7v10l8 4 8-4V7l-8-4Z"/><path d="M4 7l8 4 8-4"/><path d="M12 11v10"/>',
        'chart' => '<path d="M4 19V5"/><path d="M4 19h16"/><rect x="8" y="11" width="3" height="5"/><rect x="13" y="8" width="3" height="8"/>',
        'check' => '<path d="m5 13 4 4L19 7"/>',
        'percent' => '<path d="M19 5 5 19"/><circle cx="7" cy="7" r="2.5"/><circle cx="17" cy="17" r="2.5"/>',
        'receipt' => '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/><path d="M9 8h6"/><path d="M9 12h6"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
        'tag' => '<path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8Z"/><circle cx="7.5" cy="7.5" r="1.5"/>',
        'users' => '<circle cx="9" cy="8" r="3.5"/><path d="M3 20a6 6 0 0 1 12 0"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7"/><path d="M18 14.5a6 6 0 0 1 3 5.5"/>',
        'wallet' => '<path d="M4 7h15a1 1 0 0 1 1 1v11a1 1 0 0 1-1 1H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h12v3"/><path d="M16 13.5h.01"/>',
    ];
@endphp

<div {{ $attributes->class([
    'flex-col items-center rounded-[var(--radius-lg)] border border-dashed border-[var(--color-border)] bg-[var(--color-surface)] px-4 text-center',
    $hidden ? 'hidden' : 'flex',
    $compact ? 'py-5' : 'py-10',
]) }}>
    <span @class([
        'mx-auto grid place-items-center rounded-full bg-[var(--color-primary-50)] text-[var(--color-primary-600)]',
        'h-10 w-10' => $compact,
        'h-14 w-14' => ! $compact,
    ])>
        <svg @class(['h-5 w-5' => $compact, 'h-7 w-7' => ! $compact]) viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $paths[$icon] !!}</svg>
    </span>

    <p @class(['text-xs text-[var(--color-text-muted)] mt-2' => $compact, 'text-sm font-semibold mt-3' => ! $compact])>{{ $title }}</p>

    @if ($text)
        <p class="mt-1 text-xs text-[var(--color-text-muted)]">{{ $text }}</p>
    @endif

    @if ($slot->isNotEmpty())
        <div class="mt-4">{{ $slot }}</div>
    @endif
</div>
