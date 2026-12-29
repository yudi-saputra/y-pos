import { db } from './pos-offline';

/**
 * Grid produk layar Kasir yang dirender dari IndexedDB (docs/04-ARCHITECTURE.md §3).
 *
 * - Paint pertama tetap HTML dari server (PosController).
 * - Setelah data lokal tersedia (hasil pull / transaksi offline), grid diisi ulang
 *   dari IndexedDB supaya stok & harga mengikuti data lokal tanpa reload.
 * - Filter cari + chip kategori dijalankan di sini karena kartu bisa dirender ulang.
 * - Tampilan grid (default) / list memakai atribut `data-pos-view` pada [data-pos-grid].
 */

const rupiah = (value) => 'Rp' + Math.round(Number(value) || 0).toLocaleString('id-ID');

const isActiveRow = (row) => row && row.deleted_at == null && row.is_active !== false && row.is_active !== 0;

const VIEW_STORAGE_KEY = 'ypos:pos-view';

/**
 * Harga termurah produk bervarian, mengikuti aturan keranjang: `replace` mengganti harga
 * utama, `add` menambahnya.
 */
function variantMinPrice(basePrice, variants) {
    const replacePrices = [];
    let replaceRequired = false;
    let added = 0;

    variants.forEach((variant) => {
        const prices = (variant.options ?? []).map((option) => Number(option.price) || 0);

        if (prices.length === 0) {
            return;
        }

        if (variant.price_mode === 'replace') {
            replacePrices.push(...prices);
            replaceRequired ||= Boolean(variant.is_required);

            return;
        }

        added += variant.is_required ? Math.min(...prices) : 0;
    });

    const bases = replaceRequired ? replacePrices : [basePrice, ...replacePrices];

    return Math.min(...bases) + added;
}

/**
 * Kartu produk bervarian: penanda "Varian" di atas gambar (bukan baris teks tambahan, supaya
 * tinggi semua kartu sama) dan harga terendah dari kombinasi opsinya.
 */
function markVariantCard(card, variants) {
    const price = card.querySelector('.pos-card-price');

    if (! price || variants.length === 0) {
        return;
    }

    price.textContent = rupiah(variantMinPrice(Number(card.dataset.productPrice) || 0, variants));

    const tag = document.createElement('span');
    tag.className = 'pos-card-variant';
    tag.textContent = 'Varian';
    card.querySelector('.pos-card-thumb')?.appendChild(tag);
}

/** Varian dari server untuk kartu paint pertama. */
function serverVariants() {
    try {
        return JSON.parse(document.querySelector('[data-variants-json]')?.textContent ?? '{}');
    } catch {
        return {};
    }
}

export function initPosProducts() {
    const screen = document.querySelector('[data-pos-screen]');

    if (! screen) {
        return;
    }

    const grid = screen.querySelector('[data-pos-grid]');
    const chipsHost = screen.querySelector('[data-pos-chips]');
    const searchInput = screen.querySelector('[data-pos-search]');
    const empty = screen.querySelector('[data-pos-empty]');
    const viewToggle = screen.querySelector('[data-pos-view-toggle]');

    if (! grid) {
        return;
    }

    let activeCategory = '';
    let products = [];

    const initialVariants = serverVariants();
    grid.querySelectorAll('[data-pos-product]').forEach((card) => {
        markVariantCard(card, initialVariants[card.dataset.productUuid] ?? []);
    });

    // ---------- Tampilan grid (default) / list ----------
    const applyView = (view) => {
        const mode = view === 'list' ? 'list' : 'grid';

        grid.dataset.posView = mode;
        grid.classList.toggle('grid-cols-2', mode === 'grid');
        grid.classList.toggle('grid-cols-1', mode === 'list');

        viewToggle?.setAttribute('aria-pressed', String(mode === 'list'));
        viewToggle?.setAttribute('aria-label', mode === 'list' ? 'Tampilkan sebagai grid' : 'Tampilkan sebagai list');
        viewToggle?.setAttribute('title', mode === 'list' ? 'Tampilkan sebagai grid' : 'Tampilkan sebagai list');

        // Ikon menampilkan tampilan tujuan (mode list → ikon grid, begitu pula sebaliknya).
        viewToggle?.querySelectorAll('[data-pos-view-icon]').forEach((icon) => {
            icon.classList.toggle('hidden', icon.dataset.posViewIcon === mode);
        });
    };

    let savedView = 'grid';

    try {
        savedView = window.localStorage.getItem(VIEW_STORAGE_KEY) === 'list' ? 'list' : 'grid';
    } catch {
        savedView = 'grid';
    }

    applyView(savedView);

    viewToggle?.addEventListener('click', () => {
        const next = grid.dataset.posView === 'list' ? 'grid' : 'list';

        applyView(next);

        try {
            window.localStorage.setItem(VIEW_STORAGE_KEY, next);
        } catch {
            // LocalStorage diblokir (mode privat) — tampilan tetap berlaku di sesi ini.
        }
    });

    // ---------- Filter (cari + chip kategori) ----------
    const applyFilter = () => {
        const term = (searchInput?.value ?? '').trim().toLowerCase();
        let visible = 0;

        grid.querySelectorAll('[data-pos-product]').forEach((card) => {
            const matchesTerm = term === '' || (card.dataset.productName ?? '').toLowerCase().includes(term);
            const matchesCategory = activeCategory === '' || card.dataset.productCategory === activeCategory;
            const show = matchesTerm && matchesCategory;

            card.classList.toggle('hidden', ! show);
            visible += show ? 1 : 0;
        });

        empty?.classList.toggle('hidden', visible > 0);
        empty?.classList.toggle('flex', visible === 0);
    };

    const setChip = (selected) => {
        chipsHost?.querySelectorAll('[data-pos-category]').forEach((chip) => {
            const active = chip === selected;

            chip.setAttribute('aria-selected', String(active));
            chip.classList.toggle('bg-[var(--color-primary-600)]', active);
            chip.classList.toggle('text-white', active);
            chip.classList.toggle('border', ! active);
            chip.classList.toggle('border-[var(--color-border)]', ! active);
            chip.classList.toggle('bg-[var(--color-surface)]', ! active);
            chip.classList.toggle('text-[var(--color-text)]', ! active);
        });
    };

    searchInput?.addEventListener('input', applyFilter);

    chipsHost?.addEventListener('click', (event) => {
        const chip = event.target.closest('[data-pos-category]');

        if (! chip) {
            return;
        }

        activeCategory = chip.dataset.posCategory ?? '';
        setChip(chip);
        applyFilter();

        const reduceMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false;

        chip.scrollIntoView({ inline: 'center', block: 'nearest', behavior: reduceMotion ? 'auto' : 'smooth' });
    });

    // ---------- Render ulang dari IndexedDB ----------
    const render = async () => {
        const [localProducts, localCategories, variants, options] = await Promise.all([
            db.products.toArray(),
            db.categories.toArray(),
            db.product_variants.toArray(),
            db.variant_options.toArray(),
        ]);

        const usable = localProducts.filter((row) => isActiveRow(row));

        // Belum pernah pull → biarkan HTML server sebagai sumber.
        if (usable.length === 0) {
            applyFilter();

            return;
        }

        const categoryByUuid = new Map(localCategories.map((c) => [c.uuid, c]));

        // Hitung stok opsi per produk (stok varian = total stok semua opsi aktif).
        const optionsByVariant = new Map();

        options.filter((o) => isActiveRow(o)).forEach((option) => {
            const list = optionsByVariant.get(option.variant_uuid) ?? [];
            list.push(option);
            optionsByVariant.set(option.variant_uuid, list);
        });

        const variantUuidsByProduct = new Map();
        const variantsByProduct = new Map();

        variants.filter((v) => v.deleted_at == null).forEach((variant) => {
            const withOptions = variantsByProduct.get(variant.product_uuid) ?? [];
            withOptions.push({ ...variant, options: optionsByVariant.get(variant.uuid) ?? [] });
            variantsByProduct.set(variant.product_uuid, withOptions);

            const list = variantUuidsByProduct.get(variant.product_uuid) ?? [];
            list.push(variant.uuid);
            variantUuidsByProduct.set(variant.product_uuid, list);
        });

        const optionStockTotal = (productUuid) => (variantUuidsByProduct.get(productUuid) ?? [])
            .flatMap((variantUuid) => optionsByVariant.get(variantUuid) ?? [])
            .reduce((sum, option) => sum + (Number(option.stock) || 0), 0);

        // Produk dari kategori tersembunyi tidak tampil (PRD US-03).
        products = usable
            .filter((product) => {
                const category = product.category_uuid ? categoryByUuid.get(product.category_uuid) : null;

                return product.category_uuid == null
                    || (category && category.deleted_at == null && category.is_visible !== false);
            })
            .sort((a, b) => (Number(b.is_priority) - Number(a.is_priority)) || String(a.name).localeCompare(String(b.name), 'id'));

        const chipCounts = new Map();

        grid.innerHTML = '';

        products.forEach((product) => {
            const hasVariants = (variantUuidsByProduct.get(product.uuid) ?? []).length > 0;
            const stock = hasVariants ? optionStockTotal(product.uuid) : (Number(product.stock) || 0);
            const managed = product.manage_stock !== false && product.manage_stock !== 0;
            const minStock = Number(product.min_stock) || 0;

            let status = 'available';

            if (! managed) {
                status = 'unlimited';
            } else if (stock <= 0) {
                status = 'empty';
            } else if (stock <= minStock) {
                status = 'low';
            }

            const category = product.category_uuid ? categoryByUuid.get(product.category_uuid) : null;
            const card = buildCard({ product, status, stock, category });

            markVariantCard(card, variantsByProduct.get(product.uuid) ?? []);
            grid.appendChild(card);
            chipCounts.set(product.category_uuid ?? '', (chipCounts.get(product.category_uuid ?? '') ?? 0) + 1);
        });

            // Render ulang menghapus badge qty di kartu → sinkronkan lagi dari keranjang.
            window.dispatchEvent(new CustomEvent('cart:changed'));

        // Perbarui angka di chip kategori (teks tetap satu node: "Nama (n)").
        chipsHost?.querySelectorAll('[data-pos-category]').forEach((chip) => {
            const key = chip.dataset.posCategory ?? '';
            const count = key === '' ? products.length : (chipCounts.get(key) ?? 0);
            const name = chip.dataset.posCategoryName ?? 'Semua';

            [...chip.childNodes]
                .filter((node) => node.nodeType === Node.TEXT_NODE)
                .forEach((node) => node.remove());

            chip.append(` ${name} (${count})`);
        });

        applyFilter();
        window.dispatchEvent(new CustomEvent('pos:products-rendered'));
    };

    // Re-render setelah sync selesai atau setelah transaksi mengubah stok lokal.
    window.addEventListener('sync:done', render);
    window.addEventListener('stock:changed', render);

    render();
}

/** Bangun satu kartu produk dengan kelas & atribut yang sama seperti Blade. */
function buildCard({ product, status, stock, category }) {
    const card = document.createElement('button');
    card.type = 'button';
    card.className = 'pos-card';
    card.disabled = status === 'empty';

    card.dataset.posProduct = '';
    card.dataset.productId = product.id ?? '';
    card.dataset.productUuid = product.uuid ?? '';
    card.dataset.productName = product.name ?? '';
    card.dataset.productPrice = Number(product.price) || 0;
    card.dataset.productCost = product.cost_price ?? '';
    card.dataset.productStock = stock;
    card.dataset.productManageStock = product.manage_stock ? '1' : '0';
    card.dataset.productUnit = product.unit ?? 'pcs';
    card.dataset.productCategory = product.category_uuid ?? '';
    card.dataset.productCategoryName = category?.name ?? '';
    card.dataset.productStatus = status;

    const imageBox = document.createElement('div');
    imageBox.className = 'pos-card-thumb';

    if (product.image_path) {
        const img = document.createElement('img');
        img.src = `${document.body.dataset.storageUrl || '/storage'}/${product.image_path}`;
        img.alt = product.name ?? '';
        img.loading = 'lazy';
        img.className = 'h-full w-full object-cover';
        imageBox.appendChild(img);
    } else {
        const initials = document.createElement('span');
        initials.className = 'pos-card-initials';
        initials.textContent = (product.name ?? '').slice(0, 2).toUpperCase();
        imageBox.appendChild(initials);
    }

    if (status === 'empty') {
        imageBox.appendChild(buildStatusLabel('Stok habis', 'bg-[var(--color-danger)]'));
    } else if (status === 'low') {
        imageBox.appendChild(buildStatusLabel(`Sisa ${stock}`, 'bg-[var(--color-warning-bg)] text-[#92400E]'));
    }

    const info = document.createElement('div');
    info.className = 'pos-card-info';

    const name = document.createElement('p');
    name.className = 'pos-card-name';
    name.textContent = product.name ?? '';

    const stockLabel = document.createElement('p');
    stockLabel.className = 'pos-card-stock';
    stockLabel.textContent = `Stok: ${status === 'unlimited' ? '∞' : stock} ${product.unit ?? 'pcs'}`;

    const price = document.createElement('p');
    price.className = 'pos-card-price';
    price.textContent = rupiah(product.price);

    info.append(name, stockLabel, price);

    // Tombol tambah & badge qty berada di kartu (bukan di thumbnail) agar posisinya
    // konsisten di mode grid maupun list.
    card.append(imageBox, info, buildPlusBadge(), buildQtyBadge());

    return card;
}

function buildPlusBadge() {
    const span = document.createElement('span');
    span.className = 'pos-card-action grid h-7 w-7 place-items-center rounded-full bg-[var(--color-primary-600)] text-white shadow';
    span.setAttribute('aria-hidden', 'true');
    span.dataset.posPlus = '';
    span.innerHTML = '<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14"/><path d="M5 12h14"/></svg>';

    return span;
}

function buildQtyBadge() {
    const span = document.createElement('span');
    span.className = 'hidden pos-card-action min-w-7 place-items-center rounded-[var(--radius-pill)] bg-[var(--color-danger)] px-1.5 py-1 text-[11px] font-bold text-white shadow';
    span.dataset.posQty = '';
    span.textContent = '0';

    return span;
}

function buildStatusLabel(text, toneClass) {
    const span = document.createElement('span');
    span.className = `pos-card-status ${toneClass}`;
    span.textContent = text;

    return span;
}
