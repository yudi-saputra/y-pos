@extends('layouts.app')

@section('title', 'Perangkat dan Lokasi')
@section('activeTab', 'pengaturan')
@section('back', route('settings.index', ['tab' => 'aplikasi']))

@section('content')
    <x-settings.status />

    <p class="mb-3 px-1 text-xs text-[var(--color-text-muted)]">Dicatat saat aplikasi dibuka dalam keadaan online. Lokasi muncul kalau pengguna mengizinkan akses lokasi di perangkatnya.</p>

    @php
        $isCurrent = fn ($device) => $device->device_id === $currentId && $device->user_id === auth()->id();
    @endphp

    @if ($devices->contains(fn ($device) => ! $isCurrent($device) && $device->revoked_at === null))
        <form method="POST" action="{{ route('devices.logout-others') }}" data-confirm="Semua akun di perangkat lain harus masuk lagi dengan password." data-confirm-title="Keluarkan Semua Perangkat Lain?" data-confirm-button="Keluarkan" class="mb-3">
            @csrf
            <button type="submit" class="h-12 w-full rounded-[var(--radius-md)] border border-[var(--color-danger)] bg-[var(--color-surface)] text-sm font-semibold text-[var(--color-danger)] active:scale-[0.99]">
                Keluarkan Semua Perangkat Lain
            </button>
        </form>
    @endif

    @forelse ($devices as $device)
        <article class="mb-2.5 rounded-[var(--radius-lg)] border border-[var(--color-border)] bg-[var(--color-surface)] p-3.5 shadow-[var(--shadow-card)]">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <h2 class="truncate text-sm font-semibold">{{ $device->user->name }}</h2>
                    <p class="text-xs text-[var(--color-text-muted)]">{{ $device->user->isOwner() ? 'Pemilik' : 'Kasir' }}</p>
                </div>
                @if ($device->revoked_at)
                    <span class="shrink-0 rounded-[var(--radius-pill)] bg-[var(--color-danger-bg)] px-2.5 py-0.5 text-[11px] font-medium text-[var(--color-danger)]">Dikeluarkan</span>
                @elseif ($device->last_seen_at->gt(now()->subMinutes(10)))
                    <span class="shrink-0 rounded-[var(--radius-pill)] bg-[var(--color-primary-50)] px-2.5 py-0.5 text-[11px] font-medium text-[var(--color-primary-700)]">Aktif sekarang</span>
                @else
                    <span class="shrink-0 text-xs text-[var(--color-text-muted)]">{{ $device->last_seen_at->locale('id')->diffForHumans() }}</span>
                @endif
            </div>

            <dl class="mt-3 grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 text-xs">
                <dt class="text-[var(--color-text-muted)]">Perangkat</dt>
                <dd class="min-w-0 [overflow-wrap:anywhere]">{{ collect([$device->device_type, $device->device_model])->filter()->implode(' ') }}, {{ $device->os }}</dd>
                <dt class="text-[var(--color-text-muted)]">Dibuka dari</dt>
                <dd>{{ $device->is_app ? 'Aplikasi terpasang' : 'Browser' }} ({{ $device->browser }})</dd>
                @if ($device->screen)
                    <dt class="text-[var(--color-text-muted)]">Layar</dt>
                    <dd>{{ $device->screen }}</dd>
                @endif
                <dt class="text-[var(--color-text-muted)]">Alamat IP</dt>
                <dd class="min-w-0 [overflow-wrap:anywhere]">{{ $device->ip ?? '-' }}</dd>
                <dt class="text-[var(--color-text-muted)]">Lokasi</dt>
                <dd>
                    @if ($device->latitude !== null)
                        <a href="https://www.google.com/maps?q={{ $device->latitude }},{{ $device->longitude }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-[var(--color-primary-600)]">Lihat di Peta</a>
                        <span class="text-[var(--color-text-muted)]">
                            @if ($device->accuracy !== null) akurasi {{ number_format($device->accuracy, 0, ',', '.') }} m, @endif
                            {{ $device->located_at->locale('id')->diffForHumans() }}
                        </span>
                    @else
                        <span class="text-[var(--color-text-muted)]">Belum ada</span>
                    @endif
                </dd>
            </dl>

            @if ($isCurrent($device))
                <p class="mt-3 border-t border-[var(--color-border)] pt-3 text-xs text-[var(--color-text-muted)]">Perangkat ini</p>
            @elseif (! $device->revoked_at)
                <form method="POST" action="{{ route('devices.logout', $device) }}" data-confirm="{{ $device->user->name }} harus masuk lagi dengan password di perangkat ini." data-confirm-title="Keluarkan Perangkat?" data-confirm-button="Keluarkan" class="mt-3 border-t border-[var(--color-border)] pt-1.5">
                    @csrf
                    <button type="submit" class="min-h-11 w-full text-sm font-semibold text-[var(--color-danger)]">
                        Keluarkan
                    </button>
                </form>
            @endif
        </article>
    @empty
        <x-empty-state icon="bag" title="Belum ada perangkat" text="Perangkat muncul setelah aplikasi dibuka." />
    @endforelse
@endsection
