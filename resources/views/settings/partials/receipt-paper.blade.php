{{--
    Kertas struk contoh. Dipakai halaman Preview (data tersimpan) dan panel pratinjau
    di Pengaturan Struk ($live = true: semua baris dirender, JS yang menampilkan/menyembunyikan).
--}}
@php $live = $live ?? false; @endphp
<div class="mx-auto w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-white p-4 font-mono text-[11px] leading-relaxed text-black shadow-[var(--shadow-card)] {{ $receipt->paper_size === '80mm' ? 'max-w-[302px]' : 'max-w-[219px]' }}" data-watermark="{{ $business?->name ?: 'Y-POS' }}" data-paper>
    @if ($live || $receipt->logo_path)
        <img @if ($receipt->logo_path) src="{{ Storage::disk('public')->url($receipt->logo_path) }}" @endif alt="Logo" @class(['receipt-logo mx-auto mb-2', 'hidden' => ! $receipt->logo_path]) style="width: {{ $receipt->logo_size }}%" data-paper-logo>
    @endif

    <div class="text-center text-base font-bold leading-snug [overflow-wrap:anywhere]">{{ $business?->name ?: 'Y-POS' }}</div>
    @if ($live || $receipt->header_text)
        <p @class(['text-center [overflow-wrap:anywhere]', 'hidden' => ! $receipt->header_text]) data-paper-text="header_text">{{ $receipt->header_text }}</p>
    @endif
    @if ($business?->address)
        <p class="whitespace-pre-line text-center">{{ $business->address }}</p>
    @endif
    @if ($business?->phone)
        <p class="text-center">Telp: {{ $business->phone }}</p>
    @endif

    <p class="mt-2 border-t border-dashed border-black pt-2">No: INV-DEMO-20261228-0001</p>
    @if ($live || $receipt->sequential_numbering)
        <p @class(['hidden' => ! $receipt->sequential_numbering]) data-paper-toggle="sequential_numbering">No. Urut: 0001</p>
    @endif
    <p>Waktu: {{ now()->format('d/m/Y H:i') }}</p>
    <p>Pelanggan: Rina Wulandari</p>

    <div class="mt-2 border-t border-dashed border-black pt-2">
        <p>Serum Vitamin C</p>
        <p class="flex justify-between gap-2"><span>1 x 125.000</span><span>125.000</span></p>
    </div>

    <div class="mt-2 border-t border-dashed border-black pt-2">
        <p class="flex justify-between"><span>Subtotal</span><span>125.000</span></p>
        <p class="flex justify-between"><span>Diskon</span><span>-10.000</span></p>
        <p class="my-1 flex justify-between border-y border-dashed border-black py-1 text-sm font-bold"><span>TOTAL</span><span>Rp115.000</span></p>
        @if ($live || $receipt->show_payment_method)
            <p @class(['flex justify-between', 'hidden' => ! $receipt->show_payment_method]) data-paper-toggle="show_payment_method"><span>Bayar</span><span>Tunai</span></p>
        @endif
        @if ($live || $receipt->show_tax)
            <p @class(['flex justify-between', 'hidden' => ! $receipt->show_tax]) data-paper-toggle="show_tax"><span>Pajak</span><span>Rp0</span></p>
        @endif
    </div>

    @if ($live || $receipt->show_notes)
        <p @class(['mt-2 border-t border-dashed border-black pt-2', 'hidden' => ! $receipt->show_notes]) data-paper-toggle="show_notes">Catatan: -</p>
    @endif

    @if ($live || $receipt->footer_text)
        <p @class(['mt-2 whitespace-pre-line border-t border-dashed border-black pt-2 text-center [overflow-wrap:anywhere]', 'hidden' => ! $receipt->footer_text]) data-paper-text="footer_text">{{ $receipt->footer_text }}</p>
    @endif

    @if ($live || $receipt->watermark_text)
        <p @class(['mt-3 text-center text-[10px] text-gray-500 [overflow-wrap:anywhere]', 'hidden' => ! $receipt->watermark_text]) data-paper-text="watermark_text">{{ $receipt->watermark_text }}</p>
    @endif

    <p class="mt-1 text-center text-[10px] text-gray-500">Dicetak dengan Y-POS</p>
</div>
