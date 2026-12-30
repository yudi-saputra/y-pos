import { db, deviceShortCode, enqueue, getDeviceId, syncNow } from './pos-offline';
import { dateInDays, getCart, getCheckout, checkoutTotals, discountLabel, itemDiscountValue, itemSubtotal, resetCheckout } from './pos-cart';

const COUNTER_KEY = 'invoice_counter';

const todayStamp = () => {
    const d = new Date();
    const pad = (n) => String(n).padStart(2, '0');

    return `${d.getFullYear()}${pad(d.getMonth() + 1)}${pad(d.getDate())}`;
};

/** Nomor invoice lokal: INV-{deviceCode}-{YYYYMMDD}-{counter} (CLAUDE.md). */
async function nextInvoiceNo() {
    const date = todayStamp();
    const row = await db.meta.get(COUNTER_KEY);
    const isSameDay = row?.value?.date === date;
    const counter = (isSameDay ? row.value.counter : 0) + 1;

    await db.meta.put({ key: COUNTER_KEY, value: { date, counter } });

    return `INV-${await deviceShortCode()}-${date}-${String(counter).padStart(4, '0')}`;
}

/**
 * Simpan transaksi dari keranjang: tulis ke IndexedDB + outbox, lalu kosongkan keranjang.
 * Transaksi tetap sah walau offline — outbox akan push saat online.
 *
 * @returns {Promise<object>} transaksi yang tersimpan lokal
 */
export async function saveTransaction({ kasirId, customerUuid = null }) {
    const items = await getCart();

    if (items.length === 0) {
        throw new Error('Keranjang masih kosong.');
    }

    const checkout = await getCheckout();
    // Subtotal = harga kotor (sebelum diskon item). Total = kotor − diskon item − diskon checkout.
    const grossSubtotal = items.reduce((sum, item) => sum + item.price * item.qty, 0);
    const itemDiscountTotal = items.reduce((sum, item) => sum + itemDiscountValue(item), 0);
    const netSubtotal = grossSubtotal - itemDiscountTotal;
    const { discountValue: checkoutDiscount, total } = checkoutTotals(netSubtotal, checkout);

    // `discount_value` di transaksi = gabungan diskon item + diskon checkout
    // supaya subtotal − discount_value = total (ERD §2.9).
    const subtotal = grossSubtotal;
    const discountValue = Math.round((itemDiscountTotal + checkoutDiscount) * 100) / 100;

    const isCash = checkout.payment_method === 'tunai';
    const isKasbon = checkout.payment_method === 'kasbon';
    const paid = isCash ? Number(checkout.paid_amount) || 0 : total;

    if (isCash && paid < total) {
        throw new Error('Uang bayar kurang dari total.');
    }

    if (isKasbon && ! customerUuid) {
        throw new Error('Pilih pelanggan dulu untuk transaksi kasbon.');
    }

    const paymentNote = isKasbon || checkout.payment_method === 'lainnya' ? String(checkout.payment_note ?? '').trim() : '';
    const dueDate = isKasbon ? checkout.due_date || dateInDays(7) : null;

    if (dueDate && dueDate < dateInDays(0)) {
        throw new Error('Jatuh tempo tidak boleh sebelum hari ini.');
    }

    if (checkout.payment_method === 'lainnya' && ! paymentNote) {
        throw new Error('Isi keterangan pembayaran dulu.');
    }

    const deviceId = await getDeviceId();
    const uuid = crypto.randomUUID?.() ?? `tx-${Date.now()}`;
    const invoiceNo = await nextInvoiceNo();
    const createdAt = new Date().toISOString();

    const transaction = {
        uuid,
        invoice_no: invoiceNo,
        device_id: deviceId,
        kasir_id: kasirId,
        customer_uuid: customerUuid,
        discount_uuid: checkout.discount_uuid,
        discount_value: discountValue,
        // Label disimpan saat jual: master diskon boleh berubah, struk lama tidak.
        discount_label: checkoutDiscount > 0 ? discountLabel(checkout.discount_name, checkout.discount_type, checkout.discount_value) : null,
        subtotal,
        total,
        payment_method: checkout.payment_method,
        paid_amount: paid,
        change_amount: Math.max(0, paid - total),
        status: isKasbon ? 'kasbon' : 'lunas',
        notes: paymentNote || null,
        due_date: dueDate,
        created_at: createdAt,
        items: items.map((item) => ({
            uuid: crypto.randomUUID?.() ?? `ti-${Date.now()}-${Math.random().toString(16).slice(2)}`,
            product_uuid: item.product_uuid,
            variant_option_uuids: item.variant_option_uuids ?? [],
            product_name: item.name,
            variant_label: item.variant_label || null,
            notes: item.notes || null,
            price: item.price,
            cost_price: item.cost_price ?? null,
            qty: item.qty,
            discount_amount: itemDiscountValue(item),
            discount_label: itemDiscountValue(item) > 0 ? discountLabel(item.discount_name, item.discount_type, item.discount_value) : null,
            subtotal: itemSubtotal(item),
        })),
    };

    // Transaksi + item + outbox dalam satu transaksi Dexie (docs/04-ARCHITECTURE.md §3.2).
    await db.transaction('rw', db.transactions, db.transaction_items, db.outbox, db.meta, db.products, db.variant_options, async () => {
        await db.transactions.put({
            ...transaction,
            items: undefined,
            synced: false,
        });

        await db.transaction_items.bulkPut(
            transaction.items.map((item) => ({ ...item, transaction_uuid: uuid })),
        );

        // Stok lokal langsung berkurang walau offline (PRD aturan bisnis 2).
        await applyLocalStock(transaction.items);

        await enqueue('transaction', 'create', uuid, transaction);

        await db.meta.put({ key: 'cart', value: [] });
        await db.meta.put({ key: 'checkout', value: null });
    });

    await resetCheckout();
    window.dispatchEvent(new CustomEvent('cart:changed', { detail: { items: [] } }));
    window.dispatchEvent(new CustomEvent('transaction:saved', { detail: { transaction } }));
    window.dispatchEvent(new CustomEvent('sync:status'));
    // Grid Kasir membaca stok lokal terbaru.
    window.dispatchEvent(new CustomEvent('stock:changed'));

    // Coba kirim sekarang juga kalau online; kalau gagal, tetap di outbox.
    if (navigator.onLine) {
        syncNow();
    }

    return transaction;
}

/**
 * Kurangi stok di IndexedDB sesuai item terjual.
 * - Produk bervarian → potong `variant_options.stock` tiap opsi terpilih (bukan stok induk).
 * - Produk non-varian dengan manajemen stok → potong `products.stock`.
 * Nilai tidak pernah negatif (pembulatan bawah 0).
 */
async function applyLocalStock(items) {
    for (const item of items) {
        const qty = Number(item.qty) || 0;

        if (qty <= 0) {
            continue;
        }

        const optionUuids = Array.isArray(item.variant_option_uuids) ? item.variant_option_uuids : [];

        if (optionUuids.length > 0) {
            for (const optionUuid of optionUuids) {
                const option = await db.variant_options.get(optionUuid);

                if (option) {
                    await db.variant_options.update(optionUuid, { stock: Math.max(0, (Number(option.stock) || 0) - qty) });
                }
            }

            continue;
        }

        const product = await db.products.get(item.product_uuid);

        if (! product || product.manage_stock === false) {
            continue;
        }

        await db.products.update(item.product_uuid, { stock: Math.max(0, (Number(product.stock) || 0) - qty) });
    }
}
