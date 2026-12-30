import { addToCart, cartTotals, checkoutTotals, clearCart, dateInDays, discountLabel, formatRupiah, getCart, getCheckout, itemDiscountValue, itemKey, itemSubtotal, parseMoney, quickCashAmounts, removeItem, saveCheckout, setItemDiscount, setItemNote, setQty } from './pos-cart';
import { saveTransaction } from './pos-transaction';
import { initQuickCustomer } from './pos-customer';
import { deleteHeldCart, holdCart, listHeldCarts, resumeHeldCart } from './pos-hold';

/**
 * UI keranjang:
 * - Layar Kasir: klik kartu produk → tambah ke keranjang (atau buka pemilih varian).
 * - Layar Checkout: daftar item, stepper qty, ringkasan, bottom bar Proses Pembayaran.
 */
export function initPosCart() {
    const posScreen = document.querySelector('[data-pos-screen]');
    const checkoutScreen = document.querySelector('[data-checkout-screen]');

    if (posScreen) {
        initPosClicks(posScreen);
    }

    if (checkoutScreen) {
        initCheckoutScreen(checkoutScreen);
    }

    const refresh = async () => {
        if (checkoutScreen) {
            renderCheckout(checkoutScreen);
        }

        renderCartIndicators();
    };

    window.addEventListener('cart:changed', refresh);
    // Perubahan draft (tambah/lanjut/hapus) → perbarui badge bookmark.
    window.addEventListener('held:changed', renderHoldCount);
    refresh();
}

/** Badge jumlah di kartu produk, floating cart bar, dan badge tab Checkout. */
async function renderCartIndicators() {
    const items = await getCart();
    const { count, subtotal } = cartTotals(items);

    // Badge jumlah per produk (gabungan semua opsi varian).
    const counts = new Map();

    items.forEach((item) => {
        counts.set(item.product_uuid, (counts.get(item.product_uuid) ?? 0) + item.qty);
    });

    document.querySelectorAll('[data-pos-product]').forEach((card) => {
        const qty = counts.get(card.dataset.productUuid) ?? 0;
        const badge = card.querySelector('[data-pos-qty]');
        const plus = card.querySelector('[data-pos-plus]');

        if (! badge || ! plus) {
            return;
        }

        badge.textContent = qty;
        badge.classList.toggle('hidden', qty === 0);
        badge.classList.toggle('grid', qty > 0);
        plus.classList.toggle('hidden', qty > 0);
    });

    // Floating cart bar di layar Kasir.
    const bar = document.querySelector('[data-pos-cart-bar]');
    if (bar) {
        bar.classList.toggle('hidden', count === 0);
        bar.classList.toggle('flex', count > 0);
        bar.querySelector('[data-pos-cart-count]').textContent = count;
        bar.querySelector('[data-pos-cart-items]').textContent = `${count} item`;
        bar.querySelector('[data-pos-cart-total]').textContent = formatRupiah(subtotal);
    }

    // Badge jumlah di tab Checkout bottom nav.
    document.querySelectorAll('[data-nav-cart-count]').forEach((badge) => {
        badge.textContent = count > 99 ? '99+' : count;
        badge.classList.toggle('hidden', count === 0);
        badge.classList.toggle('grid', count > 0);
    });
    // Angka badge disembunyikan dari pembaca layar; jumlahnya dibacakan setelah nama tab.
    document.querySelectorAll('[data-nav-cart-label]').forEach((label) => {
        label.textContent = count > 0 ? `, ${count} item di keranjang` : '';
    });

    await renderHoldCount();
}

/** Badge jumlah draft tersimpan di tombol bookmark header Checkout. */
async function renderHoldCount() {
    const badge = document.querySelector('[data-hold-count]');

    if (! badge) {
        return;
    }

    const kasirId = Number(document.body.dataset.kasirId ?? 0);
    const drafts = await listHeldCarts(kasirId || null);
    const total = drafts.length;

    badge.textContent = total;
    badge.classList.toggle('hidden', total === 0);
    badge.classList.toggle('grid', total > 0);
}

/* ------------------------------- Layar Kasir ------------------------------- */

function initPosClicks(posScreen) {
    const picker = document.querySelector('[data-variant-picker]');
    const variantsData = readVariantsData();

    posScreen.addEventListener('click', async (event) => {
        const card = event.target.closest('[data-pos-product]');

        if (! card || card.disabled) {
            return;
        }

        const productUuid = card.dataset.productUuid;
        const variants = variantsData[productUuid] ?? [];

        if (variants.length > 0) {
            openVariantPicker(picker, card, variants);

            return;
        }

        await addProduct(card, {});
    });

    if (picker) {
        initVariantPicker(picker);
    }
}

/** Data varian (dari server) untuk produk yang punya varian — hanya ada bila perlu. */
function readVariantsData() {
    const node = document.querySelector('[data-variants-json]');

    if (! node) {
        return {};
    }

    try {
        return JSON.parse(node.textContent);
    } catch {
        return {};
    }
}

async function addProduct(card, extra) {
    const priceDelta = Number(extra.price_delta ?? 0);
    const replacePrice = extra.replace_price !== null && extra.replace_price !== undefined
        ? Number(extra.replace_price)
        : null;

    // Stok limit: produk bervarian → stok per opsi (PRD §E/§7), produk biasa → stok produk.
    const hasOptions = Array.isArray(extra.option_uuids) && extra.option_uuids.length > 0;
    const managed = card.dataset.productManageStock === '1';
    const stockLimit = hasOptions
        ? Number(extra.stock_limit) || 0
        : (managed ? Number(card.dataset.productStock) || 0 : 0);
    const status = card.dataset.productStatus;

    // Produk dengan manajemen stok: blokir kalau qty di keranjang sudah mencapai stok.
    if (stockLimit > 0) {
        const items = await getCart();
        const key = extra.option_uuids?.length
            ? itemKey(card.dataset.productUuid, extra.option_uuids)
            : itemKey(card.dataset.productUuid);
        const current = items.find((row) => row.key === key)?.qty ?? 0;

        if (current >= stockLimit) {
            showCartAlert(`Stok ${card.dataset.productName} hanya ${stockLimit} ${card.dataset.productUnit}.`);

            return false;
        }
    } else if (status === 'empty' && ! hasOptions) {
        showCartAlert(`Stok ${card.dataset.productName} habis.`);

        return false;
    }

    await addToCart({
        product_uuid: card.dataset.productUuid,
        product_id: Number(card.dataset.productId),
        name: card.dataset.productName,
        price: replacePrice ?? Number(card.dataset.productPrice) + priceDelta,
        base_price: Number(card.dataset.productPrice),
        unit: card.dataset.productUnit,
        stock_limit: stockLimit,
        variant_label: extra.label ?? '',
        variant_option_uuids: extra.option_uuids ?? [],
        category_name: card.dataset.productCategoryName ?? '',
        cost_price: card.dataset.productCost !== '' ? Number(card.dataset.productCost) : null,
        key: extra.key,
    });

    return true;
}

/** Toast singkat (mis. "Stok hanya 3 pcs"). Tampil di atas, bekerja di Kasir & Checkout. */
function showCartAlert(message) {
    let host = document.querySelector('[data-cart-alert]');

    if (! host) {
        host = document.createElement('div');
        host.setAttribute('data-cart-alert', '');
        host.setAttribute('role', 'alert');
        host.className = 'fixed inset-x-3 top-16 z-[70] mx-auto hidden max-w-3xl rounded-[var(--radius-md)] bg-[var(--color-danger)] px-3.5 py-2.5 text-center text-sm font-medium text-white shadow-lg';
        document.body.appendChild(host);
    }

    host.textContent = message;
    host.classList.remove('hidden');
    window.clearTimeout(showCartAlert._timer);
    showCartAlert._timer = window.setTimeout(() => host.classList.add('hidden'), 2200);
}

/* ---------------------------- Pemilih varian ---------------------------- */

function openVariantPicker(picker, card, variants) {
    if (! picker) {
        return;
    }

    picker._card = card;
    picker._variants = variants;

    const managesStock = card.dataset.productManageStock === '1';

    const title = picker.querySelector('[data-variant-picker-title]');
    title.textContent = card.dataset.productName;

    const body = picker.querySelector('[data-variant-picker-body]');
    body.innerHTML = '';

    variants.forEach((variant) => {
        const group = document.createElement('div');
        group.className = 'mb-3';

        const heading = document.createElement('div');
        heading.className = 'mb-2 flex items-baseline justify-between gap-3';

        const label = document.createElement('p');
        label.className = 'min-w-0 truncate text-sm font-semibold';
        label.textContent = variant.name;

        const rule = document.createElement('p');
        rule.className = 'shrink-0 text-xs text-[var(--color-text-muted)]';
        rule.textContent = `${variant.is_required ? 'Wajib' : 'Opsional'}, ${variant.allow_multiple ? 'bisa lebih dari satu' : 'pilih satu'}`;

        heading.append(label, rule);
        group.appendChild(heading);

        const optionsWrap = document.createElement('div');
        optionsWrap.className = 'grid grid-cols-3 gap-2 sm:grid-cols-4';

        variant.options.forEach((option) => {
            const input = document.createElement('input');
            input.type = variant.allow_multiple ? 'checkbox' : 'radio';
            input.name = `variant-${variant.uuid}`;
            input.value = option.uuid;
            input.id = `variant-${variant.uuid}-${option.uuid}`;
            input.className = 'sr-only peer';

            const optionLabel = document.createElement('label');
            optionLabel.htmlFor = input.id;
            optionLabel.dataset.optionUuid = option.uuid;
            optionLabel.dataset.optionPrice = option.price ?? '';
            optionLabel.dataset.optionCost = option.cost_price ?? '';
            optionLabel.dataset.optionStock = option.stock ?? '';
            optionLabel.dataset.optionLabel = option.label;
            optionLabel.dataset.variantName = variant.name;
            optionLabel.dataset.variantId = variant.uuid;
            optionLabel.dataset.priceMode = variant.price_mode;
            optionLabel.dataset.allowMultiple = variant.allow_multiple ? '1' : '0';
            optionLabel.className = 'flex min-h-14 w-full cursor-pointer flex-col items-center justify-center gap-0.5 rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-2 py-2 text-center text-[var(--color-text)] peer-checked:border-[var(--color-primary-600)] peer-checked:bg-[var(--color-primary-50)] peer-checked:text-[var(--color-primary-700)] peer-checked:ring-1 peer-checked:ring-[var(--color-primary-600)] peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-[var(--color-primary-600)]';
            const optionName = document.createElement('span');
            optionName.className = 'max-w-full break-words text-sm font-semibold';
            optionName.textContent = option.label;
            optionLabel.appendChild(optionName);

            if (managesStock) {
                const stock = Number(option.stock ?? 0);
                const stockText = document.createElement('span');
                stockText.className = 'text-xs opacity-70';
                stockText.textContent = stock > 0 ? `Stok ${stock}` : 'Habis';
                optionLabel.appendChild(stockText);
            }

            // Opsi tanpa stok tidak bisa dipilih (hanya bila produk memakai manajemen stok).
            if (managesStock && Number(option.stock ?? 0) <= 0) {
                input.disabled = true;
                optionLabel.classList.replace('cursor-pointer', 'cursor-not-allowed');
                optionLabel.classList.add('opacity-50');
                optionLabel.title = 'Stok opsi habis';
            }

            // Tiap opsi dibungkus sendiri: `peer-checked` berlaku ke semua saudara sesudah
            // input, jadi tanpa pembungkus opsi berikutnya ikut tampak terpilih.
            const item = document.createElement('span');
            item.className = 'flex';
            item.append(input, optionLabel);
            optionsWrap.appendChild(item);
        });

        group.appendChild(optionsWrap);
        body.appendChild(group);
    });

    picker.classList.remove('hidden');
}

function initVariantPicker(picker) {
    const close = () => picker.classList.add('hidden');

    picker.querySelectorAll('[data-variant-picker-close]').forEach((el) => {
        el.addEventListener('click', close);
    });

    picker.querySelector('[data-variant-picker-confirm]')?.addEventListener('click', async () => {
        const card = picker._card;
        const selected = [...picker.querySelectorAll('input:checked')].map((input) => {
            const label = picker.querySelector(`label[for="${input.id}"]`);

            return {
                uuid: input.value,
                label: label?.dataset.optionLabel ?? '',
                price: label?.dataset.optionPrice,
                priceMode: label?.dataset.priceMode,
                variantName: label?.dataset.variantName,
                stock: label?.dataset.optionStock,
            };
        });

        const missing = (picker._variants ?? []).find(
            (variant) => variant.is_required && ! picker.querySelector(`input[name="variant-${variant.uuid}"]:checked`),
        );

        if (missing) {
            showCartAlert(`Pilih ${missing.name} dulu.`);

            return;
        }

        if (selected.length === 0) {
            showCartAlert('Pilih minimal satu opsi.');

            return;
        }

        // Stok terbatas pada salah satu opsi terpilih → batasi qty keranjang.
        // Hanya berlaku bila produk memakai manajemen stok; ambil stok terkecil
        // di antara opsi terpilih (kombinasi multi-opsi).
        const managesStock = card.dataset.productManageStock === '1';
        const limitedStocks = selected
            .map((s) => Number(s.stock))
            .filter((value) => Number.isFinite(value) && value >= 0);
        const optionStockLimit = managesStock && limitedStocks.length > 0
            ? Math.min(...limitedStocks)
            : 0;

        // Tipe harga: `replace` → ganti harga utama; `add` → tambah ke harga utama.
        const replace = selected.filter((s) => s.priceMode === 'replace');
        const additive = selected.filter((s) => s.priceMode === 'add');

        const extra = {
            label: selected.map((s) => `${s.variantName}: ${s.label}`).join(', '),
            option_uuids: selected.map((s) => s.uuid),
            replace_price: replace.length > 0 ? Number(replace[0].price) : null,
            price_delta: additive.reduce((sum, s) => sum + Number(s.price || 0), 0),
            stock_limit: optionStockLimit,
        };

        await addProduct(card, extra);
        close();
    });
}

/* ------------------------------- Checkout ------------------------------- */

/**
 * Modal konfirmasi bergaya sama dengan modal "Keluar dari Akun?".
 * @returns {Promise<boolean>} true bila pengguna menekan tombol konfirmasi.
 */
export function confirmDialog({ title = 'Hapus Item?', message = '', confirmLabel = 'Hapus' } = {}) {
    const modal = document.querySelector('[data-confirm-modal]');

    if (! modal) {
        return Promise.resolve(window.confirm(message || title));
    }

    modal.querySelector('[data-confirm-title]').textContent = title;
    modal.querySelector('[data-confirm-message]').textContent = message;
    modal.querySelector('[data-confirm-ok]').textContent = confirmLabel;

    modal.classList.remove('hidden');
    modal.classList.add('flex');

    return new Promise((resolve) => {
        const controller = new AbortController();

        const done = (result) => {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            controller.abort();
            resolve(result);
        };

        modal.querySelector('[data-confirm-ok]')
            .addEventListener('click', () => done(true), { signal: controller.signal });

        modal.querySelectorAll('[data-confirm-cancel]').forEach((el) => {
            el.addEventListener('click', () => done(false), { signal: controller.signal });
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                done(false);
            }
        }, { signal: controller.signal });
    });
}

function initCheckoutScreen(checkoutScreen) {
    const paymentSheet = document.querySelector('[data-payment-sheet]');
    const menuSheet = document.querySelector('[data-checkout-menu]');
    const itemDiscountSheet = document.querySelector('[data-item-discount-sheet]');
    const itemNoteSheet = document.querySelector('[data-item-note-sheet]');
    const holdSheet = document.querySelector('[data-hold-sheet]');

    const kasirId = Number(document.body.dataset.kasirId ?? 0);

    initQuickCustomer(paymentSheet);

    const openItemDiscountSheet = (key, name, discountUuid = '') => {
        if (! itemDiscountSheet) {
            return;
        }

        itemDiscountSheet._key = key;
        itemDiscountSheet.querySelector('[data-item-discount-product]').textContent = name ?? '';
        itemDiscountSheet.querySelectorAll('[data-item-discount-option]').forEach((option) => {
            option.setAttribute('aria-pressed', String(option.dataset.discountUuid === discountUuid));
        });
        itemDiscountSheet.classList.remove('hidden');
    };

    itemDiscountSheet?.querySelectorAll('[data-item-discount-close]').forEach((el) => {
        el.addEventListener('click', () => itemDiscountSheet.classList.add('hidden'));
    });

    const openItemNoteSheet = (key, name, note) => {
        if (! itemNoteSheet) {
            return;
        }

        itemNoteSheet._key = key;
        itemNoteSheet.querySelector('[data-item-note-product]').textContent = name ?? '';
        itemNoteSheet.querySelector('[data-item-note-input]').value = note ?? '';
        const removeButton = itemNoteSheet.querySelector('[data-item-note-remove]');
        removeButton.classList.toggle('hidden', ! note);
        removeButton.classList.toggle('inline-flex', Boolean(note));
        itemNoteSheet.classList.remove('hidden');
        itemNoteSheet.querySelector('[data-item-note-input]')?.focus();
    };

    const closeItemNoteSheet = () => itemNoteSheet?.classList.add('hidden');

    itemNoteSheet?.querySelectorAll('[data-item-note-close], [data-item-note-cancel]').forEach((el) => {
        el.addEventListener('click', closeItemNoteSheet);
    });

    itemNoteSheet?.querySelector('[data-item-note-save]')?.addEventListener('click', async () => {
        const value = itemNoteSheet.querySelector('[data-item-note-input]')?.value ?? '';

        await setItemNote(itemNoteSheet._key, value);
        closeItemNoteSheet();
    });

    itemNoteSheet?.querySelector('[data-item-note-remove]')?.addEventListener('click', async () => {
        await setItemNote(itemNoteSheet._key, '');
        closeItemNoteSheet();
    });

    const openSheet = (sheet) => {
        if (sheet) {
            sheet.classList.remove('hidden');
        }
    };

    const closeSheet = (sheet) => {
        if (sheet) {
            sheet.classList.add('hidden');
        }
    };

    // Bottom bar → buka sheet pembayaran / menu lain.
    checkoutScreen.querySelector('[data-checkout-pay-open]')?.addEventListener('click', () => openSheet(paymentSheet));
    checkoutScreen.querySelector('[data-checkout-menu-open]')?.addEventListener('click', () => openSheet(menuSheet));

    paymentSheet?.querySelectorAll('[data-payment-sheet-close]').forEach((el) => {
        el.addEventListener('click', () => closeSheet(paymentSheet));
    });

    menuSheet?.querySelectorAll('[data-checkout-menu-close]').forEach((el) => {
        el.addEventListener('click', () => closeSheet(menuSheet));
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeSheet(paymentSheet);
            closeSheet(menuSheet);
            closeSheet(holdSheet);
            closeItemNoteSheet();
            closeItemMenus();
        }
    });

    // ---- Hold draft (Tahan keranjang) ----
    const renderHoldList = async () => {
        if (! holdSheet) {
            return;
        }

        const drafts = await listHeldCarts(kasirId);
        const list = holdSheet.querySelector('[data-hold-list]');
        const empty = holdSheet.querySelector('[data-hold-empty]');
        const current = holdSheet.querySelector('[data-hold-current]');

        list.innerHTML = '';
        empty?.classList.toggle('hidden', drafts.length > 0);

        // Form "simpan keranjang saat ini" hanya muncul kalau keranjang berisi.
        const cartItems = await getCart();
        if (current) {
            current.classList.toggle('hidden', cartItems.length === 0);
        }

        drafts.forEach((draft) => {
            const row = document.createElement('li');
            row.className = 'flex items-center gap-2 rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] p-3';
            row.dataset.holdUuid = draft.uuid;

            const info = document.createElement('div');
            info.className = 'min-w-0 flex-1';
            info.innerHTML = `
                <p class="truncate text-sm font-semibold"></p>
                <p class="mt-0.5 truncate text-xs text-[var(--color-text-muted)]"></p>
            `;
            info.querySelector('p').textContent = draft.label || 'Draft';
            info.querySelectorAll('p')[1].textContent =
                `${draft.item_count ?? (draft.items?.length ?? 0)} item • ${formatRupiah(draft.total)} • ${new Date(draft.created_at).toLocaleString('id-ID', { day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit' })}`;

            const resume = document.createElement('button');
            resume.type = 'button';
            resume.className = 'shrink-0 rounded-[var(--radius-md)] bg-[var(--color-primary-600)] px-3 py-2 text-xs font-semibold text-white';
            resume.textContent = 'Lanjutkan';
            resume.dataset.holdResume = '';

            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'grid h-11 w-11 shrink-0 place-items-center rounded-full bg-[var(--color-danger-bg)] text-[var(--color-danger)]';
            remove.setAttribute('aria-label', `Hapus draft ${draft.label ?? ''}`);
            remove.dataset.holdDelete = '';
            remove.innerHTML = '<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16"/><path d="M9 7V5h6v2"/><path d="M6 7l1 13h10l1-13"/></svg>';

            row.append(info, resume, remove);
            list.appendChild(row);
        });
    };

    const openHoldSheet = async () => {
        await renderHoldList();
        openSheet(holdSheet);
    };

    // Tombol bookmark di header + menu "Tahan" → buka sheet hold.
    document.querySelectorAll('[data-hold-open]').forEach((button) => {
        button.addEventListener('click', openHoldSheet);
    });

    holdSheet?.querySelectorAll('[data-hold-close]').forEach((el) => {
        el.addEventListener('click', () => closeSheet(holdSheet));
    });

    holdSheet?.querySelector('[data-hold-save]')?.addEventListener('click', async () => {
        const label = holdSheet.querySelector('[data-hold-label]')?.value?.trim() || null;

        try {
            await holdCart({ kasirId, label });

            if (holdSheet.querySelector('[data-hold-label]')) {
                holdSheet.querySelector('[data-hold-label]').value = '';
            }

            closeSheet(holdSheet);
            closeSheet(paymentSheet);
        } catch (error) {
            showCartAlert(error.message ?? 'Gagal menyimpan draft.');
        }
    });

    holdSheet?.querySelector('[data-hold-list]')?.addEventListener('click', async (event) => {
        const row = event.target.closest('[data-hold-uuid]');

        if (! row) {
            return;
        }

        const draftUuid = row.dataset.holdUuid;

        if (event.target.closest('[data-hold-resume]')) {
            if ((await getCart()).length > 0) {
                const replace = await confirmDialog({
                    title: 'Ganti Keranjang?',
                    message: 'Keranjang saat ini akan diganti isi draft. Tekan Batal lalu "Tahan Keranjang" kalau ingin menyimpannya dulu.',
                    confirmLabel: 'Ganti',
                });

                if (! replace) {
                    return;
                }
            }

            try {
                await resumeHeldCart(draftUuid);
                closeSheet(holdSheet);
                window.location.href = document.body.dataset.checkoutUrl || '/checkout';
            } catch (error) {
                showCartAlert(error.message ?? 'Gagal melanjutkan draft.');
            }

            return;
        }

        if (event.target.closest('[data-hold-delete]')) {
            const ok = await confirmDialog({
                title: 'Hapus Draft?',
                message: 'Draft keranjang akan dihapus dan tidak bisa dikembalikan.',
                confirmLabel: 'Hapus',
            });

            if (ok) {
                await deleteHeldCart(draftUuid);
                await renderHoldList();
            }
        }
    });

    // Menu lain: Cetak Pesanan (print daftar keranjang); Tahan buka sheet hold.
    menuSheet?.querySelectorAll('[data-checkout-menu-item]').forEach((item) => {
        item.addEventListener('click', async () => {
            const action = item.dataset.checkoutMenuItem;

            if (action === 'print') {
                closeSheet(menuSheet);
                window.print();

                return;
            }

            if (action === 'hold') {
                closeSheet(menuSheet);
                await openHoldSheet();

                return;
            }

            const notice = menuSheet.querySelector('[data-checkout-menu-notice]');
            if (notice) {
                notice.textContent = 'Download struk tersedia setelah transaksi disimpan.';
                notice.classList.remove('hidden');
            }
        });
    });

    // Kosongkan keranjang (dengan konfirmasi modal).
    checkoutScreen.closest('body')?.querySelectorAll('[data-checkout-clear]').forEach((button) => {
        button.addEventListener('click', async () => {
            const ok = await confirmDialog({
                title: 'Hapus Semua Item?',
                message: 'Semua item di keranjang akan dihapus. Tindakan ini tidak bisa dibatalkan.',
                confirmLabel: 'Hapus Semua',
            });

            if (ok) {
                await clearCart();
            }
        });
    });

    // Menu titik tiga per item: hanya satu yang terbuka, tutup saat klik di tempat lain.
    const closeItemMenus = (except = null) => {
        checkoutScreen.querySelectorAll('[data-item-menu]').forEach((menu) => {
            if (menu !== except) {
                menu.classList.add('hidden');
                menu.previousElementSibling?.setAttribute('aria-expanded', 'false');
            }
        });
    };

    document.addEventListener('click', (event) => {
        const toggle = event.target.closest('[data-item-menu-open]');
        const menu = toggle?.nextElementSibling ?? null;

        closeItemMenus(menu);

        if (menu) {
            const hidden = menu.classList.toggle('hidden');
            toggle.setAttribute('aria-expanded', String(! hidden));
        }
    });

    // Item keranjang: qty + hapus.
    checkoutScreen.addEventListener('click', async (event) => {
        const row = event.target.closest('[data-cart-row]');

        if (! row) {
            return;
        }

        const key = row.dataset.cartKey;

        if (event.target.closest('[data-item-inc]')) {
            const items = await getCart();
            const entry = items.find((item) => item.key === key);
            const limit = Number(entry?.stock_limit) || 0;

            if (limit > 0 && Number(entry.qty) >= limit) {
                showCartAlert(`Stok ${entry.name} hanya ${limit} ${entry.unit || 'pcs'}.`);

                return;
            }

            await setQty(key, Number(row.dataset.qty) + 1);
        }

        if (event.target.closest('[data-item-dec]')) {
            const nextQty = Number(row.dataset.qty) - 1;

            // Item terakhir: konfirmasi dulu sebelum dihapus dari keranjang.
            if (nextQty <= 0) {
                const ok = await confirmDialog({
                    title: 'Hapus Item?',
                    message: `${row.dataset.itemName} akan dihapus dari keranjang. Tindakan ini tidak bisa dibatalkan.`,
                    confirmLabel: 'Hapus',
                });

                if (! ok) {
                    return;
                }
            }

            await setQty(key, nextQty);
        }

        if (event.target.closest('[data-item-remove]')) {
            await removeItem(key);
        }

        if (event.target.closest('[data-item-reset]')) {
            await setItemDiscount(key, null);
            await setItemNote(key, '');
        }

        if (event.target.closest('[data-item-discount-open]')) {
            const items = await getCart();
            const entry = items.find((item) => item.key === row.dataset.cartKey);

            openItemDiscountSheet(row.dataset.cartKey, row.dataset.itemName, entry?.discount_uuid ?? '');
        }

        if (event.target.closest('[data-item-note-open]')) {
            const items = await getCart();
            const entry = items.find((item) => item.key === row.dataset.cartKey);

            openItemNoteSheet(row.dataset.cartKey, row.dataset.itemName, entry?.notes ?? '');
        }
    });

    // Edit jumlah langsung lewat input angka.
    checkoutScreen.addEventListener('change', async (event) => {
        const input = event.target.closest('[data-item-qty-input]');

        if (! input) {
            return;
        }

        const row = input.closest('[data-cart-row]');
        const key = row.dataset.cartKey;
        const qty = parseInt(input.value, 10);
        const items = await getCart();
        const entry = items.find((item) => item.key === key);
        const limit = Number(entry?.stock_limit) || 0;

        // Melebihi stok → tolak, kembalikan ke jumlah sebelumnya.
        if (limit > 0 && Number.isFinite(qty) && qty > limit) {
            showCartAlert(`Stok ${entry.name} hanya ${limit} ${entry.unit || 'pcs'}.`);
            input.value = row.dataset.qty;

            return;
        }

        if (qty <= 0) {
            const ok = await confirmDialog({
                title: 'Hapus Item?',
                message: `${row.dataset.itemName} akan dihapus dari keranjang. Tindakan ini tidak bisa dibatalkan.`,
                confirmLabel: 'Hapus',
            });

            if (! ok) {
                input.value = row.dataset.qty;

                return;
            }
        }

        await setQty(key, Number.isFinite(qty) ? qty : 1);
    });

    // Diskon per item: pilih dari master diskon.
    itemDiscountSheet?.querySelectorAll('[data-item-discount-option]').forEach((option) => {
        option.addEventListener('click', async () => {
            const uuid = option.dataset.discountUuid || null;

            await setItemDiscount(itemDiscountSheet._key, uuid ? {
                uuid,
                name: option.dataset.discountName,
                type: option.dataset.discountType,
                value: Number(option.dataset.discountValue),
            } : null);

            closeSheet(itemDiscountSheet);
        });
    });

    // Pilih diskon dari master → simpan ke state checkout.
    paymentSheet?.querySelector('[data-checkout-discount]')?.addEventListener('change', async (event) => {
        const option = event.target.selectedOptions[0];

        await saveCheckout({
            discount_uuid: option.value || null,
            discount_name: option.value ? option.dataset.name : null,
            discount_type: option.value ? option.dataset.type : null,
            discount_value: option.value ? Number(option.dataset.value) : 0,
        });
    });

    // Metode bayar → tampilkan/sembunyikan input uang bayar (tunai saja).
    paymentSheet?.querySelectorAll('[data-checkout-method]').forEach((radio) => {
        radio.addEventListener('change', async () => {
            await saveCheckout({ payment_method: radio.value });
        });
    });

    paymentSheet?.querySelector('[data-checkout-due]')?.addEventListener('change', async (event) => {
        await saveCheckout({ due_date: event.target.value });
    });

    paymentSheet?.querySelectorAll('[data-checkout-due-days]').forEach((chip) => {
        chip.addEventListener('click', async () => {
            const due = dateInDays(Number(chip.dataset.checkoutDueDays));
            paymentSheet.querySelector('[data-checkout-due]').value = due;
            await saveCheckout({ due_date: due });
        });
    });

    paymentSheet?.querySelector('[data-checkout-note]')?.addEventListener('input', async (event) => {
        paymentSheet.querySelector('[data-checkout-error]')?.classList.add('hidden');
        await saveCheckout({ payment_note: event.target.value });
    });

    // Uang bayar → hitung kembalian real-time.
    paymentSheet?.querySelector('[data-checkout-paid]')?.addEventListener('input', async (event) => {
        const amount = parseMoney(event.target.value);
        event.target.value = amount ? amount.toLocaleString('id-ID') : '';

        await saveCheckout({ paid_amount: amount });
    });

    paymentSheet?.querySelector('[data-checkout-quick]')?.addEventListener('click', async (event) => {
        const chip = event.target.closest('[data-amount]');

        if (! chip) {
            return;
        }

        const amount = Number(chip.dataset.amount);
        // Isi langsung: di iOS tombol tidak mengambil fokus, jadi render melewati input ini.
        paymentSheet.querySelector('[data-checkout-paid]').value = amount.toLocaleString('id-ID');

        await saveCheckout({ paid_amount: amount });
    });

    // Simpan transaksi → tulis ke IndexedDB + outbox, kosongkan keranjang, buka struk.
    paymentSheet?.querySelector('[data-checkout-save]')?.addEventListener('click', async () => {
        const errorBox = paymentSheet.querySelector('[data-checkout-error]');
        const saveButton = paymentSheet.querySelector('[data-checkout-save]');
        const customerSelect = paymentSheet.querySelector('[data-checkout-customer]');

        errorBox?.classList.add('hidden');

        if (saveButton.disabled) {
            return;
        }

        saveButton.disabled = true;

        try {
            const transaction = await saveTransaction({
                kasirId: Number(document.body.dataset.kasirId ?? 0),
                customerUuid: customerSelect?.value || null,
            });

            const receiptUrl = (document.body.dataset.receiptUrlTemplate || '/receipts/__INVOICE__')
                .replace('__INVOICE__', encodeURIComponent(transaction.invoice_no));
            window.location.href = receiptUrl;
        } catch (error) {
            if (errorBox) {
                errorBox.textContent = error.message ?? 'Gagal menyimpan transaksi.';
                errorBox.classList.remove('hidden');
            }

            saveButton.disabled = false;
        }
    });
}

async function renderCheckout(checkoutScreen) {
    const items = await getCart();
    const { count, subtotal } = cartTotals(items);
    const empty = checkoutScreen.querySelector('[data-cart-empty]');
    const content = checkoutScreen.querySelector('[data-cart-content]');
    const list = checkoutScreen.querySelector('[data-cart-items]');
    const bar = checkoutScreen.querySelector('[data-checkout-bar]');
    const template = document.querySelector('[data-cart-item-template]');
    const paymentSheet = document.querySelector('[data-payment-sheet]');

    const isEmpty = items.length === 0;

    empty.classList.toggle('hidden', ! isEmpty);
    empty.classList.toggle('flex', isEmpty);
    content.classList.toggle('hidden', isEmpty);
    content.classList.toggle('flex', ! isEmpty);
    bar?.classList.toggle('hidden', isEmpty);
    bar?.classList.toggle('block', ! isEmpty);

    // Tombol "Hapus Semua" hanya relevan kalau ada item.
    document.querySelectorAll('[data-checkout-clear]').forEach((button) => {
        button.classList.toggle('hidden', isEmpty);
        button.classList.toggle('inline-flex', ! isEmpty);
    });


    list.innerHTML = '';

    items.forEach((item) => {
        const row = template.content.firstElementChild.cloneNode(true);

        row.dataset.cartKey = item.key;
        row.dataset.qty = item.qty;
        row.dataset.itemName = item.name;

        row.querySelector('[data-item-name]').textContent = item.name;
        row.querySelector('[data-item-unitprice]').textContent = formatRupiah(item.price);

        const qtyInput = row.querySelector('[data-item-qty-input]');
        qtyInput.value = item.qty;
        if (item.stock_limit > 0) {
            qtyInput.max = item.stock_limit;
        }

        const meta = [item.category_name, item.variant_label].filter(Boolean).join(' - ');
        const metaEl = row.querySelector('[data-item-meta]');
        metaEl.textContent = meta;
        metaEl.classList.toggle('hidden', ! meta);

        row.querySelector('[data-item-price]').textContent = formatRupiah(itemSubtotal(item));

        // Baris "Diskon item:" per item (muncul hanya kalau ada diskon).
        const itemDiscount = itemDiscountValue(item);
        const grossEl = row.querySelector('[data-item-gross]');
        grossEl.textContent = formatRupiah(item.price * item.qty);
        grossEl.classList.toggle('hidden', itemDiscount <= 0);

        const itemDiscountRow = row.querySelector('[data-item-discount-row]');
        const itemDiscountAmount = row.querySelector('[data-item-discount-amount]');

        itemDiscountRow?.classList.toggle('hidden', itemDiscount <= 0);
        itemDiscountRow?.classList.toggle('flex', itemDiscount > 0);
        if (itemDiscountAmount) {
            itemDiscountAmount.textContent = [discountLabel(item.discount_name, item.discount_type, item.discount_value), '-' + formatRupiah(itemDiscount)].filter(Boolean).join(' ');
        }

        // Sama seperti catatan: "Ubah" kalau sudah terpasang. Nama diskon ada di baris kartu.
        const discountButton = row.querySelector('[data-item-discount-label]');
        discountButton.textContent = item.discount_uuid && itemDiscount > 0 ? 'Ubah Diskon' : 'Tambahkan Diskon';

        const image = row.querySelector('[data-item-image]');
        image.textContent = item.name.slice(0, 2).toUpperCase();

        row.querySelector('[data-item-reset]').disabled = ! item.discount_uuid && ! item.notes;

        // Catatan per item (muncul hanya kalau diisi).
        const noteEl = row.querySelector('[data-item-note]');
        noteEl.textContent = item.notes ? `Catatan: ${item.notes}` : '';
        noteEl.classList.toggle('hidden', ! item.notes);

        const noteLabel = row.querySelector('[data-item-note-label]');
        if (noteLabel) {
            noteLabel.textContent = item.notes ? 'Ubah Catatan' : 'Tambah Catatan';
        }

        list.appendChild(row);
    });

    // Subtotal = jumlah harga kotor; diskon item ditampilkan di baris terpisah.
    const grossSubtotal = items.reduce((sum, item) => sum + item.price * item.qty, 0);
    const itemDiscountTotal = items.reduce((sum, item) => sum + itemDiscountValue(item), 0);
    const netSubtotal = items.reduce((sum, item) => sum + itemSubtotal(item), 0);

    checkoutScreen.querySelector('[data-cart-subtotal]').textContent = formatRupiah(grossSubtotal);

    const itemDiscountRow = checkoutScreen.querySelector('[data-checkout-item-discount-row]');
    const itemDiscountAmount = checkoutScreen.querySelector('[data-checkout-item-discount-amount]');

    itemDiscountRow?.classList.toggle('hidden', itemDiscountTotal <= 0);
    itemDiscountRow?.classList.toggle('flex', itemDiscountTotal > 0);
    if (itemDiscountAmount) {
        itemDiscountAmount.textContent = '-' + formatRupiah(itemDiscountTotal);
    }

    // Diskon checkout + total + kembalian.
    const checkout = await getCheckout();
    const { discountValue, total } = checkoutTotals(netSubtotal, checkout);

    checkoutScreen.querySelector('[data-cart-total]').textContent = formatRupiah(total);

    const discountRow = checkoutScreen.querySelector('[data-checkout-discount-row]');
    const discountAmount = checkoutScreen.querySelector('[data-checkout-discount-amount]');

    discountRow?.classList.toggle('hidden', discountValue <= 0);
    discountRow?.classList.toggle('flex', discountValue > 0);
    if (discountAmount) {
        discountAmount.textContent = '-' + formatRupiah(discountValue);
    }

    // Subtotal hanya perlu kalau ada potongan; tanpa itu nilainya sama dengan Total.
    const subtotalRow = checkoutScreen.querySelector('[data-checkout-subtotal-row]');
    const hasCut = itemDiscountTotal > 0 || discountValue > 0;
    subtotalRow?.classList.toggle('hidden', ! hasCut);
    subtotalRow?.classList.toggle('flex', hasCut);

    if (! paymentSheet) {
        return;
    }

    const discountSelect = paymentSheet.querySelector('[data-checkout-discount]');
    if (discountSelect && discountSelect.value !== (checkout.discount_uuid ?? '')) {
        discountSelect.value = checkout.discount_uuid ?? '';
    }

    paymentSheet.querySelectorAll('[data-checkout-method]').forEach((radio) => {
        radio.checked = radio.value === checkout.payment_method;
    });

    const sheetTotal = paymentSheet.querySelector('[data-checkout-sheet-total]');
    if (sheetTotal) {
        sheetTotal.textContent = formatRupiah(total);
    }

    const isCash = checkout.payment_method === 'tunai';
    const isQris = checkout.payment_method === 'qris';
    const cashBlock = paymentSheet.querySelector('[data-checkout-cash]');
    const paidInput = paymentSheet.querySelector('[data-checkout-paid]');
    const changeEl = paymentSheet.querySelector('[data-checkout-change]');

    const isOther = checkout.payment_method === 'lainnya';
    const isDebt = checkout.payment_method === 'kasbon';
    paymentSheet.querySelector('[data-checkout-note-box]')?.classList.toggle('hidden', ! isOther && ! isDebt);
    paymentSheet.querySelector('[data-checkout-note-required]')?.classList.toggle('hidden', ! isOther);
    const noteLabel = paymentSheet.querySelector('[data-checkout-note-label]');
    if (noteLabel) {
        noteLabel.textContent = isDebt ? 'Keterangan (Opsional)' : 'Keterangan Pembayaran';
        paymentSheet.querySelector('[data-checkout-note]').placeholder = isDebt ? 'Contoh: bayar setelah gajian' : 'Contoh: DANA, voucher, barter';
    }

    paymentSheet.querySelector('[data-checkout-due-box]')?.classList.toggle('hidden', ! isDebt);
    const due = checkout.due_date || dateInDays(7);
    const dueInput = paymentSheet.querySelector('[data-checkout-due]');
    if (dueInput) {
        dueInput.min = dateInDays(0);
        if (document.activeElement !== dueInput) {
            dueInput.value = due;
        }
    }
    paymentSheet.querySelectorAll('[data-checkout-due-days]').forEach((chip) => {
        chip.setAttribute('aria-pressed', String(dateInDays(Number(chip.dataset.checkoutDueDays)) === due));
    });
    const noteInput = paymentSheet.querySelector('[data-checkout-note]');
    if (noteInput && document.activeElement !== noteInput) {
        noteInput.value = checkout.payment_note ?? '';
    }

    cashBlock?.classList.toggle('hidden', ! isCash);
    cashBlock?.classList.toggle('flex', isCash);

    // Panel QRIS hanya tampil saat metode QRIS dipilih (bila QRIS aktif di Pengaturan).
    const qrisBlock = paymentSheet.querySelector('[data-checkout-qris]');
    if (qrisBlock) {
        qrisBlock.classList.toggle('hidden', ! isQris);
        qrisBlock.classList.toggle('flex', isQris);

        const qrisTotal = qrisBlock.querySelector('[data-checkout-qris-total]');
        if (qrisTotal) {
            qrisTotal.textContent = formatRupiah(total);
        }
    }

    if (paidInput && document.activeElement !== paidInput) {
        paidInput.value = checkout.paid_amount ? Number(checkout.paid_amount).toLocaleString('id-ID') : '';
    }

    paymentSheet.querySelector('[data-checkout-quick]')?.replaceChildren(...quickCashAmounts(total).map((amount, index) => {
        const chip = document.createElement('button');
        const selected = Number(checkout.paid_amount) === amount;
        chip.type = 'button';
        chip.className = `min-h-11 rounded-[var(--radius-md)] text-[13px] font-semibold tabular-nums ring-1 ${selected ? 'bg-[var(--color-primary-50)] text-[var(--color-primary-700)] ring-[var(--color-primary-600)]' : 'bg-[var(--color-bg)] ring-[var(--color-border)]'}`;
        chip.setAttribute('aria-pressed', String(selected));
        chip.dataset.amount = amount;
        chip.textContent = index === 0 ? 'Uang Pas' : formatRupiah(amount);

        return chip;
    }));

    // Non-tunai dianggap pas (paid = total) → kembalian 0.
    const paid = isCash ? Number(checkout.paid_amount) || 0 : total;
    // Uang yang sudah diketik tapi belum cukup ditampilkan sebagai "Kurang", bukan "Kembalian Rp0".
    const isShort = isCash && paid > 0 && paid < total;

    if (changeEl) {
        changeEl.textContent = formatRupiah(Math.abs(isShort ? total - paid : Math.max(0, paid - total)));
        changeEl.classList.toggle('text-[var(--color-danger)]', isShort);
        changeEl.classList.toggle('text-[var(--color-success)]', paid >= total);
    }

    const changeLabel = paymentSheet.querySelector('[data-checkout-change-label]');
    if (changeLabel) {
        changeLabel.textContent = isShort ? 'Kurang' : 'Kembalian';
    }

    // Kasbon wajib pilih pelanggan (piutang butuh nama).
    const customerHint = paymentSheet.querySelector('[data-checkout-customer-hint]');
    if (customerHint) {
        const isKasbon = checkout.payment_method === 'kasbon';
        customerHint.textContent = isKasbon ? '(Wajib untuk kasbon)' : '(Opsional)';
        customerHint.classList.toggle('text-[var(--color-danger)]', isKasbon);
    }
}
