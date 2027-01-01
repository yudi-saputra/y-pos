@extends('layouts.app')

@section('title', 'Pengaturan')
@section('activeTab', 'pengaturan')
@section('back', route('pos.index'))
{{-- Tanpa avatar: tombol Keluar ada di tab Aplikasi. --}}
@section('hide_header_extras', '1')

@section('content')
    {{-- Segmented tab: Kelola / Bisnis / Aplikasi --}}
    <div class="mb-4 grid grid-cols-3 gap-1 rounded-[var(--radius-md)] bg-[var(--color-border)]/40 p-1">
        @foreach ($tabs as $key => $label)
            <a href="{{ route('settings.index', ['tab' => $key]) }}"
               @class([
                   'rounded-[var(--radius-sm)] py-2.5 text-center text-sm font-medium transition focus-visible:outline-2 focus-visible:outline-[var(--color-primary-500)]',
                   'bg-[var(--color-primary-600)] text-white' => $tab === $key,
                   'text-[var(--color-text-muted)]' => $tab !== $key,
               ])
               aria-current="{{ $tab === $key ? 'page' : 'false' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    <x-settings.status />

    {{-- Kartu Sinkronisasi Cloud: seluruh kartu bisa diketuk untuk sync manual. --}}
    <button type="button" class="mb-4 flex w-full items-center gap-3 rounded-[var(--radius-lg)] border border-[var(--color-primary-200)] bg-[var(--color-primary-50)] px-3.5 py-3 text-left active:scale-[0.99]" data-sync-trigger>
        <span class="min-w-0 flex-1">
            <span class="block text-sm font-semibold text-[var(--color-primary-700)]">Sinkronisasi Cloud</span>
            <span class="mt-0.5 block text-xs text-[var(--color-primary-700)]">Terakhir: <span data-sync-last>-</span></span>
            <span class="block text-xs text-[var(--color-primary-700)]" data-sync-queue>0 antrean</span>
        </span>
        <span class="inline-flex h-10 shrink-0 items-center rounded-[var(--radius-md)] bg-[var(--color-primary-600)] px-3.5 text-xs font-semibold text-white">Sinkronkan</span>
    </button>

    {{-- Muncul hanya bila ada operasi yang gagal permanen setelah retry backoff. --}}
    <button type="button" class="mb-4 hidden w-full items-center justify-between gap-3 rounded-[var(--radius-lg)] border border-[var(--color-danger)] bg-[var(--color-danger-bg)] px-3.5 py-3 text-left active:scale-[0.99]" data-sync-retry>
        <span class="min-w-0">
            <span class="block text-sm font-semibold text-[var(--color-danger)]">Sebagian data gagal terkirim</span>
            <span class="mt-0.5 block text-xs text-[var(--color-danger)]">Ketuk untuk mencoba mengirim ulang &gt;</span>
        </span>
        <svg class="h-5 w-5 shrink-0 text-[var(--color-danger)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 0 1 15.5-6.3"/><path d="M21 12a9 9 0 0 1-15.5 6.3"/><path d="M21 4v5h-5"/><path d="M3 20v-5h5"/></svg>
    </button>

    @if ($tab === 'kelola')
        <div class="flex flex-col gap-5">
            @foreach ($menuGroups as $group => $items)
                <section aria-labelledby="menu-group-{{ $loop->index }}">
                    <h2 id="menu-group-{{ $loop->index }}" class="mb-2 px-1 text-[13px] font-semibold text-[var(--color-text-muted)]">{{ $group }}</h2>
                    <div class="overflow-hidden rounded-[var(--radius-lg)] border border-[var(--color-border)] bg-[var(--color-surface)] shadow-[var(--shadow-card)]">
                    @foreach ($items as $item)
                        @if ($item['route'])
                            <a href="{{ route($item['route']) }}"
                               class="flex items-center gap-3 border-b border-[var(--color-border)] px-3.5 py-3.5 last:border-b-0 hover:bg-[var(--color-bg)] focus-visible:bg-[var(--color-primary-50)] active:bg-[var(--color-bg)]">
                                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-[var(--color-primary-50)] text-[var(--color-primary-600)]">
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $item['icon'] !!}</svg>
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-sm font-semibold">{{ $item['label'] }}</span>
                                    <span class="mt-0.5 block text-xs text-[var(--color-text-muted)]">{{ $item['desc'] }}</span>
                                </span>
                                <svg class="h-5 w-5 shrink-0 text-[var(--color-text-faint)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
                            </a>
                        @else
                            <div class="flex items-center gap-3 border-b border-[var(--color-border)] px-3.5 py-3.5 last:border-b-0 opacity-60" aria-disabled="true">
                                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-[var(--color-border)]/50 text-[var(--color-text-muted)]">
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $item['icon'] !!}</svg>
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-sm font-semibold">{{ $item['label'] }}</span>
                                    <span class="mt-0.5 block text-xs text-[var(--color-text-muted)]">{{ $item['desc'] }}</span>
                                </span>
                                <span class="shrink-0 rounded-[var(--radius-pill)] bg-[var(--color-bg)] px-2 py-0.5 text-[11px] font-medium text-[var(--color-text-muted)]">Segera Hadir</span>
                            </div>
                        @endif
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>
    @elseif ($tab === 'bisnis')
        <form method="POST" action="{{ route('settings.business.update') }}" class="flex flex-col gap-4" novalidate>
            @csrf
            @method('PUT')

            <p class="text-xs leading-relaxed text-[var(--color-text-muted)]">Nama, alamat, dan telepon dicetak di bagian atas struk.</p>

            <div>
                <label for="business-name" class="mb-1.5 block text-[13px] font-medium">Nama Bisnis <span class="text-[var(--color-danger)]">*</span></label>
                <input id="business-name" name="name" type="text" value="{{ old('name', $business?->name) }}" required maxlength="160" class="h-12 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 text-sm outline-none focus:border-[var(--color-primary-500)] focus:ring-3 focus:ring-[var(--color-primary-100)]">
                @error('name')
                    <p class="mt-1 text-xs text-[var(--color-danger)]">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="business-address" class="mb-1.5 block text-[13px] font-medium">Alamat</label>
                <textarea id="business-address" name="address" rows="2" maxlength="1000" class="w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 py-3 text-sm outline-none focus:border-[var(--color-primary-500)] focus:ring-3 focus:ring-[var(--color-primary-100)]">{{ old('address', $business?->address) }}</textarea>
                @error('address')
                    <p class="mt-1 text-xs text-[var(--color-danger)]">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="business-phone" class="mb-1.5 block text-[13px] font-medium">Telepon</label>
                <input id="business-phone" name="phone" type="tel" value="{{ old('phone', $business?->phone) }}" maxlength="32" class="h-12 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 text-sm outline-none focus:border-[var(--color-primary-500)] focus:ring-3 focus:ring-[var(--color-primary-100)]">
                @error('phone')
                    <p class="mt-1 text-xs text-[var(--color-danger)]">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="business-email" class="mb-1.5 block text-[13px] font-medium">Email</label>
                <input id="business-email" name="email" type="email" value="{{ old('email', $business?->email) }}" maxlength="160" class="h-12 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 text-sm outline-none focus:border-[var(--color-primary-500)] focus:ring-3 focus:ring-[var(--color-primary-100)]">
                @error('email')
                    <p class="mt-1 text-xs text-[var(--color-danger)]">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" class="mt-2 inline-flex h-12 w-full items-center justify-center rounded-[var(--radius-md)] bg-[var(--color-primary-600)] text-sm font-semibold text-white transition hover:bg-[var(--color-primary-700)] active:scale-[0.99]" data-loading-text="Menyimpan...">
                Simpan Data Bisnis
            </button>
        </form>
    @else
        @php
            $user = auth()->user();
            $initials = collect(preg_split('/\s+/', trim((string) $user->name)))->filter()->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('') ?: 'YP';
            $heading = 'mb-2 px-1 text-[13px] font-semibold text-[var(--color-text-muted)]';
            $card = 'overflow-hidden rounded-[var(--radius-lg)] border border-[var(--color-border)] bg-[var(--color-surface)] shadow-[var(--shadow-card)]';
        @endphp

        <div class="flex flex-col gap-5">
            <section aria-labelledby="app-account">
                <h2 id="app-account" class="{{ $heading }}">Akun</h2>
                <div class="{{ $card }} divide-y divide-[var(--color-border)]">
                    <div class="flex items-center gap-3 px-3.5 py-3.5">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-[var(--color-primary-600)] text-xs font-semibold text-white" aria-hidden="true">{{ $initials }}</span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-sm font-semibold">{{ $user->name }}</span>
                            <span class="mt-0.5 block truncate text-xs text-[var(--color-text-muted)]">{{ $user->email }}</span>
                        </span>
                        <span class="shrink-0 rounded-[var(--radius-pill)] bg-[var(--color-primary-50)] px-2.5 py-0.5 text-[11px] font-medium text-[var(--color-primary-700)]">{{ $user->isOwner() ? 'Pemilik' : 'Kasir' }}</span>
                    </div>
                    <button type="button" class="flex min-h-14 w-full items-center gap-3 px-3.5 text-left text-sm font-semibold hover:bg-[var(--color-bg)] active:bg-[var(--color-bg)]" data-logout-modal-open>
                        <span class="grid h-10 w-10 shrink-0 place-items-center text-[var(--color-text-muted)]">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/></svg>
                        </span>
                        Keluar
                    </button>
                </div>
            </section>

            <section aria-labelledby="app-device">
                <h2 id="app-device" class="{{ $heading }}">Keamanan</h2>
                <a href="{{ route('devices.index') }}" class="{{ $card }} flex items-center gap-3 px-3.5 py-3.5 hover:bg-[var(--color-bg)] active:bg-[var(--color-bg)]">
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-[var(--color-primary-50)] text-[var(--color-primary-600)]">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11Z"/><circle cx="12" cy="10" r="2.5"/></svg>
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-sm font-semibold">Perangkat dan Lokasi</span>
                        <span class="mt-0.5 block text-xs text-[var(--color-text-muted)]">Siapa membuka aplikasi, di mana, pakai apa</span>
                    </span>
                    <svg class="h-5 w-5 shrink-0 text-[var(--color-text-faint)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
                </a>
            </section>

            <section aria-labelledby="app-about">
                <h2 id="app-about" class="{{ $heading }}">Tentang</h2>
                <dl class="{{ $card }} flex min-h-14 items-center justify-between gap-3 px-3.5 text-sm">
                    <dt class="font-medium">Versi Aplikasi</dt>
                    <dd class="text-[var(--color-text-muted)]">Y-POS 1.0.0</dd>
                </dl>
            </section>

            {{-- Aksi permanen dipisah di kartu sendiri supaya tidak salah ketuk. --}}
            <section class="mt-4" aria-labelledby="danger-zone-title">
                <h2 id="danger-zone-title" class="{{ $heading }}">Hapus data</h2>
                <button type="button" class="flex w-full items-center gap-3 rounded-[var(--radius-lg)] border border-[var(--color-danger-bg)] bg-[var(--color-surface)] px-3.5 py-3.5 text-left hover:bg-[var(--color-danger-bg)] active:scale-[0.99]" data-delete-account-modal-open>
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-[var(--color-danger-bg)] text-[var(--color-danger)]">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16"/><path d="M9 7V5h6v2"/><path d="M6 7l1 13h10l1-13"/><path d="M10 11v6"/><path d="M14 11v6"/></svg>
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-sm font-semibold text-[var(--color-danger)]">Hapus Akun</span>
                        <span class="mt-0.5 block text-xs text-[var(--color-text-muted)]">Semua data toko ikut terhapus permanen</span>
                    </span>
                    <svg class="h-5 w-5 shrink-0 text-[var(--color-text-faint)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
                </button>
            </section>
        </div>

        {{-- Modal konfirmasi keluar --}}
        <div class="fixed inset-0 z-50 hidden items-center justify-center px-4" data-logout-modal>
            <div class="absolute inset-0 bg-[rgba(15,23,42,0.4)]" data-logout-modal-close></div>

            <div class="relative w-full max-w-sm rounded-[var(--radius-lg)] bg-[var(--color-surface)] p-5 text-center" role="dialog" aria-modal="true" aria-labelledby="logout-modal-title">
                <span class="mx-auto grid h-16 w-16 place-items-center rounded-full bg-[var(--color-danger-bg)] text-[var(--color-danger)]">
                    <svg class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/></svg>
                </span>

                <h2 id="logout-modal-title" class="mt-4 text-lg font-bold">Keluar dari Akun?</h2>
                <p class="mt-2 text-sm leading-relaxed text-[var(--color-text-muted)]">
                    Anda akan keluar dari sesi saat ini. Pastikan data sudah dibackup atau disinkronkan sebelum keluar.
                </p>

                <div class="mt-5 flex gap-2.5">
                    <button type="button" class="inline-flex h-12 flex-1 items-center justify-center rounded-[var(--radius-md)] bg-[var(--color-surface)] text-sm font-semibold text-[var(--color-text)] ring-1 ring-[var(--color-border)]" data-logout-modal-close>
                        Batal
                    </button>

                    <form method="POST" action="{{ route('logout') }}" class="flex-1">
                        @csrf
                        <button type="submit" class="inline-flex h-12 w-full items-center justify-center rounded-[var(--radius-md)] bg-[var(--color-danger)] text-sm font-semibold text-white" data-loading-text="Keluar...">
                            Keluar
                        </button>
                    </form>
                </div>
            </div>
        </div>

        {{-- Modal konfirmasi hapus akun --}}
        <div @class([
            'fixed inset-0 z-50 items-center justify-center px-4',
            'hidden' => ! $errors->hasAny(['password', 'confirm_text']),
            'flex' => $errors->hasAny(['password', 'confirm_text']),
        ]) data-delete-account-modal>
            <div class="absolute inset-0 bg-[rgba(15,23,42,0.4)]" data-delete-account-modal-close></div>

            <div class="relative w-full max-w-sm max-h-[90vh] overflow-y-auto rounded-[var(--radius-lg)] bg-[var(--color-surface)] p-5 text-center" role="dialog" aria-modal="true" aria-labelledby="delete-account-modal-title">
                <span class="mx-auto grid h-16 w-16 place-items-center rounded-full bg-[var(--color-danger-bg)] text-[var(--color-danger)]">
                    <svg class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16"/><path d="M9 7V5h6v2"/><path d="M6 7l1 13h10l1-13"/><path d="M10 11v6"/><path d="M14 11v6"/></svg>
                </span>

                <h2 id="delete-account-modal-title" class="mt-4 text-lg font-bold">Hapus Akun Permanen?</h2>
                <p class="mt-2 text-sm leading-relaxed text-[var(--color-text-muted)]">
                    Akun beserta seluruh data cloud (produk, kategori, transaksi, pengeluaran, pelanggan, kasir, dan pengaturan) akan dihapus permanen dan tidak bisa dikembalikan. Data di perangkat ini juga akan dihapus.
                </p>

                <form method="POST" action="{{ route('settings.account.destroy') }}" class="mt-4 flex flex-col gap-3 text-left" novalidate>
                    @csrf
                    @method('DELETE')

                    <p class="text-sm">Masukkan password akun Anda untuk konfirmasi:</p>

                    <div class="relative">
                        <input id="delete-password" name="password" type="password" placeholder="Password" required autocomplete="current-password" class="h-12 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 pr-11 text-sm outline-none placeholder:text-[var(--color-text-faint)] focus:border-[var(--color-primary-500)] focus:ring-3 focus:ring-[var(--color-primary-100)]">
                        <button type="button" class="absolute right-1 top-1 grid h-10 w-10 place-items-center text-[var(--color-text-muted)]" data-toggle-password="delete-password" aria-label="Tampilkan password">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                    @error('password')
                        <p class="text-xs text-[var(--color-danger)]">{{ $message }}</p>
                    @enderror

                    <div>
                        <label for="delete-confirm" class="mb-1.5 block text-xs text-[var(--color-text-muted)]">Ketik <span class="font-mono font-semibold text-[var(--color-text)]">HAPUS</span> untuk konfirmasi</label>
                        <input id="delete-confirm" name="confirm_text" type="text" required autocomplete="off" class="h-12 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 text-sm outline-none focus:border-[var(--color-primary-500)] focus:ring-3 focus:ring-[var(--color-primary-100)]">
                        @error('confirm_text')
                            <p class="mt-1 text-xs text-[var(--color-danger)]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="mt-1 flex gap-2.5">
                        <button type="button" class="inline-flex h-12 flex-1 items-center justify-center rounded-[var(--radius-md)] bg-[var(--color-surface)] text-sm font-semibold text-[var(--color-text)] ring-1 ring-[var(--color-border)]" data-delete-account-modal-close>
                            Batal
                        </button>
                        <button type="submit" class="inline-flex h-12 flex-1 items-center justify-center rounded-[var(--radius-md)] bg-[var(--color-danger)] text-sm font-semibold text-white" data-loading-text="Menghapus...">
                            Hapus Akun
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endsection
