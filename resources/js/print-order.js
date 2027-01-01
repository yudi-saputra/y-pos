/**
 * "Cetak Pesanan" di Checkout: cetak struk isi keranjang (belum dibayar), bukan halamannya.
 * Bentuknya mengikuti Pengaturan Struk; datanya dari atribut layar Checkout, jadi jalan offline.
 */
import { cartTotals, checkoutTotals, dateInDays, discountLabel, formatRupiah, getCart, getCheckout, itemDiscountValue, itemSubtotal } from './pos-cart';
import { receiptToBlob, watermarkUrl } from './receipt-image';

function el(tag, className, text) {
    const node = document.createElement(tag);
    node.className = className;

    if (text !== undefined) {
        node.textContent = text;
    }

    return node;
}

function line(label, value, className = '') {
    const row = el('p', `flex justify-between gap-2 ${className}`);
    row.append(el('span', '', label), el('span', '', value));

    return row;
}

/**
 * Cetak satu kertas struk saja, dengan ukuran halaman pas seukuran struknya.
 * Margin 0 sekaligus menghilangkan tanggal dan alamat web tambahan dari browser.
 * `fileName` jadi nama bawaan saat disimpan sebagai PDF (browser mengambilnya dari judul halaman).
 */
export async function printPaper(paper, paperSize, fileName) {
    const width = paperSize === '80mm' ? 80 : 58;

    document.querySelector('body > [data-print-order]')?.remove();
    document.body.append(paper);

    // Gambar harus sudah termuat sebelum diukur dan dicetak.
    await Promise.all([...paper.querySelectorAll('img')].map((img) => img.decode().catch(() => img.remove())));

    // Ukur di luar layar dengan lebar cetak yang sama.
    paper.classList.remove('hidden');
    paper.style.cssText += `;position:absolute;left:-9999px;top:0;width:${width}mm`;
    const height = Math.ceil(paper.offsetHeight * 25.4 / 96) + 2;

    if (paper.dataset.printWatermark) {
        // Dibuat seukuran kertas cetak, dan ditunggu termuat sebelum dialog cetak muncul.
        const image = new Image();
        image.src = watermarkUrl(paper.offsetWidth, paper.offsetHeight, paper.dataset.printWatermark);
        await image.decode().catch(() => {});
        paper.style.backgroundImage = `url(${image.src})`;
        paper.style.backgroundSize = '100% 100%';
    }

    paper.style.position = '';
    paper.style.left = '';
    paper.style.top = '';
    paper.classList.add('hidden');

    const page = document.createElement('style');
    page.textContent = `@page { size: ${width}mm ${height}mm; margin: 0; }`;
    document.head.append(page);
    document.body.classList.add('printing-order');
    const title = document.title;
    // Karakter yang tidak boleh ada di nama berkas diganti spasi.
    document.title = fileName.replace(/[\\/:*?"<>|]+/g, ' ').replace(/\s+/g, ' ').trim();
    window.addEventListener('afterprint', () => {
        document.title = title;
        document.body.classList.remove('printing-order');
        paper.remove();
        page.remove();
    }, { once: true });

    window.print();
}

/** Susun kertas struk dari isi keranjang; null kalau keranjang kosong. */
async function buildOrderSlip(screen) {
    const items = await getCart();

    if (items.length === 0) {
        return null;
    }

    const checkout = await getCheckout();
    const { businessName, businessAddress, businessPhone, headerText, footerText, logoUrl, logoSize, paperSize } = screen.dataset;
    const { subtotal } = cartTotals(items);
    const net = items.reduce((sum, item) => sum + itemSubtotal(item), 0);
    const { discountValue, total } = checkoutTotals(net, checkout);

    const paper = el('div', 'hidden bg-white p-4 font-mono text-[11px] leading-relaxed text-black');
    paper.dataset.printOrder = '';
    paper.dataset.paperSize = paperSize || '58mm';
    paper.dataset.printWatermark = businessName || 'Y-POS';

    const add = (...nodes) => paper.append(...nodes);
    const section = () => {
        const box = el('div', 'mt-2 border-t border-dashed border-black pt-2');
        add(box);

        return box;
    };

    if (logoUrl) {
        const logo = el('img', 'receipt-logo mx-auto mb-2');
        logo.alt = '';
        logo.style.width = `${Number(logoSize) || 40}%`;
        logo.src = logoUrl;
        add(logo);
    }

    add(el('div', 'text-center text-base font-bold leading-snug [overflow-wrap:anywhere]', businessName || 'Y-POS'));

    [headerText, businessAddress, businessPhone && `Telp: ${businessPhone}`]
        .filter(Boolean)
        .forEach((text) => add(el('p', 'whitespace-pre-line text-center [overflow-wrap:anywhere]', text)));

    const head = section();
    head.append(el('p', 'text-center font-bold', 'PESANAN (BELUM DIBAYAR)'), el('p', '', `Waktu: ${new Date().toLocaleString('id-ID')}`));

    const list = section();
    items.forEach((item, index) => {
        const box = el('div', index ? 'mt-1.5' : '');
        const cut = itemDiscountValue(item);

        box.append(el('p', '[overflow-wrap:anywhere]', item.name));

        if (item.variant_label) {
            box.append(el('p', '', item.variant_label));
        }

        if (item.notes) {
            box.append(el('p', 'italic', `Catatan: ${item.notes}`));
        }

        box.append(line(`${item.qty} x ${formatRupiah(item.price)}`, formatRupiah(item.price * item.qty)));

        if (cut > 0) {
            box.append(line(discountLabel(item.discount_name, item.discount_type, item.discount_value) || 'Diskon', `-${formatRupiah(cut)}`));
        }

        list.append(box);
    });

    const sum = section();
    sum.append(line('Subtotal', formatRupiah(subtotal)));

    if (subtotal - net > 0) {
        sum.append(line('Diskon item', `-${formatRupiah(subtotal - net)}`));
    }

    if (discountValue > 0) {
        sum.append(line(discountLabel(checkout.discount_name, checkout.discount_type, checkout.discount_value) || 'Diskon', `-${formatRupiah(discountValue)}`));
    }

    sum.append(line('TOTAL', formatRupiah(total), 'my-1 border-y border-dashed border-black py-1 text-sm font-bold'));

    if (footerText) {
        // Tanpa garis sendiri: baris TOTAL sudah punya garis bawah.
        add(el('p', 'mt-3 whitespace-pre-line text-center [overflow-wrap:anywhere]', footerText));
    }

    return paper;
}

/** Nama berkas tanpa ekstensi, mis. "Pesanan - Toko - 2027-01-01 22.36". */
function orderFileName(paper) {
    const now = new Date();
    const time = [now.getHours(), now.getMinutes()].map((part) => String(part).padStart(2, '0')).join('.');

    return `Pesanan - ${paper.dataset.printWatermark} - ${dateInDays(0)} ${time}`;
}

export async function printOrder(screen) {
    const paper = await buildOrderSlip(screen);

    if (paper) {
        await printPaper(paper, paper.dataset.paperSize, orderFileName(paper));
    }
}

/** Unduh struk pesanan sebagai gambar PNG, isinya sama dengan yang dicetak. */
export async function downloadOrder(screen) {
    const paper = await buildOrderSlip(screen);

    if (! paper) {
        return;
    }

    // receiptToBlob membaca tata letak browser: kertas dipasang di luar layar dengan lebar struk.
    paper.classList.remove('hidden');
    paper.style.cssText += `;position:absolute;left:-9999px;top:0;width:${paper.dataset.paperSize === '80mm' ? 302 : 219}px`;
    paper.dataset.watermark = paper.dataset.printWatermark;
    delete paper.dataset.printOrder;
    document.body.append(paper);

    try {
        const url = URL.createObjectURL(await receiptToBlob(paper));
        const link = document.createElement('a');
        link.href = url;
        link.download = `${orderFileName(paper).replace(/[\\/:*?"<>|]+/g, ' ')}.png`;
        link.click();
        window.setTimeout(() => URL.revokeObjectURL(url), 1000);
    } finally {
        paper.remove();
    }
}
