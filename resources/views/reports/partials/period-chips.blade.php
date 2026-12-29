{{-- Periode cepat (1 tap) + tombol filter lengkap. Butuh: $url (closure), $sheetCount. --}}
@php
    $sheetCount = $sheetCount ?? 0;
    $quick = ['today', 'this_week', 'this_month'];
    $chip = 'inline-flex min-h-11 shrink-0 items-center gap-1.5 rounded-[var(--radius-pill)] border px-3 text-[13px] font-medium';
    $chipOn = 'border-[var(--color-primary-600)] bg-[var(--color-primary-600)] text-white';
    $chipOff = 'border-[var(--color-border)] bg-[var(--color-surface)] text-[var(--color-text)]';
@endphp
<div class="-mx-4 flex gap-2 overflow-x-auto px-4 pb-1 [scrollbar-width:none]">
    <button type="button" class="{{ $chip }} {{ $sheetCount ? 'border-[var(--color-primary-600)] bg-[var(--color-primary-50)] text-[var(--color-primary-700)]' : $chipOff }}" data-report-filter-open>
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M4 7h10M18 7h2M4 17h2M10 17h10"/><circle cx="16" cy="7" r="2"/><circle cx="8" cy="17" r="2"/></svg>
        Filter
        @if ($sheetCount)
            <span class="grid h-5 min-w-5 place-items-center rounded-full bg-[var(--color-primary-600)] px-1 text-[11px] font-bold text-white">{{ $sheetCount }}</span>
        @endif
    </button>
    @foreach ($quick as $key)
        <a href="{{ $url(['period' => $key, 'from' => null, 'to' => null]) }}" class="{{ $chip }} {{ $period === $key ? $chipOn : $chipOff }}" @if ($period === $key) aria-current="true" @endif>{{ $presets[$key] }}</a>
    @endforeach
    {{-- Periode lain yang dipilih dari sheet tetap terlihat. --}}
    @unless (in_array($period, $quick, true))
        <span class="{{ $chip }} {{ $chipOn }} order-first" aria-current="true">{{ $periodLabel }}</span>
    @endunless
</div>
