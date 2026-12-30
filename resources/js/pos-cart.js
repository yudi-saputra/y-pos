import { db } from './pos-offline';

const CART_KEY = 'cart';
const CHECKOUT_KEY = 'checkout';

/**
 * Keranjang aktif — disimpan di IndexedDB (meta key `cart`) supaya tetap ada
 * saat halaman di-reload atau dipakai offline (PRD §D).
 *
 * Bentuk item:
 * { key, product_uuid, product_id, name, price, qty, unit, stock_limit,
 *   variant_label, variant_option_uuids, image }
 */

/** Kunci unik per kombinasi produk + opsi varian. */
export function itemKey(productUuid, optionUuids = []) {
    const sorted = [...optionUuids].sort();

    return `${productUuid}|${sorted.join(',')}`;
}

export async function getCart() {
    const row = await db.meta.get(CART_KEY);

    return Array.isArray(row?.value) ? row.value : [];
}

async function saveCart(items) {
    await db.meta.put({ key: CART_KEY, value: items });
    window.dispatchEvent(new CustomEvent('cart:changed', { detail: { items } }));

    return items;
}

/** Tanggal lokal (YYYY-MM-DD) sekian hari dari hari ini. */
export function dateInDays(days) {
    const date = new Date();
    date.setDate(date.getDate() + days);

    return [date.getFullYear(), date.getMonth() + 1, date.getDate()]
        .map((part) => String(part).padStart(2, '0'))
        .join('-');
}

/** State checkout: diskon terpilih + metode bayar + uang bayar (PRD §D). */
const EMPTY_CHECKOUT = {
    discount_uuid: null,
    discount_name: null,
    discount_type: null,   // percent | nominal
    discount_value: 0,
    payment_method: 'tunai',
    paid_amount: 0,
    payment_note: '',      // keterangan untuk metode "Lainnya" dan kasbon
    due_date: '',          // jatuh tempo kasbon (YYYY-MM-DD); kosong = 7 hari
};

export async function getCheckout() {
    const row = await db.meta.get(CHECKOUT_KEY);

    return { ...EMPTY_CHECKOUT, ...(row?.value ?? {}) };
}

export async function saveCheckout(patch) {
    const next = { ...(await getCheckout()), ...patch };
    await db.meta.put({ key: CHECKOUT_KEY, value: next });
    window.dispatchEvent(new CustomEvent('cart:changed', { detail: { checkout: next } }));

    return next;
}

export async function resetCheckout() {
    await db.meta.put({ key: CHECKOUT_KEY, value: EMPTY_CHECKOUT });
}

/** Total setelah diskon; diskon nominal tidak pernah melebihi subtotal. */
export function checkoutTotals(subtotal, discount) {
    let value = 0;

    if (discount?.discount_uuid) {
        value = discount.discount_type === 'percent'
            ? subtotal * (Number(discount.discount_value) || 0) / 100
            : Number(discount.discount_value) || 0;
    }

    value = Math.max(0, Math.min(value, subtotal));

    return {
        discountValue: Math.round(value * 100) / 100,
        total: Math.round((subtotal - value) * 100) / 100,
    };
}

export function cartTotals(items) {
    return items.reduce(
        (acc, item) => {
            acc.count += item.qty;
            acc.subtotal += item.price * item.qty;

            return acc;
        },
        { count: 0, subtotal: 0 },
    );
}

/** Nilai potongan satu item (persen dari price × qty, atau nominal), maksimal sebesar subtotal item. */
export function itemDiscountValue(item) {
    const gross = item.price * item.qty;

    if (! item.discount_uuid) {
        return 0;
    }

    const raw = item.discount_type === 'percent'
        ? gross * (Number(item.discount_value) || 0) / 100
        : Number(item.discount_value) || 0;

    return Math.round(Math.max(0, Math.min(raw, gross)) * 100) / 100;
}

/** Nama diskon beserta persennya, mis. "Reseller 30%". Diskon nominal cukup namanya. */
export function discountLabel(name, type, value) {
    const percent = type === 'percent' && Number(value) > 0 ? `${Number(value).toLocaleString('id-ID')}%` : '';

    return [name, percent].filter(Boolean).join(' ') || null;
}

/** Subtotal bersih satu item (setelah diskon item). */
export function itemSubtotal(item) {
    return Math.round((item.price * item.qty - itemDiscountValue(item)) * 100) / 100;
}

/** Pasang/hapus diskon master pada satu item keranjang. */
export async function setItemDiscount(key, discount) {
    const items = await getCart();
    const row = items.find((item) => item.key === key);

    if (! row) {
        return items;
    }

    row.discount_uuid = discount?.uuid ?? null;
    row.discount_name = discount?.name ?? null;
    row.discount_type = discount?.type ?? null;
    row.discount_value = discount ? Number(discount.value) : 0;

    return saveCart(items);
}

/** Pasang/hapus catatan pada satu item keranjang (maks 120 karakter). */
export async function setItemNote(key, note) {
    const items = await getCart();
    const row = items.find((item) => item.key === key);

    if (! row) {
        return items;
    }

    const trimmed = String(note ?? '').trim().slice(0, 120);
    row.notes = trimmed === '' ? null : trimmed;

    return saveCart(items);
}

/** Tambah item; kalau kombinasi yang sama sudah ada → qty bertambah (dibatasi stok). */
export async function addToCart(item) {
    const items = await getCart();
    const key = item.key ?? itemKey(item.product_uuid, item.variant_option_uuids ?? []);
    const existing = items.find((row) => row.key === key);
    const add = item.qty ?? 1;
    const limit = Number(item.stock_limit) || 0;

    if (existing) {
        // Stok terbatas (stock_limit > 0): qty tidak boleh melewati stok.
        const next = existing.qty + add;
        existing.qty = limit > 0 ? Math.min(next, limit) : next;
    } else {
        items.push({ ...item, key, qty: limit > 0 ? Math.min(add, limit) : add });
    }

    return saveCart(items);
}

export async function setQty(key, qty) {
    const items = await getCart();
    const row = items.find((item) => item.key === key);

    if (! row) {
        return items;
    }

    if (qty <= 0) {
        return saveCart(items.filter((item) => item.key !== key));
    }

    // Stok terbatas (0/undefined = tidak dibatasi, mis. produk tanpa manajemen stok).
    row.qty = row.stock_limit > 0 ? Math.min(qty, row.stock_limit) : qty;

    return saveCart(items);
}

export async function removeItem(key) {
    const items = await getCart();

    return saveCart(items.filter((item) => item.key !== key));
}

export async function clearCart() {
    return saveCart([]);
}

/** Ketikan uang → angka. Titik = pemisah ribuan ("50.000" = 50000); sen diabaikan. */
export function parseMoney(text) {
    return Number(String(text ?? '').split(',')[0].replace(/\D/g, '')) || 0;
}

/** "Uang Pas" + maksimal 3 pembulatan ke atas yang lazim dibayarkan. */
export function quickCashAmounts(total) {
    const exact = Math.ceil(total);

    if (exact <= 0) {
        return [];
    }

    const notes = [20000, 50000, 100000];
    // Tagihan di atas 100 rb: tambah satu pembulatan ke atas kelipatan 50 rb.
    const rounded = Math.ceil(exact / 50000) * 50000;

    if (rounded > exact && rounded > 100000) {
        notes.push(rounded);
    }

    return [exact, ...notes];
}

export function formatRupiah(value) {
    return 'Rp' + Math.round(Number(value) || 0).toLocaleString('id-ID');
}
