import { checkoutTotals, formatRupiah, getCart, getCheckout, itemSubtotal } from './pos-cart';

/** Lembar QRIS dari tombol navbar: tampilkan gambar + total tagihan keranjang saat ini. */
export function initQrisSheet() {
    const sheet = document.querySelector('[data-qris-sheet]');
    const trigger = document.querySelector('[data-qris-open]');

    if (! sheet || ! trigger) {
        return;
    }

    const close = () => {
        if (sheet.classList.contains('hidden')) {
            return;
        }

        sheet.classList.replace('flex', 'hidden');
        trigger.focus();
    };

    trigger.addEventListener('click', async () => {
        const box = sheet.querySelector('[data-qris-total-box]');

        if (box) {
            const items = await getCart();
            const subtotal = items.reduce((sum, item) => sum + itemSubtotal(item), 0);
            const { total } = checkoutTotals(subtotal, await getCheckout());

            box.classList.toggle('hidden', items.length === 0);
            box.querySelector('[data-qris-total]').textContent = formatRupiah(total);
        }

        sheet.classList.replace('hidden', 'flex');
        sheet.querySelector('[data-qris-close]').focus();
    });

    sheet.querySelector('[data-qris-close]').addEventListener('click', close);
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            close();
        }
    });
}
