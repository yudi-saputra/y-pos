import { db } from './pos-offline';
import { formatRupiah } from './pos-cart';
import { receiptToBlob } from './receipt-image';
import { printPaper } from './print-order';

/**
 * Struk digital (PRD §D):
 * - Kalau transaksi sudah ada di server → struk dirender Blade.
 * - Kalau belum tersinkron → render dari IndexedDB (transactions + transaction_items).
 * - Aksi: Bagikan gambar struk ke WhatsApp (Web Share API), Cetak PDF (window.print).
 */
export function initReceiptScreen() {
    const screen = document.querySelector('[data-receipt-screen]');

    if (! screen) {
        return;
    }

    // Cangkang offline (service worker) dipakai untuk invoice mana pun → baca dari URL.
    const invoice = screen.dataset.invoice === '_offline'
        ? decodeURIComponent(window.location.pathname.split('/').pop())
        : screen.dataset.invoice;

    document.title = `Struk ${invoice} | Y-POS`;

    const body = screen.querySelector('[data-receipt-body]');

    if (body && body.children.length === 0) {
        renderLocalReceipt(screen, invoice, body);
    }

    screen.querySelector('[data-receipt-share]')?.addEventListener('click', () => shareReceipt(screen, invoice));
    screen.querySelector('[data-receipt-print]')?.addEventListener('click', () => {
        // Salinan kertasnya saja (watermark ikut lewat atribut style).
        const paper = body.cloneNode(true);
        paper.removeAttribute('data-receipt-body');
        paper.removeAttribute('data-watermark');
        paper.dataset.printWatermark = body.dataset.watermark ?? '';
        paper.classList.remove('mx-auto', 'max-w-xs', 'shadow-[var(--shadow-card)]', 'rounded-[var(--radius-md)]');
        paper.dataset.printOrder = '';
        printPaper(paper, body.dataset.paperSize, `Struk - ${screen.dataset.businessName || 'Y-POS'} - ${invoice}`);
    });
}

async function renderLocalReceipt(screen, invoice, body) {
    const transaction = await db.transactions.where('invoice_no').equals(invoice).first();

    if (! transaction) {
        screen.querySelector('[data-receipt-pending]')?.classList.add('hidden');
        body.classList.remove('hidden');
        body.innerHTML = '<p class="text-center">Struk tidak ditemukan.</p>';

        return;
    }

    const items = await db.transaction_items.where('transaction_uuid').equals(transaction.uuid).toArray();
    const customer = transaction.customer_uuid ? await db.customers.get(transaction.customer_uuid) : null;

    // Setting "No. Urut" dari Pengaturan Struk (dikirim lewat data-numbering).
    const numberingOn = screen.dataset.numbering === '1';
    const sequentialNo = (invoiceNo) => {
        const parts = String(invoiceNo ?? '').split('-');
        const last = parts.at(-1) ?? '';

        return /^\d+$/.test(last) ? last : '-';
    };

    const line = (label, value) =>
        `<p class="flex justify-between"><span>${label}</span><span>${value}</span></p>`;

    // Teks dan toggle dari Pengaturan Struk, sama seperti struk dari server.
    const { headerText, footerText, watermarkText, showPayment } = screen.dataset;

    // discount_value = diskon item + diskon transaksi; ditampilkan terpisah.
    const itemCut = items.reduce((sum, item) => sum + (Number(item.discount_amount) || 0), 0);
    const checkoutCut = Math.round((transaction.discount_value - itemCut) * 100) / 100;

    body.classList.remove('hidden');
    body.innerHTML = `
        ${screen.dataset.logoUrl ? `<img src="${escapeHtml(screen.dataset.logoUrl)}" alt="Logo" class="receipt-logo mx-auto mb-2" style="width: ${Number(screen.dataset.logoSize) || 40}%" onerror="this.remove()">` : ''}
        <div class="text-center text-base font-bold leading-snug [overflow-wrap:anywhere]">${escapeHtml(screen.dataset.businessName || 'Y-POS')}</div>
        ${headerText ? `<p class="text-center [overflow-wrap:anywhere]">${escapeHtml(headerText)}</p>` : ''}
        <p class="text-center whitespace-pre-line">${escapeHtml(screen.dataset.businessAddress)}</p>
        ${screen.dataset.businessPhone ? `<p class="text-center">Telp: ${escapeHtml(screen.dataset.businessPhone)}</p>` : ''}
        <p class="mt-2 border-t border-dashed border-black pt-2">No: ${escapeHtml(transaction.invoice_no)}</p>
        ${numberingOn ? `<p>No. Urut: ${escapeHtml(sequentialNo(transaction.invoice_no))}</p>` : ''}
        <p>Waktu: ${new Date(transaction.created_at).toLocaleString('id-ID')}</p>
        ${customer ? `<p>Pelanggan: ${escapeHtml(customer.name)}</p>` : ''}
        <div class="mt-2 border-t border-dashed border-black pt-2">
            ${items.map((item, index) => `
                <div class="${index ? 'mt-1.5' : ''}">
                <p>${escapeHtml(item.product_name)}</p>
                ${item.variant_label ? `<p class="text-[11px]">${escapeHtml(item.variant_label)}</p>` : ''}
                ${item.notes ? `<p class="text-[11px] italic">Catatan: ${escapeHtml(item.notes)}</p>` : ''}
                ${line(`${item.qty} x ${formatRupiah(item.price)}`, formatRupiah(item.price * item.qty))}
                ${item.discount_amount > 0 ? line(escapeHtml(item.discount_label || 'Diskon'), '-' + formatRupiah(item.discount_amount)) : ''}
                </div>
            `).join('')}
        </div>
        <div class="mt-2 border-t border-dashed border-black pt-2">
            ${line('Subtotal', formatRupiah(transaction.subtotal))}
            ${itemCut > 0 ? line('Diskon item', '-' + formatRupiah(itemCut)) : ''}
            ${checkoutCut > 0 ? line(escapeHtml(transaction.discount_label || 'Diskon'), '-' + formatRupiah(checkoutCut)) : ''}
            <p class="my-1 flex justify-between border-y border-dashed border-black py-1 text-sm font-bold"><span>TOTAL</span><span>${formatRupiah(transaction.total)}</span></p>
            ${showPayment === '0' ? '' : line('Bayar', escapeHtml(transaction.payment_method))
                + (transaction.payment_method === 'kasbon' ? '' : line('Diterima', formatRupiah(transaction.paid_amount))
                    + line('Kembalian', formatRupiah(transaction.change_amount)))}
            ${transaction.due_date ? line('Jatuh Tempo', transaction.due_date.split('-').reverse().join('/')) : ''}
            ${screen.dataset.showNotes !== '0' && transaction.notes ? line('Ket.', escapeHtml(transaction.notes)) : ''}
        </div>
        ${footerText ? `<p class="mt-2 whitespace-pre-line border-t border-dashed border-black pt-2 text-center">${escapeHtml(footerText)}</p>` : ''}
        ${watermarkText ? `<p class="mt-3 text-center text-[11px] text-gray-500">${escapeHtml(watermarkText)}</p>` : ''}
        <p class="mt-1 text-center text-[11px] text-gray-500">Dicetak dengan Y-POS</p>
    `;
}

/**
 * Bagikan struk sebagai gambar. Perangkat tanpa berbagi file (umumnya desktop, atau
 * alamat non-HTTPS) → gambar disalin & diunduh untuk dilampirkan sendiri, karena
 * tautan wa.me tidak bisa membawa gambar.
 */
async function shareReceipt(screen, invoice) {
    const body = screen.querySelector('[data-receipt-body]');
    const note = screen.querySelector('[data-receipt-share-note]');
    const say = (message) => {
        note.textContent = message;
        note.classList.toggle('hidden', message === '');
    };

    say('');

    if (! body || body.offsetHeight === 0) {
        return;
    }

    const image = receiptToBlob(body);
    let file;

    try {
        file = new File([await image], `struk-${invoice}.png`, { type: 'image/png' });
    } catch {
        say('Gambar struk gagal dibuat. Gunakan Cetak PDF.');

        return;
    }

    if (navigator.canShare?.({ files: [file] })) {
        try {
            await navigator.share({ files: [file], title: `Struk ${invoice}` });

            return;
        } catch (error) {
            // Pengguna menutup lembar bagikan: tidak perlu cadangan.
            if (error.name === 'AbortError') {
                return;
            }
        }
    }

    let copied = false;

    try {
        await navigator.clipboard.write([new ClipboardItem({ 'image/png': file })]);
        copied = true;
    } catch {
        // Clipboard tidak tersedia: unduhan tetap jalan.
    }

    const link = document.createElement('a');
    link.href = URL.createObjectURL(file);
    link.download = file.name;
    link.click();
    window.setTimeout(() => URL.revokeObjectURL(link.href), 10000);

    say(copied
        ? 'Gambar struk disalin dan diunduh. Buka chat WhatsApp, lalu tempel.'
        : 'Gambar struk diunduh. Lampirkan di chat WhatsApp.');
}

function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, (char) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
    }[char]));
}
