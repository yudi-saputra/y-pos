@extends('layouts.auth')

@section('title', 'Struk ' . $invoice)

@section('content')
    <div class="flex flex-1 flex-col" data-receipt-screen data-invoice="{{ $invoice }}" data-numbering="{{ $receipt->sequential_numbering ? '1' : '0' }}" data-business-name="{{ $business?->name }}" data-business-address="{{ $business?->address }}" data-business-phone="{{ $business?->phone }}" data-header-text="{{ $receipt->header_text }}" data-footer-text="{{ $receipt->footer_text }}" data-watermark-text="{{ $receipt->watermark_text }}" data-logo-url="{{ $receipt->logo_path ? Storage::disk('public')->url($receipt->logo_path) : '' }}" data-logo-size="{{ $receipt->logo_size }}" data-show-notes="{{ $receipt->show_notes ? '1' : '0' }}" data-show-payment="{{ $receipt->show_payment_method ? '1' : '0' }}">
        {{-- Header dan tombol aksi adalah anak langsung layar struk, jadi ikut tersembunyi saat cetak. --}}
        <header class="mb-4 flex items-center gap-3">
            <a href="{{ route('checkout.index') }}" class="grid h-11 w-11 shrink-0 place-items-center rounded-full border border-[var(--color-border)] bg-[var(--color-surface)]" aria-label="Kembali">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
            </a>
            <div class="min-w-0">
                <h1 class="text-base font-semibold">Struk</h1>
                <p class="text-xs text-[var(--color-text-muted)]">Bukti pembayaran</p>
            </div>
        </header>

        {{-- Struk dari server (transaksi sudah tersinkron) --}}
        @if ($transaction)
            <div class="mx-auto w-full max-w-xs rounded-[var(--radius-md)] bg-white p-4 font-mono text-[11px] leading-relaxed text-black shadow-[var(--shadow-card)]" data-receipt-body data-watermark="{{ $business?->name ?: 'Y-POS' }}" data-paper-size="{{ $receipt->paper_size }}">
                @if ($receipt->logo_path)
                    <img src="{{ Storage::disk('public')->url($receipt->logo_path) }}" alt="Logo" class="receipt-logo mx-auto mb-2" style="width: {{ $receipt->logo_size }}%">
                @endif

                <div class="text-center text-base font-bold leading-snug [overflow-wrap:anywhere]">{{ $business?->name ?: 'Y-POS' }}</div>

                @if ($receipt->header_text)
                    <p class="text-center [overflow-wrap:anywhere]">{{ $receipt->header_text }}</p>
                @endif

                @if ($business?->address)
                    <p class="text-center whitespace-pre-line">{{ $business->address }}</p>
                @endif

                @if ($business?->phone)
                    <p class="text-center">Telp: {{ $business->phone }}</p>
                @endif

                <p class="mt-2 border-t border-dashed border-black pt-2">No: {{ $transaction->invoice_no }}</p>
                @if ($receipt->sequential_numbering)
                    <p>No. Urut: {{ $transaction->sequentialNo() }}</p>
                @endif
                <p>Waktu: {{ $transaction->created_at?->format('d/m/Y H:i') }}</p>
                @if ($transaction->kasir)
                    <p>Kasir: {{ $transaction->kasir->name }}</p>
                @endif
                @if ($transaction->customer)
                    <p>Pelanggan: {{ $transaction->customer->name }}</p>
                @endif

                <div class="mt-2 border-t border-dashed border-black pt-2">
                    @foreach ($transaction->items as $item)
                        <div @class(['mt-1.5' => ! $loop->first])>
                        <p>{{ $item->product_name }}</p>
                        @if ($item->variant_label)
                            <p class="text-[11px]">{{ $item->variant_label }}</p>
                        @endif
                        @if ($item->notes)
                            <p class="text-[11px] italic">Catatan: {{ $item->notes }}</p>
                        @endif
                        <p class="flex justify-between">
                            <span>{{ $item->qty }} x {{ number_format((float) $item->price, 0, ',', '.') }}</span>
                            <span>{{ number_format((float) $item->price * $item->qty, 0, ',', '.') }}</span>
                        </p>
                        @if ((float) $item->discount_amount > 0)
                            <p class="flex justify-between gap-2"><span>{{ $item->discount_label ?: 'Diskon' }}</span><span>-{{ number_format((float) $item->discount_amount, 0, ',', '.') }}</span></p>
                        @endif
                        </div>
                    @endforeach
                </div>

                <div class="mt-2 border-t border-dashed border-black pt-2">
                    <p class="flex justify-between"><span>Subtotal</span><span>{{ number_format((float) $transaction->subtotal, 0, ',', '.') }}</span></p>
                    @php
                        // discount_value = diskon item + diskon transaksi; ditampilkan terpisah.
                        $itemCut = (float) $transaction->items->sum('discount_amount');
                        $checkoutCut = round((float) $transaction->discount_value - $itemCut, 2);
                    @endphp
                    @if ($itemCut > 0)
                        <p class="flex justify-between"><span>Diskon item</span><span>-{{ number_format($itemCut, 0, ',', '.') }}</span></p>
                    @endif
                    @if ($checkoutCut > 0)
                        <p class="flex justify-between gap-2"><span>{{ $transaction->discount_label ?: 'Diskon' }}</span><span>-{{ number_format($checkoutCut, 0, ',', '.') }}</span></p>
                    @endif
                    <p class="my-1 flex justify-between border-y border-dashed border-black py-1 text-sm font-bold"><span>TOTAL</span><span>{{ number_format((float) $transaction->total, 0, ',', '.') }}</span></p>
                    @if ($receipt->show_payment_method)
                        <p class="flex justify-between"><span>Bayar</span><span>{{ ucfirst($transaction->payment_method) }}</span></p>
                        @if ($transaction->payment_method !== 'kasbon')
                            <p class="flex justify-between"><span>Diterima</span><span>{{ number_format((float) $transaction->paid_amount, 0, ',', '.') }}</span></p>
                            <p class="flex justify-between"><span>Kembalian</span><span>{{ number_format((float) $transaction->change_amount, 0, ',', '.') }}</span></p>
                        @endif
                    @endif
                    @if ($transaction->payment_method === 'kasbon' && $transaction->receivable?->due_date)
                        <p class="flex justify-between"><span>Jatuh Tempo</span><span>{{ $transaction->receivable->due_date->format('d/m/Y') }}</span></p>
                    @endif
                    @if ($receipt->show_notes && $transaction->notes)
                        <p class="flex justify-between gap-2"><span>Ket.</span><span class="min-w-0 break-words text-right">{{ $transaction->notes }}</span></p>
                    @endif
                    @if ($receipt->show_tax)
                        <p class="flex justify-between"><span>Pajak</span><span>0</span></p>
                    @endif
                </div>

                @if ($receipt->footer_text)
                    <p class="mt-2 border-t border-dashed border-black pt-2 text-center whitespace-pre-line">{{ $receipt->footer_text }}</p>
                @endif

                @if ($receipt->watermark_text)
                    <p class="mt-3 text-center text-[11px] text-gray-500">{{ $receipt->watermark_text }}</p>
                @endif

                <p class="mt-1 text-center text-[11px] text-gray-500">Dicetak dengan Y-POS</p>
            </div>
        @else
            {{-- Belum tersinkron ke server: struk dirender dari IndexedDB --}}
            <div class="mb-3 rounded-[var(--radius-md)] bg-[var(--color-warning-bg)] px-3.5 py-2.5 text-xs text-[var(--color-warning)]" role="status" data-receipt-pending>
                Transaksi belum tersinkron ke server. Struk dimuat dari perangkat.
            </div>

            <div class="mx-auto hidden w-full max-w-xs rounded-[var(--radius-md)] bg-white p-4 font-mono text-[11px] leading-relaxed text-black shadow-[var(--shadow-card)]" data-receipt-body data-watermark="{{ $business?->name ?: 'Y-POS' }}" data-paper-size="{{ $receipt->paper_size }}"></div>
        @endif

        <div data-bottom-bar class="sticky bottom-0 -mx-4 -mb-6 mt-auto flex flex-col gap-2.5 bg-[var(--color-bg)] px-4 pb-[calc(env(safe-area-inset-bottom)+16px)] pt-4">
            <p class="hidden text-center text-xs font-medium text-[var(--color-text-muted)]" role="status" data-receipt-share-note></p>
            <div class="grid grid-cols-2 gap-2.5">
                <button type="button" class="inline-flex h-12 items-center justify-center gap-2 rounded-[var(--radius-md)] bg-[var(--color-success)] text-sm font-semibold text-white active:scale-[0.99]" aria-label="Bagikan WhatsApp" data-receipt-share>
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 11.5a8.5 8.5 0 0 1-12.6 7.4L3 21l2.2-5.3A8.5 8.5 0 1 1 21 11.5Z"/><path d="M8.5 9.5c.6 2.4 2.6 4.4 5 5l1-1.5 2 1-1 1.5c-3.5-.5-6.5-3.5-7-7l1.5-1 1 2-1.5 1Z"/></svg>
                    WhatsApp
                </button>
                <button type="button" class="inline-flex h-12 items-center justify-center gap-2 rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] text-sm font-semibold active:scale-[0.99]" data-receipt-print>
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 8V4h10v4"/><rect x="4" y="8" width="16" height="8" rx="1"/><path d="M7 16h10v4H7z"/></svg>
                    Cetak PDF
                </button>
            </div>
            <a href="{{ route('pos.index') }}" class="inline-flex h-12 w-full items-center justify-center rounded-[var(--radius-md)] bg-[var(--color-primary-600)] text-sm font-semibold text-white active:scale-[0.99]">
                Ke Menu Kasir
            </a>
        </div>
    </div>
@endsection
