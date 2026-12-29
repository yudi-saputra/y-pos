@extends('layouts.app')

@section('title', 'Kelola Pelanggan')
@section('activeTab', 'pengaturan')
@section('back', route('settings.index'))

@section('hide_header_extras', '1')

@section('header_actions')
    <button type="button" class="inline-flex h-10 items-center gap-1.5 rounded-[var(--radius-md)] bg-[var(--color-primary-600)] px-3.5 text-sm font-semibold text-white transition hover:bg-[var(--color-primary-700)] active:scale-[0.99]" data-customer-modal-open="create">
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14"/><path d="M5 12h14"/></svg>
        Tambah
    </button>
@endsection

@section('content')
    <x-settings.status />

    <div class="mb-3 flex gap-2">
        <form method="GET" action="{{ route('customers.index') }}" class="min-w-0 flex-1" role="search">
        <div class="flex h-12 items-center gap-2.5 rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 focus-within:border-[var(--color-primary-500)] focus-within:ring-3 focus-within:ring-[var(--color-primary-100)]">
            <svg class="h-5 w-5 shrink-0 text-[var(--color-text-faint)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            <input name="q" type="search" value="{{ $search }}" placeholder="Cari nama atau No HP..." aria-label="Cari pelanggan" class="h-full w-full bg-transparent text-sm outline-none placeholder:text-[var(--color-text-faint)]">
        </div>
        @if ($show !== '')
            <input type="hidden" name="show" value="{{ $show }}">
        @endif
    </form>
        <button type="button" class="grid h-12 w-12 shrink-0 place-items-center rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] text-[var(--color-primary-600)] transition hover:bg-[var(--color-bg)] active:scale-95" aria-label="Import dan export Excel" title="Import dan export Excel" data-excel-modal-open>
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 3H6a1 1 0 0 0-1 1v16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V8l-5-5Z"/><path d="M14 3v5h5"/><path d="m9 12 6 6"/><path d="m15 12-6 6"/></svg>
        </button>
    </div>

    {{-- Ringkasan sekaligus filter. --}}
    <nav class="mb-3 grid grid-cols-3 gap-2" aria-label="Filter pelanggan">
        @foreach ([
            ['', $stats['total'], 'Total Pelanggan', 'text-[var(--color-text)]'],
            ['active', $stats['active'], 'Aktif', 'text-[var(--color-success)]'],
            ['vip', $stats['vip'], 'VIP', 'text-[var(--color-primary-600)]'],
        ] as [$value, $count, $label, $tone])
            <a href="{{ route('customers.index', array_filter(['q' => $search, 'show' => $value])) }}"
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

    @if ($customers->isEmpty())
        <x-empty-state class="mt-3" :icon="$search !== '' || $show !== '' ? 'search' : 'users'" :title="$search !== '' || $show !== '' ? 'Pelanggan tidak ditemukan' : 'Belum ada pelanggan'" :text="$search !== '' || $show !== '' ? 'Coba kata kunci atau filter lain.' : 'Tambahkan pelanggan agar bisa dipilih saat checkout.'" />
    @else
        <ul class="flex flex-col gap-2.5">
            @foreach ($customers as $customer)
                <li class="flex rounded-[var(--radius-lg)] border border-[var(--color-border)] shadow-[var(--shadow-card)] {{ $customer->is_active ? 'bg-[var(--color-surface)]' : 'bg-[var(--color-bg)]' }}">
                    {{-- Ketuk kartu untuk edit; Hapus ada di dalam form. --}}
                    <button type="button"
                        class="flex min-w-0 flex-1 items-start gap-3 rounded-[var(--radius-lg)] p-3 text-left focus-visible:outline-2 focus-visible:outline-[var(--color-primary-500)] active:scale-[0.99]"
                        aria-label="Edit {{ $customer->name }}"
                        data-customer-modal-open="edit"
                        data-customer-id="{{ $customer->id }}"
                        data-customer-name="{{ $customer->name }}"
                        data-customer-phone="{{ $customer->phone }}"
                        data-customer-email="{{ $customer->email }}"
                        data-customer-address="{{ $customer->address }}"
                        data-customer-city="{{ $customer->city }}"
                        data-customer-birth-date="{{ $customer->birth_date?->format('Y-m-d') }}"
                        data-customer-gender="{{ $customer->gender }}"
                        data-customer-type="{{ $customer->type }}"
                        data-customer-notes="{{ $customer->notes }}"
                        data-customer-active="{{ $customer->is_active ? '1' : '0' }}"
                        data-customer-action="{{ route('customers.update', $customer) }}"
                        data-customer-delete-url="{{ route('customers.destroy', $customer) }}">
                        <span class="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-[var(--color-primary-50)] text-sm font-semibold text-[var(--color-primary-600)]">{{ mb_strtoupper(mb_substr($customer->name, 0, 2)) }}</span>
                        <span class="min-w-0 flex-1">
                            <span class="flex flex-wrap items-center gap-1.5">
                                <span class="text-sm font-semibold leading-snug">{{ $customer->name }}</span>
                                @if ($customer->type !== \App\Models\Customer::TYPE_REGULER)
                                    <span class="rounded-[var(--radius-pill)] px-2 py-0.5 text-[11px] font-semibold leading-4 bg-[var(--color-primary-50)] text-[var(--color-primary-700)]">{{ $customer->typeLabel() }}</span>
                                @endif
                                @unless ($customer->is_active)
                                    <span class="rounded-[var(--radius-pill)] px-2 py-0.5 text-[11px] font-semibold leading-4 bg-[var(--color-border)] text-[var(--color-text-muted)]">Nonaktif</span>
                                @endunless
                            </span>
                            <span class="mt-0.5 block text-xs text-[var(--color-text-muted)] [overflow-wrap:anywhere]">{{ $customer->phone }}{{ $customer->email ? ', '.$customer->email : '' }}</span>
                            @if ($customer->city)
                                <span class="block text-xs text-[var(--color-text-muted)]">{{ $customer->city }}</span>
                            @endif
                        </span>
                    </button>
                </li>
            @endforeach
        </ul>

        @if ($customers->hasPages())
            <nav class="mt-4 flex items-center justify-between gap-3" aria-label="Navigasi pelanggan">
                @if ($customers->onFirstPage())
                    <span class="inline-flex h-11 items-center rounded-[var(--radius-md)] bg-[var(--color-surface)] px-3.5 text-sm font-medium text-[var(--color-text-faint)] ring-1 ring-[var(--color-border)]" aria-disabled="true">Sebelumnya</span>
                @else
                    <a href="{{ $customers->previousPageUrl() }}" class="inline-flex h-11 items-center rounded-[var(--radius-md)] bg-[var(--color-surface)] px-3.5 text-sm font-medium text-[var(--color-text)] ring-1 ring-[var(--color-border)]" rel="prev">Sebelumnya</a>
                @endif
                <span class="text-xs text-[var(--color-text-muted)]">{{ $customers->firstItem() }}–{{ $customers->lastItem() }} dari {{ $customers->total() }}</span>
                @if ($customers->hasMorePages())
                    <a href="{{ $customers->nextPageUrl() }}" class="inline-flex h-11 items-center rounded-[var(--radius-md)] bg-[var(--color-surface)] px-3.5 text-sm font-medium text-[var(--color-text)] ring-1 ring-[var(--color-border)]" rel="next">Berikutnya</a>
                @else
                    <span class="inline-flex h-11 items-center rounded-[var(--radius-md)] bg-[var(--color-surface)] px-3.5 text-sm font-medium text-[var(--color-text-faint)] ring-1 ring-[var(--color-border)]" aria-disabled="true">Berikutnya</span>
                @endif
            </nav>
        @endif
    @endif

    {{-- Panel Import dan Export Excel --}}
    <div @class(['fixed inset-0 z-50', 'hidden' => ! $errors->has('file')]) data-excel-modal>
        <div class="absolute inset-0 bg-[rgba(15,23,42,0.4)]" data-excel-modal-close></div>

        <div class="absolute inset-x-0 bottom-0 mx-auto max-h-[92vh] w-full max-w-3xl overflow-y-auto rounded-t-[var(--radius-lg)] bg-[var(--color-surface)] px-4 pb-[calc(env(safe-area-inset-bottom)+16px)]" role="dialog" aria-modal="true" aria-labelledby="excel-modal-title">
            <div class="sticky top-0 z-10 -mx-4 mb-4 flex items-center justify-between border-b border-[var(--color-border)] bg-[var(--color-surface)] px-4 py-3">
                <h2 id="excel-modal-title" class="text-base font-semibold">Import dan Export</h2>
                <button type="button" class="grid h-11 w-11 place-items-center rounded-full bg-[var(--color-bg)] text-[var(--color-text-muted)]" aria-label="Tutup" data-excel-modal-close>
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 6 12 12"/><path d="m18 6-12 12"/></svg>
                </button>
            </div>

            <h3 class="text-sm font-semibold">Export</h3>
            <p class="mt-0.5 text-xs text-[var(--color-text-muted)]">{{ $stats['total'] }} pelanggan dalam satu file Excel.</p>
            <a href="{{ route('customers.export') }}" download class="mt-2.5 flex h-12 items-center justify-center gap-2 rounded-[var(--radius-md)] bg-[var(--color-primary-50)] text-sm font-semibold text-[var(--color-primary-700)]">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4v11"/><path d="m8 11 4 4 4-4"/><path d="M5 20h14"/></svg>
                Unduh Data Pelanggan
            </a>

            <form method="POST" action="{{ route('customers.import') }}" enctype="multipart/form-data" class="mt-5 flex flex-col gap-4 border-t border-[var(--color-border)] pt-5" data-excel-import>
                @csrf
                <h3 class="text-sm font-semibold">Import</h3>

                <div class="flex gap-3">
                    <span class="grid h-6 w-6 shrink-0 place-items-center rounded-full bg-[var(--color-primary-50)] text-xs font-bold text-[var(--color-primary-700)]" aria-hidden="true">1</span>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm">Isi data di template.</p>
                        <a href="{{ route('customers.template') }}" download class="mt-1 inline-flex min-h-11 items-center gap-1.5 text-sm font-semibold text-[var(--color-primary-600)]">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4v11"/><path d="m8 11 4 4 4-4"/><path d="M5 20h14"/></svg>
                            Unduh Template
                        </a>
                    </div>
                </div>

                <div class="flex gap-3">
                    <span class="grid h-6 w-6 shrink-0 place-items-center rounded-full bg-[var(--color-primary-50)] text-xs font-bold text-[var(--color-primary-700)]" aria-hidden="true">2</span>
                    <div class="min-w-0 flex-1">
                        <p class="mb-2 text-sm">Pilih file yang sudah diisi.</p>
                        <label class="flex min-h-16 cursor-pointer flex-col items-center justify-center rounded-[var(--radius-md)] border border-dashed border-[var(--color-border)] px-3 py-3 text-center has-[:focus-visible]:ring-3 has-[:focus-visible]:ring-[var(--color-primary-200)]">
                            <span class="text-sm font-semibold text-[var(--color-primary-700)] [overflow-wrap:anywhere]" data-excel-file-name>Pilih File</span>
                            <span class="mt-0.5 text-xs text-[var(--color-text-muted)]">.xlsx, .xls, atau .csv. Maksimal 1000 baris.</span>
                            <input name="file" type="file" accept=".xlsx,.xls,.csv" class="sr-only" data-excel-file>
                        </label>
                        @error('file')
                            <p class="mt-1 text-xs text-[var(--color-danger)]" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <button type="submit" class="inline-flex h-12 w-full items-center justify-center rounded-[var(--radius-md)] bg-[var(--color-primary-600)] text-sm font-semibold text-white disabled:opacity-50" disabled data-excel-submit data-loading-text="Mengimpor...">
                    Import Pelanggan
                </button>
            </form>
        </div>
    </div>

    {{-- Bottom sheet: Tambah / Edit Pelanggan --}}
    <div class="fixed inset-0 z-50 {{ $errors->any() && ! $errors->has('file') ? '' : 'hidden' }}" data-customer-modal>
        <div class="absolute inset-0 bg-[rgba(15,23,42,0.4)]" data-customer-modal-close></div>

        <div class="absolute inset-x-0 bottom-0 mx-auto w-full max-w-3xl max-h-[92vh] overflow-y-auto rounded-t-[var(--radius-lg)] bg-[var(--color-surface)] px-4" role="dialog" aria-modal="true" aria-labelledby="customer-modal-title">
            <div class="sticky top-0 z-10 -mx-4 mb-4 flex items-center justify-between border-b border-[var(--color-border)] bg-[var(--color-surface)] px-4 py-3">
                <h2 id="customer-modal-title" class="text-base font-semibold" data-customer-modal-title>{{ $editing ? 'Edit Pelanggan' : 'Tambah Pelanggan' }}</h2>
                <button type="button" class="grid h-11 w-11 place-items-center rounded-full bg-[var(--color-bg)] text-[var(--color-text-muted)]" aria-label="Tutup" data-customer-modal-close>
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 6 12 12"/><path d="m18 6-12 12"/></svg>
                </button>
            </div>

            <form method="POST" action="{{ $editing ? route('customers.update', $editing) : route('customers.store') }}" class="flex flex-col gap-4" novalidate data-customer-modal-form data-create-action="{{ route('customers.store') }}">
                @csrf
                <input type="hidden" name="_method" value="{{ $editing ? 'PUT' : 'POST' }}" data-customer-modal-method>
                <input type="hidden" name="customer_id" value="{{ $editing?->id }}">

                <div>
                    <label for="customer-name" class="mb-1.5 block text-[13px] font-medium">Nama Lengkap <span class="text-[var(--color-danger)]">*</span></label>
                    <input id="customer-name" name="name" type="text" value="{{ old('name') }}" required maxlength="140" class="h-12 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 text-sm outline-none focus:border-[var(--color-primary-500)] focus:ring-3 focus:ring-[var(--color-primary-100)]">
                    @error('name')
                        <p class="mt-1 text-xs text-[var(--color-danger)]">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="customer-phone" class="mb-1.5 block text-[13px] font-medium">No HP / WhatsApp <span class="text-[var(--color-danger)]">*</span></label>
                    <input id="customer-phone" name="phone" type="tel" value="{{ old('phone') }}" required maxlength="32" class="h-12 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 text-sm outline-none focus:border-[var(--color-primary-500)] focus:ring-3 focus:ring-[var(--color-primary-100)]">
                    @error('phone')
                        <p class="mt-1 text-xs text-[var(--color-danger)]">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <p class="mb-1.5 text-[13px] font-medium">Tipe Pelanggan</p>
                    <div class="grid grid-cols-3 gap-2" role="radiogroup" aria-label="Tipe pelanggan">
                        @foreach ($types as $value => $label)
                            <label class="cursor-pointer rounded-[var(--radius-md)] border border-[var(--color-border)] px-2 py-2.5 text-center text-sm font-medium text-[var(--color-text)] has-[:focus-visible]:ring-3 has-[:focus-visible]:ring-[var(--color-primary-200)] has-[:checked]:border-[var(--color-primary-600)] has-[:checked]:bg-[var(--color-primary-600)] has-[:checked]:text-white">
                                <input type="radio" name="type" value="{{ $value }}" class="sr-only" @checked(old('type', 'reguler') === $value)>
                                {{ $label }}
                            </label>
                        @endforeach
                    </div>
                    @error('type')
                        <p class="mt-1 text-xs text-[var(--color-danger)]">{{ $message }}</p>
                    @enderror
                </div>

                <details class="group rounded-[var(--radius-md)] border border-[var(--color-border)]" data-customer-extra
                    @if ($errors->hasAny(['email', 'address', 'city', 'birth_date', 'gender', 'notes']) || ($editing && ($editing->email || $editing->address || $editing->city || $editing->birth_date || $editing->gender || $editing->notes))) open @endif>
                    <summary class="flex min-h-14 cursor-pointer list-none items-center justify-between gap-3 px-3.5 py-3 [&::-webkit-details-marker]:hidden">
                        <span class="min-w-0">
                            <span class="block text-sm font-medium">Data tambahan</span>
                            <span class="mt-0.5 block text-xs text-[var(--color-text-muted)]">Email, alamat, tanggal lahir, catatan</span>
                        </span>
                        <svg class="h-5 w-5 shrink-0 text-[var(--color-text-muted)] transition group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </summary>
                    <div class="flex flex-col gap-4 border-t border-[var(--color-border)] p-3.5">
                    <div>
                        <label for="customer-email" class="mb-1.5 block text-[13px] font-medium">Email</label>
                        <input id="customer-email" name="email" type="email" value="{{ old('email') }}" maxlength="160" class="h-12 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 text-sm outline-none focus:border-[var(--color-primary-500)] focus:ring-3 focus:ring-[var(--color-primary-100)]">
                        @error('email')
                            <p class="mt-1 text-xs text-[var(--color-danger)]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="customer-address" class="mb-1.5 block text-[13px] font-medium">Alamat</label>
                        <textarea id="customer-address" name="address" rows="2" maxlength="1000" class="w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 py-3 text-sm outline-none focus:border-[var(--color-primary-500)] focus:ring-3 focus:ring-[var(--color-primary-100)]">{{ old('address') }}</textarea>
                        @error('address')
                            <p class="mt-1 text-xs text-[var(--color-danger)]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="customer-city" class="mb-1.5 block text-[13px] font-medium">Kota</label>
                        <input id="customer-city" name="city" type="text" value="{{ old('city') }}" maxlength="100" class="h-12 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 text-sm outline-none focus:border-[var(--color-primary-500)] focus:ring-3 focus:ring-[var(--color-primary-100)]">
                        @error('city')
                            <p class="mt-1 text-xs text-[var(--color-danger)]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid grid-cols-1 gap-4 min-[400px]:grid-cols-2 min-[400px]:gap-3">
                        <div class="min-w-0">
                            <label for="customer-birth-date" class="mb-1.5 block text-[13px] font-medium">Tanggal Lahir</label>
                            <input id="customer-birth-date" name="birth_date" type="date" value="{{ old('birth_date') }}" class="h-12 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 text-sm outline-none focus:border-[var(--color-primary-500)] focus:ring-3 focus:ring-[var(--color-primary-100)]">
                            @error('birth_date')
                                <p class="mt-1 text-xs text-[var(--color-danger)]">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="min-w-0">
                            <label for="customer-gender" class="mb-1.5 block text-[13px] font-medium">Jenis Kelamin</label>
                            <select id="customer-gender" name="gender" class="h-12 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] pl-3 pr-10 text-sm outline-none focus:border-[var(--color-primary-500)] focus:ring-3 focus:ring-[var(--color-primary-100)]">
                                <option value="">Pilih</option>
                                @foreach ($genders as $value => $label)
                                    <option value="{{ $value }}" @selected(old('gender') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('gender')
                                <p class="mt-1 text-xs text-[var(--color-danger)]">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label for="customer-notes" class="mb-1.5 block text-[13px] font-medium">Catatan</label>
                        <textarea id="customer-notes" name="notes" rows="2" maxlength="1000" class="w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 py-3 text-sm outline-none focus:border-[var(--color-primary-500)] focus:ring-3 focus:ring-[var(--color-primary-100)]">{{ old('notes') }}</textarea>
                        @error('notes')
                            <p class="mt-1 text-xs text-[var(--color-danger)]">{{ $message }}</p>
                        @enderror
                    </div>
                    </div>
                </details>

                <div class="rounded-[var(--radius-md)] border border-[var(--color-border)]">
                    <input type="hidden" name="is_active" value="0">
                    <x-settings.toggle name="is_active" label="Pelanggan Aktif" desc="Nonaktifkan untuk menyembunyikan dari pilihan checkout" :checked="old('is_active', '1')" />
                </div>

                <button type="submit" form="customer-delete-form" @class(['h-11 text-sm font-semibold text-[var(--color-danger)]', 'hidden' => ! $editing || false]) data-customer-delete>
                    Hapus Pelanggan
                </button>

                <div class="sticky bottom-0 -mx-4 border-t border-[var(--color-border)] bg-[var(--color-surface)] px-4 pt-3 pb-[calc(env(safe-area-inset-bottom)+12px)]">
                <button type="submit" class="inline-flex h-12 w-full items-center justify-center rounded-[var(--radius-md)] bg-[var(--color-primary-600)] text-sm font-semibold text-white transition hover:bg-[var(--color-primary-700)] active:scale-[0.99]" data-customer-modal-submit data-loading-text="Menyimpan...">
                    {{ $editing ? 'Perbarui' : 'Simpan' }}
                </button>
                </div>
            </form>

            <form id="customer-delete-form" method="POST" action="{{ $editing ? route('customers.destroy', $editing) : '' }}"
                data-confirm="Pelanggan {{ $editing?->name }} akan dihapus. Tindakan ini tidak bisa dibatalkan."
                data-confirm-title="Hapus Pelanggan?"
                data-confirm-button="Hapus">
                @csrf
                @method('DELETE')
            </form>
        </div>
    </div>
@endsection
