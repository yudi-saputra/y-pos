{{-- Unggah satu gambar dengan pratinjau langsung (lihat [data-image-input] di app.js). --}}
@props(['name', 'label', 'url' => null, 'alt', 'emptyTitle', 'filledTitle', 'hint'])

<div data-image-input>
    <p class="mb-1.5 text-[13px] font-medium">{{ $label }}</p>
    <label class="flex cursor-pointer items-center gap-3.5 rounded-[var(--radius-md)] border border-dashed border-[var(--color-border)] bg-[var(--color-surface)] p-3 has-[:focus-visible]:ring-3 has-[:focus-visible]:ring-[var(--color-primary-200)]">
        <span class="grid h-20 w-20 shrink-0 place-items-center overflow-hidden rounded-[var(--radius-sm)] bg-[var(--color-bg)] text-[var(--color-text-muted)]">
            <img @if ($url) src="{{ $url }}" @endif alt="{{ $alt }}" @class(['h-full w-full object-contain', 'hidden' => ! $url]) data-image-preview>
            <svg @class(['h-6 w-6', 'hidden' => $url]) viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" data-image-placeholder><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="1.5"/><path d="m21 16-5-5-9 9"/></svg>
        </span>
        <span class="min-w-0">
            <span class="block text-sm font-semibold text-[var(--color-primary-700)]">{{ $url ? $filledTitle : $emptyTitle }}</span>
            <span class="mt-0.5 block [overflow-wrap:anywhere] text-xs text-[var(--color-text-muted)]" data-image-hint>{{ $hint }}</span>
        </span>
        <input name="{{ $name }}" type="file" accept="image/*" class="sr-only">
    </label>
    @error($name)
        <p class="mt-1 text-xs text-[var(--color-danger)]">{{ $message }}</p>
    @enderror
</div>
