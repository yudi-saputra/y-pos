@extends('layouts.app')

@section('title', 'Preview Struk')
@section('activeTab', 'pengaturan')
@section('back', route('settings.receipt'))

@section('hide_header_extras', '1')

@section('content')
    {{-- Preview struk mengikuti pengaturan tersimpan; belum ada transaksi nyata (Fase 3). --}}
    @include('settings.partials.receipt-paper')

    <p class="mt-4 text-center text-xs text-[var(--color-text-muted)]">
        Ukuran kertas: {{ $receipt->paper_size }} &bull; Preview memakai data contoh sampai transaksi nyata tersedia.
    </p>
@endsection
