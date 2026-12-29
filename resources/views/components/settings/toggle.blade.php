{{-- Baris pengaturan on/off. Seluruh baris bisa diketuk. --}}
@props(['name', 'label', 'desc', 'checked' => false])

<label class="flex min-h-14 cursor-pointer items-center justify-between gap-3 px-3.5 py-3">
    <span class="min-w-0">
        <span class="block text-sm font-medium">{{ $label }}</span>
        <span class="mt-0.5 block text-xs text-[var(--color-text-muted)]">{{ $desc }}</span>
    </span>
    <span class="relative inline-flex shrink-0">
        <input type="checkbox" role="switch" name="{{ $name }}" value="1" {{ $attributes->class('peer sr-only') }} @checked($checked)>
        <span class="h-6 w-11 rounded-full bg-[var(--color-text-faint)] transition peer-checked:bg-[var(--color-primary-600)] peer-focus-visible:ring-3 peer-focus-visible:ring-[var(--color-primary-200)]"></span>
        <span class="absolute left-0.5 top-0.5 h-5 w-5 rounded-full bg-white transition peer-checked:translate-x-5"></span>
    </span>
</label>
