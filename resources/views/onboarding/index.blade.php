@extends('layouts.auth')

@section('title', 'Onboarding')

@section('content')
    {{-- Onboarding 5 slide (PRD US-01 / ONB-1). Slide dikelola JS di app.js via data-onboarding. --}}
    <div class="flex flex-1 flex-col" data-onboarding>
        <header class="grid grid-cols-[1fr_auto_1fr] items-center">
            <span></span>
            <span class="text-center text-base font-semibold">Y-POS</span>
            <form method="POST" action="{{ route('onboarding.complete') }}" class="justify-self-end">
                @csrf
                <button type="submit" class="text-sm font-medium text-[var(--color-primary-600)]">Lewati</button>
            </form>
        </header>

        <div class="flex flex-1 flex-col justify-center">
            @foreach ($slides as $i => $slide)
                <section class="flex flex-col items-center text-center {{ $i === 0 ? '' : 'hidden' }}" data-onboarding-slide="{{ $i }}">
                    <div class="grid h-32 w-32 place-items-center rounded-full {{ $slide['bg'] }}">
                        <svg class="h-14 w-14 {{ $slide['fg'] }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            {!! $slide['icon'] !!}
                        </svg>
                    </div>

                    <p class="mt-6 text-xs font-semibold uppercase tracking-wide text-[var(--color-text-muted)]">
                        {{ $slide['eyebrow'] }}
                        @if (! empty($slide['teaser']))
                            <span class="ml-1 rounded-[var(--radius-pill)] bg-[var(--color-primary-50)] px-2 py-0.5 text-[11px] font-semibold normal-case text-[var(--color-primary-700)]">Segera Hadir</span>
                        @endif
                    </p>

                    <h2 class="mt-2 text-2xl font-bold leading-tight">{{ $slide['title'] }}</h2>

                    <p class="mt-3 text-sm leading-relaxed text-[var(--color-text-muted)]">{{ $slide['description'] }}</p>
                </section>
            @endforeach
        </div>

        <div class="flex items-center justify-center gap-2 py-6" aria-hidden="true">
            @foreach ($slides as $i => $slide)
                <span class="h-1.5 rounded-[var(--radius-pill)] transition-all {{ $i === 0 ? 'w-6 bg-[var(--color-primary-600)]' : 'w-1.5 bg-[var(--color-border)]' }}" data-onboarding-dot="{{ $i }}"></span>
            @endforeach
        </div>

        <form method="POST" action="{{ route('onboarding.complete') }}">
            @csrf
            <button type="submit" class="inline-flex h-12 w-full items-center justify-center rounded-[var(--radius-md)] bg-[var(--color-primary-600)] text-sm font-semibold text-white transition hover:bg-[var(--color-primary-700)] active:scale-[0.99]" data-onboarding-next>
                Lanjut
            </button>
        </form>
    </div>
@endsection
