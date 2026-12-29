import { db, enqueue, getDeviceId, syncNow } from './pos-offline';
import { cartTotals, checkoutTotals, getCart, getCheckout, itemSubtotal, resetCheckout, saveCheckout } from './pos-cart';

/**
 * Hold draft keranjang (PRD US-07 / ERD §2.16).
 * Draft disimpan di IndexedDB + outbox (entity `held_cart`), tidak mengurangi stok
 * sampai keranjang dilanjutkan dan checkout.
 */

const uuid = () => crypto.randomUUID?.() ?? `hc-${Date.now()}-${Math.random().toString(16).slice(2)}`;

export async function listHeldCarts(kasirId = null) {
    const all = await db.held_carts.toArray();

    return all
        .filter((draft) => draft.deleted_at == null)
        .filter((draft) => kasirId == null || Number(draft.kasir_id) === Number(kasirId))
        .sort((a, b) => (a.created_at < b.created_at ? 1 : -1));
}

/** Simpan keranjang aktif sebagai draft lalu kosongkan keranjang. */
export async function holdCart({ kasirId, label = null }) {
    const items = await getCart();

    if (items.length === 0) {
        throw new Error('Keranjang masih kosong.');
    }

    const checkout = await getCheckout();
    const { count } = cartTotals(items);
    const grossSubtotal = items.reduce((sum, item) => sum + item.price * item.qty, 0);
    const netSubtotal = items.reduce((sum, item) => sum + itemSubtotal(item), 0);
    const { total } = checkoutTotals(netSubtotal, checkout);

    const deviceId = await getDeviceId();
    const draftUuid = uuid();
    const createdAt = new Date().toISOString();

    const draft = {
        uuid: draftUuid,
        device_id: deviceId,
        kasir_id: kasirId,
        label: label || `Draft ${new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' })}`,
        items,
        item_count: count,
        discount_uuid: checkout.discount_uuid,
        subtotal: grossSubtotal,
        total,
        created_at: createdAt,
    };

    await db.transaction('rw', db.held_carts, db.outbox, db.meta, async () => {
        await db.held_carts.put(draft);

        await enqueue('held_cart', 'create', draftUuid, {
            uuid: draftUuid,
            device_id: deviceId,
            kasir_id: kasirId,
            label: draft.label,
            items,
            discount_uuid: checkout.discount_uuid,
            subtotal: grossSubtotal,
            total,
        });

        await db.meta.put({ key: 'cart', value: [] });
    });

    await resetCheckout();
    window.dispatchEvent(new CustomEvent('cart:changed', { detail: { items: [] } }));
    window.dispatchEvent(new CustomEvent('held:changed'));

    if (navigator.onLine) {
        syncNow();
    }

    return draft;
}

/** Lanjutkan draft → isi keranjang, hapus draft. */
export async function resumeHeldCart(draftUuid) {
    const draft = await db.held_carts.get(draftUuid);

    if (! draft) {
        throw new Error('Draft tidak ditemukan.');
    }

    // Diskon transaksi ikut draft, bukan sisa dari keranjang yang digantikan.
    const discount = draft.discount_uuid ? await db.discounts.get(draft.discount_uuid) : null;

    await resetCheckout();

    if (discount && discount.deleted_at == null && discount.is_active !== false) {
        await saveCheckout({
            discount_uuid: discount.uuid,
            discount_name: discount.name,
            discount_type: discount.type,
            discount_value: Number(discount.value),
        });
    }

    await db.transaction('rw', db.held_carts, db.outbox, db.meta, async () => {
        await db.meta.put({ key: 'cart', value: draft.items ?? [] });
        await db.held_carts.delete(draftUuid);
        await enqueue('held_cart', 'delete', draftUuid, { uuid: draftUuid });
    });

    window.dispatchEvent(new CustomEvent('cart:changed', { detail: { items: draft.items ?? [] } }));
    window.dispatchEvent(new CustomEvent('held:changed'));

    if (navigator.onLine) {
        syncNow();
    }

    return draft;
}

/** Hapus draft tanpa melanjutkan. */
export async function deleteHeldCart(draftUuid) {
    await db.transaction('rw', db.held_carts, db.outbox, async () => {
        await db.held_carts.delete(draftUuid);
        await enqueue('held_cart', 'delete', draftUuid, { uuid: draftUuid });
    });

    window.dispatchEvent(new CustomEvent('held:changed'));

    if (navigator.onLine) {
        syncNow();
    }
}
