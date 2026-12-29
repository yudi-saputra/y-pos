@extends('layouts.app')

@section('title', 'Kelola Diskon')
@section('activeTab', 'pengaturan')
@section('back', route('settings.index'))

@section('hide_header_extras', '1')

@section('header_actions')
    <button type="button" class="inline-flex h-10 items-center gap-1.5 rounded-[var(--radius-md)] bg-[var(--color-primary-600)] px-3.5 text-sm font-semibold text-white transition hover:bg-[var(--color-primary-700)] active:scale-[0.99]" data-discount-modal-open="create">
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14"/><path d="M5 12h14"/></svg>
        Tambah
    </button>
@endsection

@section('content')
    @if (session('status'))
        <div data-flash class="mb-4 rounded-[var(--radius-md)] bg-[var(--color-primary-50)] px-3.5 py-2.5 text-sm text-[var(--color-primary-700)]" role="status">
            {{ session('status') }}
        </div>
    @endif

    {{-- Statistik: Total Diskon / Aktif / Nominal --}}
    <div class="grid grid-cols-3 rounded-[var(--radius-lg)] border border-[var(--color-border)] bg-[var(--color-surface)] py-3.5 shadow-[var(--shadow-card)]">
        <div class="text-center">
            <p class="text-lg font-bold tabular-nums">{{ $stats['total'] }}</p>
            <p class="mt-0.5 text-xs text-[var(--color-text-muted)]">Total Diskon</p>
        </div>
        <div class="text-center">
            <p class="text-lg font-bold tabular-nums text-[var(--color-success)]">{{ $stats['active'] }}</p>
            <p class="mt-0.5 text-xs text-[var(--color-text-muted)]">Aktif</p>
        </div>
        <div class="text-center">
            <p class="text-lg font-bold tabular-nums text-[var(--color-text-muted)]">{{ $stats['nominal'] }}</p>
            <p class="mt-0.5 text-xs text-[var(--color-text-muted)]">Nominal</p>
        </div>
    </div>

    @if ($discounts->isEmpty())
        <x-empty-state class="mt-4" icon="percent" title="Belum ada diskon" text="Tambahkan diskon standar agar kasir tinggal pilih saat checkout." />
    @else
        <ul class="mt-4 flex flex-col gap-3">
            @foreach ($discounts as $discount)
                <li class="flex items-center gap-3 rounded-[var(--radius-lg)] border border-[var(--color-border)] bg-[var(--color-surface)] p-3 shadow-[var(--shadow-card)]">
                    <span class="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-[var(--color-primary-50)] text-[var(--color-primary-600)]">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8Z"/><circle cx="7.5" cy="7.5" r="1.5"/></svg>
                    </span>

                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold">{{ $discount->name }}</p>
                        <p class="mt-0.5 text-xs text-[var(--color-text-muted)]">{{ $discount->valueLabel() }}</p>
                    </div>

                    <div class="flex shrink-0 items-center gap-1.5">
                        <form method="POST" action="{{ route('discounts.toggle', $discount) }}" class="flex flex-col items-center">
                            @csrf
                            <button type="submit" role="switch" aria-checked="{{ $discount->is_active ? 'true' : 'false' }}" aria-label="Aktifkan {{ $discount->name }}" class="relative h-6 w-11 rounded-full transition {{ $discount->is_active ? 'bg-[var(--color-primary-600)]' : 'bg-[var(--color-border)]' }}">
                                <span class="absolute top-0.5 h-5 w-5 rounded-full bg-white transition {{ $discount->is_active ? 'left-[22px]' : 'left-0.5' }}"></span>
                            </button>
                            <span class="mt-0.5 text-[11px] text-[var(--color-text-muted)]">Aktif</span>
                        </form>

                        <button type="button"
                            class="grid h-11 w-11 place-items-center rounded-full bg-[var(--color-primary-50)] text-[var(--color-primary-600)]"
                            aria-label="Edit {{ $discount->name }}"
                            data-discount-modal-open="edit"
                            data-discount-name="{{ $discount->name }}"
                            data-discount-type="{{ $discount->type }}"
                            data-discount-value="{{ (float) $discount->value }}"
                            data-discount-active="{{ $discount->is_active ? '1' : '0' }}"
                            data-discount-action="{{ route('discounts.update', $discount) }}">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 20h4l10-10-4-4L4 16v4Z"/><path d="m13.5 6.5 4 4"/></svg>
                        </button>

                        <form method="POST" action="{{ route('discounts.destroy', $discount) }}"
                            data-confirm="Diskon {{ $discount->name }} akan dihapus. Tindakan ini tidak bisa dibatalkan."
                            data-confirm-title="Hapus Diskon?"
                            data-confirm-button="Hapus">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="grid h-11 w-11 place-items-center rounded-full bg-[var(--color-danger-bg)] text-[var(--color-danger)]" aria-label="Hapus {{ $discount->name }}">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16"/><path d="M9 7V5h6v2"/><path d="M6 7l1 13h10l1-13"/><path d="M10 11v6"/><path d="M14 11v6"/></svg>
                            </button>
                        </form>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif

    {{-- Bottom sheet: Tambah / Edit Diskon --}}
    <div class="fixed inset-0 z-50 {{ $errors->any() ? '' : 'hidden' }}" data-discount-modal>
        <div class="absolute inset-0 bg-[rgba(15,23,42,0.4)]" data-discount-modal-close></div>

        <div class="absolute inset-x-0 bottom-0 mx-auto w-full max-w-3xl max-h-[90vh] overflow-y-auto rounded-t-[var(--radius-lg)] bg-[var(--color-surface)] p-4 pb-[calc(env(safe-area-inset-bottom)+16px)]" role="dialog" aria-modal="true" aria-labelledby="discount-modal-title">
            <div class="mb-4 flex items-center justify-between">
                <h2 id="discount-modal-title" class="text-base font-semibold" data-discount-modal-title>Tambah Diskon</h2>
                <button type="button" class="grid h-11 w-11 place-items-center rounded-full bg-[var(--color-bg)] text-[var(--color-text-muted)]" aria-label="Tutup" data-discount-modal-close>
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 6 12 12"/><path d="m18 6-12 12"/></svg>
                </button>
            </div>

            <form method="POST" action="{{ route('discounts.store') }}" class="flex flex-col gap-4" novalidate data-discount-modal-form data-create-action="{{ route('discounts.store') }}">
                @csrf
                <input type="hidden" name="_method" value="POST" data-discount-modal-method>

                <div>
                    <label for="discount-name" class="mb-1.5 block text-[13px] font-medium">Nama Diskon <span class="text-[var(--color-danger)]">*</span></label>
                    <input id="discount-name" name="name" type="text" value="{{ old('name') }}" placeholder="Contoh: Diskon Akhir Tahun" required maxlength="100" class="h-12 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 text-sm outline-none placeholder:text-[var(--color-text-faint)] focus:border-[var(--color-primary-500)] focus:ring-3 focus:ring-[var(--color-primary-100)]">
                    @error('name')
                        <p class="mt-1 text-xs text-[var(--color-danger)]">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <p class="mb-1.5 text-[13px] font-medium">Tipe Diskon <span class="text-[var(--color-danger)]">*</span></p>
                    <div class="grid grid-cols-2 gap-2" role="radiogroup" aria-label="Tipe diskon">
                        <label class="cursor-pointer rounded-[var(--radius-md)] border border-[var(--color-border)] px-3 py-2.5 text-center text-sm font-medium text-[var(--color-text)] has-[:checked]:border-[var(--color-primary-600)] has-[:checked]:bg-[var(--color-primary-600)] has-[:checked]:text-white">
                            <input type="radio" name="type" value="percent" class="sr-only" @checked(old('type', 'percent') === 'percent')>
                            Persentase (%)
                        </label>
                        <label class="cursor-pointer rounded-[var(--radius-md)] border border-[var(--color-border)] px-3 py-2.5 text-center text-sm font-medium text-[var(--color-text)] has-[:checked]:border-[var(--color-primary-600)] has-[:checked]:bg-[var(--color-primary-600)] has-[:checked]:text-white">
                            <input type="radio" name="type" value="nominal" class="sr-only" @checked(old('type') === 'nominal')>
                            Nominal (Rp)
                        </label>
                    </div>
                    @error('type')
                        <p class="mt-1 text-xs text-[var(--color-danger)]">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="discount-value" class="mb-1.5 block text-[13px] font-medium">Nilai Diskon <span class="text-[var(--color-danger)]">*</span></label>
                    <input id="discount-value" name="value" type="number" inputmode="decimal" min="0" step="0.01" value="{{ old('value') }}" placeholder="Contoh: 10" required class="h-12 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 text-sm outline-none placeholder:text-[var(--color-text-faint)] focus:border-[var(--color-primary-500)] focus:ring-3 focus:ring-[var(--color-primary-100)]">
                    @error('value')
                        <p class="mt-1 text-xs text-[var(--color-danger)]">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center justify-between gap-3 rounded-[var(--radius-md)] bg-[var(--color-bg)] p-3">
                    <div class="min-w-0">
                        <p class="text-[13px] font-medium">Diskon Aktif</p>
                        <p class="mt-0.5 text-xs text-[var(--color-text-muted)]">Diskon hanya dapat dipilih saat status aktif</p>
                    </div>
                    <label class="relative inline-flex shrink-0 items-center">
                        <input type="checkbox" name="is_active" value="1" class="peer sr-only" @checked(old('is_active', '1'))>
                        <span class="h-6 w-11 rounded-full bg-[var(--color-border)] transition peer-checked:bg-[var(--color-primary-600)]"></span>
                        <span class="absolute left-0.5 top-0.5 h-5 w-5 rounded-full bg-white transition peer-checked:translate-x-5"></span>
                    </label>
                </div>

                <button type="submit" class="mt-2 inline-flex h-12 w-full items-center justify-center rounded-[var(--radius-md)] bg-[var(--color-primary-600)] text-sm font-semibold text-white transition hover:bg-[var(--color-primary-700)] active:scale-[0.99]" data-discount-modal-submit data-loading-text="Menyimpan...">
                    Simpan Diskon
                </button>
            </form>
        </div>
    </div>
@endsection
