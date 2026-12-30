@extends('layouts.app')

@section('title', 'Kelola Kasir')
@section('activeTab', 'pengaturan')
@section('back', route('settings.index'))

@section('hide_header_extras', '1')

@section('header_actions')
    <button type="button" class="inline-flex h-10 items-center gap-1.5 rounded-[var(--radius-md)] bg-[var(--color-primary-600)] px-3.5 text-sm font-semibold text-white transition hover:bg-[var(--color-primary-700)] active:scale-[0.99]" data-cashier-modal-open="create">
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14"/><path d="M5 12h14"/></svg>
        Tambah
    </button>
@endsection

@section('content')
    <x-settings.status />

    @if (session('error'))
        <div class="mb-4 rounded-[var(--radius-md)] bg-[var(--color-danger-bg)] px-3.5 py-3 text-sm text-[var(--color-danger)]" role="alert">
            {{ session('error') }}
        </div>
    @endif

    {{-- Kartu Kasir Aktif (user yang sedang login) --}}
    <div class="mb-3 rounded-[var(--radius-md)] bg-[var(--color-success-bg)] px-3.5 py-3">
        <p class="text-xs text-[var(--color-text-muted)]">Kasir Aktif (Sedang Bertugas)</p>
        <p class="mt-0.5 text-sm font-semibold">{{ $currentUser->name }}, {{ $currentUser->isOwner() ? 'Owner' : 'Kasir' }}</p>
    </div>

    <form method="GET" action="{{ route('cashiers.index') }}" class="mb-3" role="search">
        <div class="flex h-12 items-center gap-2.5 rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 focus-within:border-[var(--color-primary-500)] focus-within:ring-3 focus-within:ring-[var(--color-primary-100)]">
            <svg class="h-5 w-5 shrink-0 text-[var(--color-text-faint)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            <input name="q" type="search" value="{{ $search }}" placeholder="Cari kasir..." aria-label="Cari kasir" class="h-full w-full bg-transparent text-sm outline-none placeholder:text-[var(--color-text-faint)]">
        </div>
        @if ($show !== '')
            <input type="hidden" name="show" value="{{ $show }}">
        @endif
    </form>

    {{-- Ringkasan sekaligus filter. --}}
    <nav class="mb-3 grid grid-cols-3 gap-2" aria-label="Filter kasir">
        @foreach ([
            ['', $stats['total'], 'Total Kasir', 'text-[var(--color-text)]'],
            ['active', $stats['active'], 'Aktif', 'text-[var(--color-success)]'],
            ['inactive', $stats['inactive'], 'Nonaktif', 'text-[var(--color-text-muted)]'],
        ] as [$value, $count, $label, $tone])
            <a href="{{ route('cashiers.index', array_filter(['q' => $search, 'show' => $value])) }}"
               aria-current="{{ $show === $value ? 'true' : 'false' }}"
               @class([
                   'rounded-[var(--radius-md)] border px-2 py-2.5 text-center transition active:scale-[0.98]',
                   'border-[var(--color-primary-600)] bg-[var(--color-primary-50)]' => $show === $value,
                   'border-[var(--color-border)] bg-[var(--color-surface)]' => $show !== $value,
               ])>
                <span class="block text-lg font-bold tabular-nums {{ $tone }}">{{ $count }}</span>
                <span class="block text-xs text-[var(--color-text-muted)]">{{ $label }}</span>
            </a>
        @endforeach
    </nav>

    @if ($cashiers->isEmpty())
        <x-empty-state class="mt-3" :icon="$search !== '' || $show !== '' ? 'search' : 'users'" :title="$search !== '' || $show !== '' ? 'Kasir tidak ditemukan' : 'Belum ada kasir'" :text="$search !== '' || $show !== '' ? 'Coba kata kunci atau filter lain.' : 'Tambahkan kasir agar bisa login dan melayani transaksi.'" />
    @else
        <ul class="flex flex-col gap-2.5">
            @foreach ($cashiers as $cashier)
                @php $isSelf = $cashier->is($currentUser); @endphp
                <li class="flex items-center rounded-[var(--radius-lg)] border border-[var(--color-border)] shadow-[var(--shadow-card)] bg-[var(--color-surface)] pr-3">
                    {{-- Ketuk kartu untuk edit; Hapus ada di dalam form. --}}
                    <button type="button"
                        class="flex min-w-0 flex-1 items-start gap-3 rounded-[var(--radius-lg)] p-3 text-left focus-visible:outline-2 focus-visible:outline-[var(--color-primary-500)] active:scale-[0.99]"
                        aria-label="Edit {{ $cashier->name }}"
                        data-cashier-modal-open="edit"
                        data-cashier-id="{{ $cashier->id }}"
                        data-cashier-name="{{ $cashier->name }}"
                        data-cashier-email="{{ $cashier->email }}"
                        data-cashier-phone="{{ $cashier->phone }}"
                        data-cashier-role="{{ $cashier->isOwner() ? 'Owner' : 'Kasir' }}"
                        data-cashier-active="{{ $cashier->is_active ? '1' : '0' }}"
                        data-cashier-self="{{ $isSelf ? '1' : '0' }}"
                        data-cashier-action="{{ route('cashiers.update', $cashier) }}"
                        data-cashier-delete-url="{{ route('cashiers.destroy', $cashier) }}">
                        <span class="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-[var(--color-primary-50)] text-sm font-semibold text-[var(--color-primary-600)]">{{ mb_strtoupper(mb_substr($cashier->name, 0, 2)) }}</span>
                        <span class="min-w-0 flex-1">
                            <span class="flex flex-wrap items-center gap-1.5">
                                <span class="text-sm font-semibold leading-snug">{{ $cashier->name }}</span>
                                @if ($cashier->isOwner())
                                    <span class="rounded-[var(--radius-pill)] px-2 py-0.5 text-[11px] font-semibold leading-4 bg-[var(--color-primary-50)] text-[var(--color-primary-700)]">Owner</span>
                                @endif
                            </span>
                            <span class="mt-0.5 block text-xs text-[var(--color-text-muted)] [overflow-wrap:anywhere]">{{ $cashier->email }}</span>
                            @if ($cashier->phone)
                                <span class="block text-xs text-[var(--color-text-muted)]">{{ $cashier->phone }}</span>
                            @endif
                        </span>
                    </button>

                    {{-- Akun sendiri tidak bisa dinonaktifkan, jadi tidak diberi toggle. --}}
                    @unless ($isSelf)
                        <form method="POST" action="{{ route('cashiers.toggle', $cashier) }}" class="shrink-0">
                            @csrf
                            <button type="submit" role="switch" aria-checked="{{ $cashier->is_active ? 'true' : 'false' }}" aria-label="Aktifkan {{ $cashier->name }}" class="flex min-h-11 w-14 flex-col items-center justify-center gap-1">
                                <span class="relative h-6 w-11 rounded-full transition {{ $cashier->is_active ? 'bg-[var(--color-primary-600)]' : 'bg-[var(--color-text-faint)]' }}">
                                    <span class="absolute top-0.5 h-5 w-5 rounded-full bg-white transition {{ $cashier->is_active ? 'left-[22px]' : 'left-0.5' }}"></span>
                                </span>
                                <span class="text-[11px] text-[var(--color-text-muted)]">{{ $cashier->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                            </button>
                        </form>
                    @endunless
                </li>
            @endforeach
        </ul>
    @endif

    {{-- Bottom sheet: Tambah / Edit Kasir --}}
    <div class="fixed inset-0 z-50 {{ $errors->any() ? '' : 'hidden' }}" data-cashier-modal>
        <div class="absolute inset-0 bg-[rgba(15,23,42,0.4)]" data-cashier-modal-close></div>

        <div class="absolute inset-x-0 bottom-0 mx-auto w-full max-w-3xl max-h-[92vh] overflow-y-auto rounded-t-[var(--radius-lg)] bg-[var(--color-surface)] px-4" role="dialog" aria-modal="true" aria-labelledby="cashier-modal-title">
            <div class="sticky top-0 z-10 -mx-4 mb-4 flex items-center justify-between border-b border-[var(--color-border)] bg-[var(--color-surface)] px-4 py-3">
                <h2 id="cashier-modal-title" class="text-base font-semibold" data-cashier-modal-title>{{ $editing ? 'Edit Kasir' : 'Tambah Kasir' }}</h2>
                <button type="button" class="grid h-11 w-11 place-items-center rounded-full bg-[var(--color-bg)] text-[var(--color-text-muted)]" aria-label="Tutup" data-cashier-modal-close>
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 6 12 12"/><path d="m18 6-12 12"/></svg>
                </button>
            </div>

            <form method="POST" action="{{ $editing ? route('cashiers.update', $editing) : route('cashiers.store') }}" class="flex flex-col gap-4" novalidate data-cashier-modal-form data-create-action="{{ route('cashiers.store') }}">
                @csrf
                <input type="hidden" name="_method" value="{{ $editing ? 'PUT' : 'POST' }}" data-cashier-modal-method>
                <input type="hidden" name="cashier_id" value="{{ $editing?->id }}">

                <p class="text-base font-semibold">Informasi Dasar</p>

                <div>
                    <label for="cashier-name" class="mb-1.5 block text-[13px] font-medium">Nama Lengkap <span class="text-[var(--color-danger)]">*</span></label>
                    <input id="cashier-name" name="name" type="text" value="{{ old('name') }}" required maxlength="120" class="h-12 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 text-sm outline-none focus:border-[var(--color-primary-500)] focus:ring-3 focus:ring-[var(--color-primary-100)]">
                    @error('name')
                        <p class="mt-1 text-xs text-[var(--color-danger)]">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="cashier-email" class="mb-1.5 block text-[13px] font-medium">Email <span class="text-[var(--color-danger)]">*</span></label>
                    <input id="cashier-email" name="email" type="email" value="{{ old('email') }}" required maxlength="160" class="h-12 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 text-sm outline-none focus:border-[var(--color-primary-500)] focus:ring-3 focus:ring-[var(--color-primary-100)]">
                    @error('email')
                        <p class="mt-1 text-xs text-[var(--color-danger)]">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="cashier-phone" class="mb-1.5 block text-[13px] font-medium">Nomor Telepon <span class="text-[var(--color-danger)]">*</span></label>
                    <input id="cashier-phone" name="phone" type="tel" value="{{ old('phone') }}" required maxlength="32" class="h-12 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 text-sm outline-none focus:border-[var(--color-primary-500)] focus:ring-3 focus:ring-[var(--color-primary-100)]">
                    @error('phone')
                        <p class="mt-1 text-xs text-[var(--color-danger)]">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="cashier-password" class="mb-1.5 block text-[13px] font-medium" data-cashier-password-label>Password @if ($editing) <span class="font-normal text-[var(--color-text-muted)]">(Opsional)</span> @else <span class="text-[var(--color-danger)]">*</span> @endif</label>
                    <div class="relative">
                        <input id="cashier-password" name="password" type="password" @required(! $editing) minlength="6" autocomplete="new-password" class="h-12 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] pl-3.5 pr-12 text-sm outline-none focus:border-[var(--color-primary-500)] focus:ring-3 focus:ring-[var(--color-primary-100)]">
                        <button type="button" class="absolute right-0.5 top-0.5 grid h-11 w-11 place-items-center rounded-[var(--radius-md)] text-[var(--color-text-muted)]" data-toggle-password="cashier-password" aria-label="Tampilkan password"></button>
                    </div>
                    @error('password')
                        <p class="mt-1 text-xs text-[var(--color-danger)]">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <p class="mb-1.5 text-[13px] font-medium">Role</p>
                    <div class="flex h-12 items-center justify-center rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-bg)] text-sm font-medium" data-cashier-role>{{ $editing?->isOwner() ? 'Owner' : 'Kasir' }}</div>
                </div>

                <div class="rounded-[var(--radius-md)] border border-[var(--color-border)]">
                    <input type="hidden" name="is_active" value="0">
                    <x-settings.toggle name="is_active" label="Kasir Aktif" desc="Nonaktifkan untuk memblokir login kasir" :checked="old('is_active', '1')" />
                </div>

                <button type="submit" form="cashier-delete-form" @class(['h-11 text-sm font-semibold text-[var(--color-danger)]', 'hidden' => ! $editing || (bool) $editing?->is(auth()->user())]) data-cashier-delete>
                    Hapus Kasir
                </button>

                <div class="sticky bottom-0 -mx-4 border-t border-[var(--color-border)] bg-[var(--color-surface)] px-4 pt-3 pb-[calc(env(safe-area-inset-bottom)+12px)]">
                <button type="submit" class="inline-flex h-12 w-full items-center justify-center rounded-[var(--radius-md)] bg-[var(--color-primary-600)] text-sm font-semibold text-white transition hover:bg-[var(--color-primary-700)] active:scale-[0.99]" data-cashier-modal-submit data-loading-text="Menyimpan...">
                    {{ $editing ? 'Perbarui' : 'Simpan' }}
                </button>
                </div>
            </form>

            <form id="cashier-delete-form" method="POST" action="{{ $editing ? route('cashiers.destroy', $editing) : '' }}"
                data-confirm="Akun kasir {{ $editing?->name }} akan dihapus. Tindakan ini tidak bisa dibatalkan."
                data-confirm-title="Hapus Kasir?"
                data-confirm-button="Hapus">
                @csrf
                @method('DELETE')
            </form>
        </div>
    </div>
@endsection
