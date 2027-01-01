import './bootstrap';
import { db, deviceReady, flushAndStop, resumeSync, wipeLocalData } from './pos-offline';
import { confirmDialog, initPosCart } from './pos-cart-ui';
import { initPosProducts } from './pos-products';
import { initReceiptScreen } from './pos-receipt';
import { initReceiptWatermarks } from './receipt-image';
import { initQrisSheet } from './qris-sheet';
import { initDevicePing } from './device-ping';
import { initQuickMenu } from './quick-menu';
import { initScrollTop } from './scroll-top';

// Tunggu pembersihan data pengguna lama (perangkat bersama) sebelum membaca IndexedDB.
deviceReady.then(async () => {
    // Akun dihapus permanen → hapus juga seluruh data di perangkat ini. Tidak ada yang
    // boleh membaca database setelahnya.
    if (document.body.dataset.wipeDevice) {
        await db.delete();
        const keys = (await window.caches?.keys()) ?? [];
        await Promise.all(keys.map((key) => window.caches.delete(key)));

        return;
    }

    initPosCart();
    initPosProducts();
    initReceiptScreen();
initReceiptWatermarks();
    initQrisSheet();
});

// Logout: kirim dulu yang tertunda, lalu bersihkan data pengguna dari perangkat.
document.addEventListener('submit', async (event) => {
    const form = event.target;

    if (! (form instanceof HTMLFormElement) || ! form.action.endsWith('/logout')) {
        return;
    }

    event.preventDefault();
    event.stopImmediatePropagation();

    if (form.dataset.busy) {
        return;
    }

    if (! navigator.onLine) {
        await confirmDialog({
            title: 'Sedang Offline',
            message: 'Keluar hanya bisa dilakukan saat online.',
            confirmLabel: 'Mengerti',
        });

        return;
    }

    form.dataset.busy = '1';
    const unsent = await flushAndStop();

    if (unsent > 0) {
        const proceed = await confirmDialog({
            title: 'Ada Data Belum Terkirim',
            message: `${unsent} data belum sampai ke server. Data tetap tersimpan di perangkat ini dan terkirim saat Anda atau pemilik toko masuk lagi.`,
            confirmLabel: 'Tetap Keluar',
        });

        if (! proceed) {
            resumeSync();
            delete form.dataset.busy;

            return;
        }
    }

    await wipeLocalData();
    form.submit();
}, true);

// Registrasi service worker PWA (app shell offline). Hanya di HTTPS/localhost.
initDevicePing();

if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {
            // Registrasi gagal (mis. HTTP non-localhost) — app tetap jalan tanpa SW.
        });

        // Halaman app shell (sudah login) → siapkan Kasir, Checkout, dan struk untuk offline.
        if (document.body.dataset.kasirId) {
            Promise.all([navigator.serviceWorker.ready, deviceReady])
                .then(([registration]) => registration.active?.postMessage({
                    type: 'WARM',
                    // Menu yang tampil di navbar mengikuti peran, jadi kasir tidak menyimpan halaman owner.
                    pages: [...document.querySelectorAll('nav[aria-label="Navigasi utama"] a')].map((link) => new URL(link.href).pathname),
                    // Gambar QRIS ikut disimpan agar tombol QRIS tetap jalan tanpa internet.
                    assets: [document.querySelector('[data-qris-image]')?.getAttribute('src')].filter(Boolean),
                }));
        }
    });
}

// Bar "Offline" di header. Berdiri sendiri karena Checkout & Riwayat tidak menjalankan sync engine.
const offlineBar = document.querySelector('[data-offline-bar]');

if (offlineBar) {
    const renderOffline = () => offlineBar.classList.toggle('hidden', navigator.onLine);

    window.addEventListener('online', renderOffline);
    window.addEventListener('offline', renderOffline);
    renderOffline();
}

// Pesan sukses/info (flash session) hilang sendiri; pesan error tetap tampil.
// Teks panjang diberi waktu baca lebih lama.
document.querySelectorAll('[data-flash]').forEach((flash) => {
    window.setTimeout(() => {
        flash.classList.add('transition-opacity', 'duration-500', 'opacity-0');
        window.setTimeout(() => flash.remove(), 500);
    }, Math.max(4000, flash.textContent.trim().length * 70));
});

// Kolom angka sudah berisi 0: mengetik "10" di belakangnya jadi "010", dan server menolak itu
// sebagai bilangan bulat. Buang nol di depan saat diketik.
document.addEventListener('input', (event) => {
    const input = event.target;

    if (input.type === 'number' && /^0+\d/.test(input.value)) {
        input.value = input.value.replace(/^0+(?=\d)/, '');
    }
}, true);

// Toggle visibilitas input password (tombol mata di form auth)
const eyeIcon = (hidden) => `<svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${
    hidden
        ? '<path d="M10.7 5.2A11 11 0 0 1 12 5c6.5 0 10 7 10 7a18.5 18.5 0 0 1-3.2 4.2"/><path d="M6.3 6.4A18.6 18.6 0 0 0 2 12s3.5 7 10 7a11 11 0 0 0 4.4-.9"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/><path d="m3 3 18 18"/>'
        : '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>'
}</svg>`;

document.querySelectorAll('[data-toggle-password]').forEach((button) => {
    const input = document.getElementById(button.dataset.togglePassword);

    if (! input) {
        return;
    }

    const render = () => {
        const visible = input.type === 'text';
        button.innerHTML = eyeIcon(visible);
        button.setAttribute('aria-label', visible ? 'Sembunyikan password' : 'Tampilkan password');
        button.setAttribute('aria-pressed', String(visible));
    };

    render();

    button.addEventListener('click', () => {
        input.type = input.type === 'text' ? 'password' : 'text';
        render();
    });
});

// Dropdown menu akun di header app shell (tombol Keluar)
const accountToggle = document.querySelector('[data-account-menu-toggle]');
const accountPanel = document.querySelector('[data-account-menu-panel]');

if (accountToggle && accountPanel) {
    accountToggle.addEventListener('click', () => {
        const isHidden = accountPanel.classList.toggle('hidden');
        accountToggle.setAttribute('aria-expanded', String(! isHidden));
    });

    document.addEventListener('click', (event) => {
        if (! accountToggle.contains(event.target) && ! accountPanel.contains(event.target)) {
            accountPanel.classList.add('hidden');
            accountToggle.setAttribute('aria-expanded', 'false');
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            accountPanel.classList.add('hidden');
            accountToggle.setAttribute('aria-expanded', 'false');
        }
    });
}

// Progress bar saat navigasi / submit form (skeleton loading state)
const pageProgress = document.querySelector('[data-page-progress]');

if (pageProgress) {
    const pageLoader = document.querySelector('[data-page-loader]');
    let loaderTimeout = null;
    const hideProgress = () => {
        window.clearTimeout(loaderTimeout);
        pageProgress.classList.add('hidden');
        pageLoader?.classList.add('hidden');
    };
    const showProgress = () => {
        pageProgress.classList.remove('hidden');
        pageLoader?.classList.remove('hidden');
        // Kalau halaman ternyata tidak berpindah, layar muat tidak boleh mengunci aplikasi.
        loaderTimeout = window.setTimeout(hideProgress, 10000);
    };

    window.addEventListener('pageshow', hideProgress);

    document.addEventListener('click', (event) => {
        const link = event.target.closest('a[href]');

        // Ctrl/Cmd/Shift+klik membuka tab lain: halaman ini tidak berpindah, jadi tanpa progress bar.
        const opensElsewhere = event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey;

        if (! link || event.defaultPrevented || opensElsewhere || link.target === '_blank' || link.hasAttribute('download') || link.getAttribute('href')?.startsWith('#')) {
            return;
        }

        showProgress();
    });

    document.addEventListener('submit', (event) => {
        const form = event.target;

        if (! (form instanceof HTMLFormElement)) {
            return;
        }

        // Jangan tampilkan loading kalau input wajib belum valid — fokuskan field bermasalah.
        // ponytail: pesan bubble ikut bahasa browser; ganti ke pesan inline Indonesia
        // (setCustomValidity + <p> error) kalau sudah ada komponen field reusable.
        if (! form.checkValidity()) {
            event.preventDefault();
            form.reportValidity();

            return;
        }

        if (! event.defaultPrevented) {
            showProgress();
        }

        // Nonaktifkan tombol submit agar tidak terkirim ganda
        form.querySelectorAll('button[type="submit"]').forEach((button) => {
            button.disabled = true;
            button.classList.add('opacity-70');

            if (button.dataset.loadingText) {
                button.dataset.originalHtml = button.innerHTML;
                button.innerHTML = `<span class="spinner" aria-hidden="true"></span><span>${button.dataset.loadingText}</span>`;
            }
        });
    });
}

// Onboarding 5 slide: tombol Lanjut pindah slide, slide terakhir submit "Mulai Sekarang"
const onboarding = document.querySelector('[data-onboarding]');

if (onboarding) {
    const slides = [...onboarding.querySelectorAll('[data-onboarding-slide]')];
    const dots = [...onboarding.querySelectorAll('[data-onboarding-dot]')];
    const nextButton = onboarding.querySelector('[data-onboarding-next]');
    let current = 0;

    const render = () => {
        slides.forEach((slide, index) => slide.classList.toggle('hidden', index !== current));
        dots.forEach((dot, index) => {
            dot.classList.toggle('w-6', index === current);
            dot.classList.toggle('w-1.5', index !== current);
            dot.classList.toggle('bg-[var(--color-primary-600)]', index === current);
            dot.classList.toggle('bg-[var(--color-border)]', index !== current);
        });

        if (nextButton) {
            nextButton.textContent = current === slides.length - 1 ? 'Mulai Sekarang' : 'Lanjut';
        }
    };

    nextButton?.addEventListener('click', (event) => {
        if (current < slides.length - 1) {
            event.preventDefault();
            current += 1;
            render();
        }
    });

    render();
}

// Bottom sheet kategori: buka/tutup modal, isi form dari tombol Edit
const categoryModal = document.querySelector('[data-category-modal]');

if (categoryModal) {
    const title = categoryModal.querySelector('[data-category-modal-title]');
    const submit = categoryModal.querySelector('[data-category-modal-submit]');
    const form = categoryModal.querySelector('[data-category-modal-form]');
    const method = categoryModal.querySelector('[data-category-modal-method]');

    const open = (trigger) => {
        const isEdit = trigger.dataset.categoryModalOpen === 'edit';

        title.textContent = isEdit ? 'Edit Kategori' : 'Tambah Kategori';
        submit.textContent = isEdit ? 'Simpan Perubahan' : 'Simpan Kategori';
        form.setAttribute('action', isEdit ? trigger.dataset.categoryAction : form.dataset.createAction);
        method.value = isEdit ? 'PUT' : 'POST';

        // Selektor checkbox: ada input hidden bernama sama (nilai 0 saat toggle mati).
        form.querySelector('[name="name"]').value = isEdit ? trigger.dataset.categoryName : '';
        form.querySelector('[type="checkbox"][name="priority"]').checked = isEdit && trigger.dataset.categoryPriority === '1';
        form.querySelector('[type="checkbox"][name="is_visible"]').checked = ! isEdit || trigger.dataset.categoryVisible === '1';
        form.querySelector('[name="category_id"]').value = isEdit ? trigger.dataset.categoryId : '';

        const deleteForm = document.getElementById('category-delete-form');
        categoryModal.querySelector('[data-category-delete]')?.classList.toggle('hidden', ! isEdit);

        if (deleteForm && isEdit) {
            const used = Number(trigger.dataset.categoryProducts);
            const effect = used > 0 ? `${used} produk di dalamnya jadi tanpa kategori.` : 'Tindakan ini tidak bisa dibatalkan.';

            deleteForm.setAttribute('action', trigger.dataset.categoryDeleteUrl);
            deleteForm.dataset.confirm = `Kategori ${trigger.dataset.categoryName} akan dihapus. ${effect}`;
        }

        const icon = isEdit ? trigger.dataset.categoryIcon : 'tag';
        form.querySelectorAll('[name="icon"]').forEach((radio) => {
            radio.checked = radio.value === icon;
        });

        categoryModal.classList.remove('hidden');
    };

    const close = () => categoryModal.classList.add('hidden');

    document.querySelectorAll('[data-category-modal-open]').forEach((trigger) => {
        trigger.addEventListener('click', () => open(trigger));
    });

    categoryModal.querySelectorAll('[data-category-modal-close]').forEach((el) => {
        el.addEventListener('click', close);
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            close();
        }
    });
}

// Bottom sheet produk: buka/tutup, isi form Edit, toggle stok tak terbatas, preview foto
const productModal = document.querySelector('[data-product-modal]');

if (productModal) {
    const title = productModal.querySelector('[data-product-modal-title]');
    const submit = productModal.querySelector('[data-product-modal-submit]');
    const form = productModal.querySelector('[data-product-modal-form]');
    const method = productModal.querySelector('[data-product-modal-method]');
    const field = (name) => form.querySelector(`[name="${name}"]`);
    const unlimited = form.querySelector('[data-product-unlimited-stock]');
    const stockFields = form.querySelector('[data-product-stock-fields]');
    const stockLabel = form.querySelector('[data-product-stock-label]');
    const stockActions = form.querySelector('[data-product-stock-actions]');
    const stockAdjust = form.querySelector('[data-product-stock-adjust]');
    const stockHistory = form.querySelector('[data-product-stock-history]');
    const manageCost = form.querySelector('[data-product-manage-cost]');
    const costInput = field('cost_price');
    const costOffHint = form.querySelector('[data-product-cost-off-hint]');
    const hasVariants = form.querySelector('[data-product-has-variants]');
    const variantSection = form.querySelector('[data-product-variant-section]');
    const variantsList = form.querySelector('[data-product-variants-list]');
    const variantAdd = form.querySelector('[data-product-variant-add]');
    const variantTemplate = form.querySelector('[data-product-variant-template]');
    const optionTemplate = form.querySelector('[data-option-template]');

    // Toggle "Tak Terbatas" = manage_stock 0; sembunyikan input stok saat aktif.
    // Bila produk bervarian, stok dikelola per opsi → input stok produk disembunyikan.
    const syncStock = () => {
        const isUnlimited = unlimited?.checked ?? false;
        const isVariant = hasVariants?.checked ?? false;

        stockFields?.classList.toggle('hidden', isUnlimited || isVariant);
        if (field('manage_stock')) {
            field('manage_stock').value = isUnlimited ? '0' : '1';
        }

        const stockNote = form.querySelector('[data-product-stock-variant-note]');
        if (stockNote) {
            stockNote.hidden = ! (isVariant && ! isUnlimited);
        }
    };

    unlimited?.addEventListener('change', syncStock);

    // Toggle "Kelola Modal" = matikan input modal; nilai dikosongkan supaya tidak tersimpan.
    const syncCost = () => {
        const isManaged = manageCost?.checked ?? true;

        if (costInput) {
            costInput.disabled = ! isManaged;
            if (! isManaged) {
                costInput.value = '';
            }
        }

        if (costOffHint) {
            costOffHint.hidden = isManaged;
        }
    };

    manageCost?.addEventListener('change', syncCost);

    /* ---- Varian inline di form produk ---- */

    const variantItems = () => [...variantsList.querySelectorAll('[data-variant-item]')];

    const renumberVariants = () => {
        variantItems().forEach((item, index) => {
            const number = item.querySelector('[data-variant-number]');
            if (number) {
                number.textContent = `Varian ${index + 1}`;
            }
        });
    };

    const syncPriceHint = (item) => {
        const checked = item.querySelector('[data-variant-price-mode]:checked');
        const hint = item.querySelector('[data-variant-price-hint]');

        if (! hint || ! checked) {
            return;
        }

        hint.textContent = checked.value === 'add'
            ? 'Harga opsi ditambahkan ke harga produk utama.'
            : 'Harga opsi menggantikan harga produk utama. Modal kosong = pakai modal produk.';
    };

    let priceModeGroup = 0;

    const wireVariantItem = (item) => {
        // Radio tanpa `name` tidak saling melepas. Tiap kartu varian butuh grupnya sendiri;
        // nama ini diabaikan server karena data dikirim lewat serializeVariants().
        priceModeGroup += 1;

        item.querySelectorAll('[data-variant-price-mode]').forEach((radio) => {
            radio.name = `price_mode_ui_${priceModeGroup}`;
            radio.addEventListener('change', () => syncPriceHint(item));
        });

        item.querySelector('[data-variant-remove]')?.addEventListener('click', () => {
            item.remove();
            renumberVariants();
        });

        const optionList = item.querySelector('[data-option-list]');

        item.querySelector('[data-variant-option-add]')?.addEventListener('click', () => {
            if (! optionList || ! optionTemplate) {
                return;
            }

            optionList.appendChild(optionTemplate.content.cloneNode(true));
        });

        optionList?.addEventListener('click', (event) => {
            const remove = event.target.closest('[data-option-remove]');

            if (! remove) {
                return;
            }

            const rows = optionList.querySelectorAll('[data-option-item]');
            if (rows.length <= 1) {
                return; // Minimal satu opsi (validasi server juga menolak).
            }

            remove.closest('[data-option-item]').remove();
        });
    };

    const addVariantRow = (data = null) => {
        if (! variantTemplate || ! variantsList) {
            return;
        }

        if (data) {
            // Bangun dari template lalu isi nilainya (dipakai saat Edit Produk).
            variantsList.appendChild(variantTemplate.content.cloneNode(true));
            const item = variantItems().at(-1);
            const setField = (key, value) => {
                const el = item.querySelector(`[data-variant-field="${key}"]`);
                if (el) {
                    el.value = value ?? '';
                }
            };

            setField('id', data.id ?? '');
            setField('name', data.name ?? '');

            const requiredBox = item.querySelector('input[type="checkbox"][data-variant-field="is_required"]');
            const multipleBox = item.querySelector('input[type="checkbox"][data-variant-field="allow_multiple"]');
            if (requiredBox) {
                requiredBox.checked = data.is_required !== false && data.is_required !== 0;
            }
            if (multipleBox) {
                multipleBox.checked = Boolean(data.allow_multiple);
            }

            item.querySelectorAll('[data-variant-price-mode]').forEach((radio) => {
                radio.checked = radio.value === (data.price_mode ?? 'replace');
            });

            const optionList = item.querySelector('[data-option-list]');
            if (optionList && optionTemplate) {
                optionList.innerHTML = '';
                const options = Array.isArray(data.options) && data.options.length > 0 ? data.options : [{}];

                options.forEach((option) => {
                    optionList.appendChild(optionTemplate.content.cloneNode(true));
                    const row = optionList.querySelector('[data-option-item]:last-child');

                    ['label', 'price', 'cost_price', 'stock', 'expired_at'].forEach((key) => {
                        const el = row?.querySelector(`[data-option-field="${key}"]`);
                        if (el) {
                            el.value = option[key] ?? (key === 'price' || key === 'stock' ? 0 : '');
                        }
                    });
                });
            }

            wireVariantItem(item);
            syncPriceHint(item);
        } else {
            variantsList.appendChild(variantTemplate.content.cloneNode(true));
            const item = variantItems().at(-1);
            wireVariantItem(item);
            syncPriceHint(item);
        }

        renumberVariants();
    };

    const resetVariants = (variants = []) => {
        if (! variantsList) {
            return;
        }

        variantsList.innerHTML = '';
        (variants.length > 0 ? variants : [{}]).forEach((variant) => addVariantRow(variant));
    };

    const syncVariantSection = () => {
        const enabled = hasVariants?.checked ?? false;

        variantSection?.classList.toggle('hidden', ! enabled);
        syncStock();
    };

    hasVariants?.addEventListener('change', () => {
        syncVariantSection();
    });

    variantAdd?.addEventListener('click', () => {
        addVariantRow();
    });

    // Serialisasi state varian jadi hidden input `variants[i][...]` sebelum submit.
    const serializeVariants = () => {
        form.querySelectorAll('[data-variant-serialized]').forEach((el) => el.remove());

        if (! (hasVariants?.checked ?? false)) {
            return;
        }

        const add = (name, value) => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = name;
            input.value = value;
            input.setAttribute('data-variant-serialized', '');
            form.appendChild(input);
        };

        variantItems().forEach((item, vi) => {
            const valueOf = (key) => item.querySelector(`[data-variant-field="${key}"]`)?.value ?? '';
            const checkedOf = (key) => item.querySelector(`input[type="checkbox"][data-variant-field="${key}"]`)?.checked ?? false;
            const priceMode = item.querySelector('[data-variant-price-mode]:checked')?.value ?? 'replace';

            if (valueOf('id')) {
                add(`variants[${vi}][id]`, valueOf('id'));
            }
            add(`variants[${vi}][name]`, valueOf('name'));
            add(`variants[${vi}][is_required]`, checkedOf('is_required') ? '1' : '0');
            add(`variants[${vi}][allow_multiple]`, checkedOf('allow_multiple') ? '1' : '0');
            add(`variants[${vi}][price_mode]`, priceMode);

            item.querySelectorAll('[data-option-item]').forEach((option, oi) => {
                const optValue = (key) => option.querySelector(`[data-option-field="${key}"]`)?.value ?? '';

                add(`variants[${vi}][options][${oi}][label]`, optValue('label'));
                add(`variants[${vi}][options][${oi}][price]`, optValue('price') || '0');
                add(`variants[${vi}][options][${oi}][stock]`, optValue('stock') || '0');
                add(`variants[${vi}][options][${oi}][cost_price]`, optValue('cost_price'));
                add(`variants[${vi}][options][${oi}][expired_at]`, optValue('expired_at'));
            });
        });
    };

    form.addEventListener('submit', serializeVariants);

    const preview = form.querySelector('[data-product-image-preview]');
    const imagePlaceholder = form.querySelector('[data-product-image-placeholder]');
    const imageInput = form.querySelector('[data-product-image-input]');

    const setPreview = (url) => {
        if (! preview) {
            return;
        }

        preview.classList.toggle('hidden', ! url);
        imagePlaceholder?.classList.toggle('hidden', Boolean(url));

        if (url) {
            preview.src = url;
        }
    };

    imageInput?.addEventListener('change', () => {
        const file = imageInput.files?.[0];

        setPreview(file ? URL.createObjectURL(file) : null);
    });

    const open = (trigger) => {
        form.querySelector('[data-product-form-errors]')?.remove();
        const isEdit = trigger.dataset.productModalOpen === 'edit';
        const d = trigger.dataset;

        title.textContent = isEdit ? 'Edit Produk' : 'Tambah Produk';
        submit.textContent = isEdit ? 'Perbarui Produk' : 'Simpan Produk';
        form.setAttribute('action', isEdit ? d.productAction : form.dataset.createAction);
        method.value = isEdit ? 'PUT' : 'POST';

        field('name').value = isEdit ? d.productName : '';
        field('price').value = isEdit ? d.productPrice : '';
        field('product_id').value = isEdit ? d.productId : '';

        const deleteForm = document.getElementById('product-delete-form');
        form.querySelector('[data-product-delete]')?.classList.toggle('hidden', ! isEdit);

        if (deleteForm && isEdit) {
            deleteForm.setAttribute('action', d.productDeleteUrl);
            deleteForm.dataset.confirm = `${d.productName} akan dihapus dari daftar produk. Tindakan ini tidak bisa dibatalkan.`;
        }
        field('cost_price').value = isEdit ? d.productCost : '';
        field('category_id').value = isEdit ? d.productCategory : '';
        field('unit').value = isEdit ? d.productUnit : 'pcs';
        field('stock').value = isEdit ? d.productStock : 0;
        field('min_stock').value = isEdit ? d.productMinStock : 0;
        field('description').value = isEdit ? d.productDescription : '';

        form.querySelector('[type="checkbox"][name="is_priority"]').checked = isEdit && d.productPriority === '1';
        form.querySelector('[type="checkbox"][name="is_active"]').checked = ! isEdit || d.productActive === '1';
        field('manage_cost').checked = ! isEdit || d.productCost !== '';

        if (unlimited) {
            unlimited.checked = isEdit && d.productManageStock === '0';
        }

        if (stockLabel) {
            stockLabel.textContent = isEdit ? 'Stok Saat Ini' : 'Stok Awal';
        }

        // Stok tidak boleh diubah dari form Edit (harus lewat Sesuaikan Stok agar ada mutasi).
        field('stock').readOnly = isEdit;
        field('stock').classList.toggle('bg-[var(--color-bg)]', isEdit);

        if (stockActions) {
            stockActions.hidden = ! isEdit;
        }

        if (stockAdjust && stockHistory) {
            stockAdjust.href = isEdit ? d.productStockUrl : '#';
            stockHistory.href = isEdit ? d.productHistoryUrl : '#';
        }

        let variants = [];
        try {
            variants = isEdit && d.productVariants ? JSON.parse(d.productVariants) : [];
        } catch {
            variants = [];
        }

        if (hasVariants) {
            hasVariants.checked = variants.length > 0;
        }
        resetVariants(variants);
        syncVariantSection();

        setPreview(isEdit ? d.productImage : '');
        imageInput.value = '';
        syncStock();
        syncCost();

        // Drawer kategori cepat selalu ditutup & dikosongkan saat modal dibuka ulang.
        resetQuickForm();
        setQuickOpen(false);

        productModal.classList.remove('hidden');
    };

    const close = () => {
        productModal.classList.add('hidden');
        resetQuickForm();
        setQuickOpen(false);
    };

    /* ---- Tambah kategori cepat lewat drawer dari tombol + di samping select kategori ---- */

    const quickToggle = form.querySelector('[data-category-quick-add-toggle]');
    const quickPanel = document.querySelector('[data-category-quick-add]');
    const quickInput = quickPanel?.querySelector('[data-category-quick-add-input]');
    const quickSave = quickPanel?.querySelector('[data-category-quick-add-save]');
    const quickError = quickPanel?.querySelector('[data-category-quick-add-error]');
    const categorySelect = field('category_id');

    const showQuickError = (message) => {
        if (! quickError) {
            return;
        }

        quickError.textContent = message ?? '';
        quickError.classList.toggle('hidden', ! message);
    };

    const setQuickOpen = (isOpen) => {
        quickPanel?.classList.toggle('hidden', ! isOpen);
        showQuickError('');

        if (isOpen) {
            quickInput?.focus();
        }
    };

    quickToggle?.addEventListener('click', () => setQuickOpen(true));

    quickPanel?.querySelectorAll('[data-category-quick-add-close]').forEach((el) => {
        el.addEventListener('click', () => setQuickOpen(false));
    });

    quickInput?.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            quickSave?.click();
        }
    });

    const resetQuickForm = () => {
        if (quickInput) {
            quickInput.value = '';
        }

        quickPanel?.querySelectorAll('[data-category-quick-add-icon]').forEach((radio) => {
            radio.checked = radio.value === 'tag';
        });

        const priority = quickPanel?.querySelector('[data-category-quick-add-priority]');
        const visible = quickPanel?.querySelector('[data-category-quick-add-visible]');

        if (priority) {
            priority.checked = false;
        }

        if (visible) {
            visible.checked = true;
        }

        showQuickError('');
    };

    quickSave?.addEventListener('click', async () => {
        const name = (quickInput?.value ?? '').trim();

        if (name === '') {
            showQuickError('Nama kategori wajib diisi.');
            quickInput?.focus();

            return;
        }

        // CSRF dari form produk (request dikirim lewat axios + header JSON).
        const token = form.querySelector('input[name="_token"]')?.value ?? '';
        const icon = quickPanel?.querySelector('[data-category-quick-add-icon]:checked')?.value ?? 'tag';
        const priority = quickPanel?.querySelector('[data-category-quick-add-priority]')?.checked ? 1 : 0;
        const visible = quickPanel?.querySelector('[data-category-quick-add-visible]')?.checked ? 1 : 0;

        const originalHtml = quickSave.innerHTML;
        quickSave.disabled = true;

        if (quickSave.dataset.loadingText) {
            quickSave.innerHTML = `<span class="spinner" aria-hidden="true"></span><span>${quickSave.dataset.loadingText}</span>`;
        }

        try {
            const { data } = await window.axios.post(
                form.dataset.categoryCreateUrl ?? '/settings/categories',
                { name, icon, priority, is_visible: visible },
                {
                    headers: {
                        'X-CSRF-TOKEN': token,
                        Accept: 'application/json',
                    },
                },
            );

            const category = data?.category;

            if (category) {
                // Sisipkan opsi baru dan langsung pilih, lalu tutup drawer.
                const option = document.createElement('option');
                option.value = String(category.id);
                option.textContent = category.name;
                categorySelect?.appendChild(option);

                if (categorySelect) {
                    categorySelect.value = String(category.id);
                    categorySelect.dispatchEvent(new Event('change', { bubbles: true }));
                }
            }

            resetQuickForm();
            setQuickOpen(false);
        } catch (error) {
            const message = error?.response?.data?.errors?.name?.[0]
                ?? error?.response?.data?.message
                ?? 'Gagal menambahkan kategori.';

            showQuickError(message);
            quickInput?.focus();
        } finally {
            quickSave.disabled = false;
            quickSave.innerHTML = originalHtml;
        }
    });

    document.querySelectorAll('[data-product-modal-open]').forEach((trigger) => {
        trigger.addEventListener('click', () => open(trigger));
    });

    productModal.querySelectorAll('[data-product-modal-close]').forEach((el) => {
        el.addEventListener('click', close);
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            // Drawer kategori terbuka → tutup drawer saja, jangan ikut menutup form produk.
            if (quickPanel && ! quickPanel.classList.contains('hidden')) {
                setQuickOpen(false);

                return;
            }

            close();
        }
    });

    // Validasi gagal: server sudah mengisi form, jadi pasang lagi perilakunya tanpa mengosongkan.
    if (productModal.classList.contains('hidden') || variantItems().length === 0) {
        resetVariants([]);
    } else {
        variantItems().forEach((item) => {
            wireVariantItem(item);
            syncPriceHint(item);
        });
        renumberVariants();
    }

    syncVariantSection();
    syncCost();
}

// Bottom sheet diskon: buka/tutup + isi form dari tombol Edit
const discountModal = document.querySelector('[data-discount-modal]');

if (discountModal) {
    const title = discountModal.querySelector('[data-discount-modal-title]');
    const submit = discountModal.querySelector('[data-discount-modal-submit]');
    const form = discountModal.querySelector('[data-discount-modal-form]');
    const method = discountModal.querySelector('[data-discount-modal-method]');

    const open = (trigger) => {
        const isEdit = trigger.dataset.discountModalOpen === 'edit';
        const d = trigger.dataset;

        title.textContent = isEdit ? 'Edit Diskon' : 'Tambah Diskon';
        submit.textContent = isEdit ? 'Simpan Perubahan' : 'Simpan Diskon';
        form.setAttribute('action', isEdit ? d.discountAction : form.dataset.createAction);
        method.value = isEdit ? 'PUT' : 'POST';

        form.querySelector('[name="name"]').value = isEdit ? d.discountName : '';
        form.querySelector('[name="value"]').value = isEdit ? d.discountValue : '';
        form.querySelector('[name="is_active"]').checked = ! isEdit || d.discountActive === '1';

        const type = isEdit ? d.discountType : 'percent';
        form.querySelectorAll('[name="type"]').forEach((radio) => {
            radio.checked = radio.value === type;
        });

        discountModal.classList.remove('hidden');
    };

    const close = () => discountModal.classList.add('hidden');

    document.querySelectorAll('[data-discount-modal-open]').forEach((trigger) => {
        trigger.addEventListener('click', () => open(trigger));
    });

    discountModal.querySelectorAll('[data-discount-modal-close]').forEach((el) => {
        el.addEventListener('click', close);
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            close();
        }
    });
}

// Bottom sheet kasir: buka/tutup + isi form dari tombol Edit
/** Arahkan tombol Hapus di dalam form edit ke data yang sedang dibuka. */
function setDeleteTarget(modal, kind, show, url, subject) {
    modal.querySelector(`[data-${kind}-delete]`)?.classList.toggle('hidden', ! show);

    const deleteForm = document.getElementById(`${kind}-delete-form`);

    if (deleteForm && show) {
        deleteForm.setAttribute('action', url);
        deleteForm.dataset.confirm = `${subject} akan dihapus. Tindakan ini tidak bisa dibatalkan.`;
    }
}

const cashierModal = document.querySelector('[data-cashier-modal]');

if (cashierModal) {
    const title = cashierModal.querySelector('[data-cashier-modal-title]');
    const submit = cashierModal.querySelector('[data-cashier-modal-submit]');
    const form = cashierModal.querySelector('[data-cashier-modal-form]');
    const method = cashierModal.querySelector('[data-cashier-modal-method]');
    const password = form.querySelector('[name="password"]');
    const passwordLabel = cashierModal.querySelector('[data-cashier-password-label]');
    const role = cashierModal.querySelector('[data-cashier-role]');

    const open = (trigger) => {
        const isEdit = trigger.dataset.cashierModalOpen === 'edit';
        const d = trigger.dataset;

        title.textContent = isEdit ? 'Edit Kasir' : 'Tambah Kasir';
        submit.textContent = isEdit ? 'Perbarui' : 'Simpan';
        form.setAttribute('action', isEdit ? d.cashierAction : form.dataset.createAction);
        method.value = isEdit ? 'PUT' : 'POST';

        form.querySelector('[name="name"]').value = isEdit ? d.cashierName : '';
        form.querySelector('[name="email"]').value = isEdit ? d.cashierEmail : '';
        form.querySelector('[name="phone"]').value = isEdit ? d.cashierPhone : '';
        form.querySelector('[type="checkbox"][name="is_active"]').checked = ! isEdit || d.cashierActive === '1';
        form.querySelector('[name="cashier_id"]').value = isEdit ? d.cashierId : '';
        setDeleteTarget(cashierModal, 'cashier', isEdit && d.cashierSelf !== '1', d.cashierDeleteUrl, `Akun kasir ${d.cashierName}`);

        // Password opsional saat edit: kosong = tidak diubah.
        password.value = '';
        // Buka form lagi selalu dalam keadaan tersembunyi.
        if (password.type === 'text') {
            cashierModal.querySelector('[data-toggle-password]')?.click();
        }
        password.required = ! isEdit;
        password.placeholder = isEdit ? 'Kosongkan jika tidak diubah' : '';

        if (passwordLabel) {
            passwordLabel.innerHTML = isEdit
                ? 'Password <span class="font-normal text-[var(--color-text-muted)]">(Opsional)</span>'
                : 'Password <span class="text-[var(--color-danger)]">*</span>';
        }

        if (role) {
            role.textContent = isEdit ? d.cashierRole : 'Kasir';
        }

        cashierModal.classList.remove('hidden');
    };

    const close = () => cashierModal.classList.add('hidden');

    document.querySelectorAll('[data-cashier-modal-open]').forEach((trigger) => {
        trigger.addEventListener('click', () => open(trigger));
    });

    cashierModal.querySelectorAll('[data-cashier-modal-close]').forEach((el) => {
        el.addEventListener('click', close);
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            close();
        }
    });
}

// Bottom sheet pelanggan: buka/tutup + isi form dari tombol Edit
const customerModal = document.querySelector('[data-customer-modal]');

if (customerModal) {
    const title = customerModal.querySelector('[data-customer-modal-title]');
    const submit = customerModal.querySelector('[data-customer-modal-submit]');
    const form = customerModal.querySelector('[data-customer-modal-form]');
    const method = customerModal.querySelector('[data-customer-modal-method]');
    const field = (name) => form.querySelector(`[name="${name}"]`);

    const open = (trigger) => {
        const isEdit = trigger.dataset.customerModalOpen === 'edit';
        const d = trigger.dataset;

        title.textContent = isEdit ? 'Edit Pelanggan' : 'Tambah Pelanggan';
        submit.textContent = isEdit ? 'Perbarui' : 'Simpan';
        form.setAttribute('action', isEdit ? d.customerAction : form.dataset.createAction);
        method.value = isEdit ? 'PUT' : 'POST';

        field('name').value = isEdit ? d.customerName : '';
        field('phone').value = isEdit ? d.customerPhone : '';
        field('email').value = isEdit ? d.customerEmail : '';
        field('address').value = isEdit ? d.customerAddress : '';
        field('city').value = isEdit ? d.customerCity : '';
        field('birth_date').value = isEdit ? d.customerBirthDate : '';
        field('gender').value = isEdit ? d.customerGender : '';
        field('notes').value = isEdit ? d.customerNotes : '';
        form.querySelector('[type="checkbox"][name="is_active"]').checked = ! isEdit || d.customerActive === '1';
        field('customer_id').value = isEdit ? d.customerId : '';
        setDeleteTarget(customerModal, 'customer', isEdit, d.customerDeleteUrl, `Pelanggan ${d.customerName}`);

        // Data tambahan hanya terbuka kalau sudah ada isinya.
        form.querySelector('[data-customer-extra]').open = isEdit && [d.customerEmail, d.customerAddress, d.customerCity, d.customerBirthDate, d.customerGender, d.customerNotes].some(Boolean);

        const type = isEdit ? d.customerType : 'reguler';
        form.querySelectorAll('[name="type"]').forEach((radio) => {
            radio.checked = radio.value === type;
        });

        customerModal.classList.remove('hidden');
    };

    const close = () => customerModal.classList.add('hidden');

    document.querySelectorAll('[data-customer-modal-open]').forEach((trigger) => {
        trigger.addEventListener('click', () => open(trigger));
    });

    customerModal.querySelectorAll('[data-customer-modal-close]').forEach((el) => {
        el.addEventListener('click', close);
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            close();
        }
    });
}

// Layar Kasir: filter produk berdasarkan pencarian + chip kategori (client-side)
// → logika dipindah ke pos-products.js karena kartu produk bisa dirender ulang dari IndexedDB.

// Modal keluar + hapus akun di tab Aplikasi (Pengaturan)
const logoutModal = document.querySelector('[data-logout-modal]');
const deleteAccountModal = document.querySelector('[data-delete-account-modal]');

const wireModal = (modal, openSelector, closeSelector) => {
    if (! modal) {
        return () => {};
    }

    const open = () => {
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    };

    const close = () => {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    };

    document.querySelectorAll(openSelector).forEach((trigger) => {
        trigger.addEventListener('click', open);
    });

    modal.querySelectorAll(closeSelector).forEach((el) => {
        el.addEventListener('click', close);
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            close();
        }
    });

    return close;
};

wireModal(logoutModal, '[data-logout-modal-open]', '[data-logout-modal-close]');
wireModal(deleteAccountModal, '[data-delete-account-modal-open]', '[data-delete-account-modal-close]');

// Ketuk kartu Sinkronisasi Cloud di Pengaturan: sync manual.
const runManualSync = async (trigger) => {
    if (trigger.dataset.syncing === '1') {
        return;
    }

    const label = trigger.querySelector('[data-sync-last]');
    trigger.dataset.syncing = '1';
    trigger.disabled = true;

    if (label) {
        label.textContent = 'Menyinkronkan...';
    }

    try {
        await window.YPosOffline?.syncNow?.();
    } catch {
        // Gagal jaringan ditangani sync engine.
    } finally {
        trigger.dataset.syncing = '0';
        trigger.disabled = false;

        await renderLastSync();
    }
};

document.querySelectorAll('[data-sync-trigger]').forEach((trigger) => {
    trigger.addEventListener('click', () => runManualSync(trigger));
});

/** Tampilkan waktu pull terakhir dari IndexedDB. */
async function renderLastSync() {
    const label = document.querySelector('[data-sync-last]');

    if (! label || ! window.YPosOffline?.db) {
        return;
    }

    try {
        const row = await window.YPosOffline.db.meta.get('last_pull_at');

        label.textContent = row?.value
            ? new Date(row.value).toLocaleString('id-ID', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' })
            : 'Belum pernah';
    } catch {
        label.textContent = 'Belum pernah';
    }

    await renderSyncFailures();
}

/** Tampilkan tombol retry bila ada operasi gagal permanen. */
async function renderSyncFailures() {
    const button = document.querySelector('[data-sync-retry]');

    if (! button || ! window.YPosOffline?.listFailedOps) {
        return;
    }

    const failed = await window.YPosOffline.listFailedOps();

    button.classList.toggle('hidden', failed.length === 0);
    button.classList.toggle('flex', failed.length > 0);
}

renderLastSync();

// Coba kirim ulang operasi yang gagal permanen.
document.querySelector('[data-sync-retry]')?.addEventListener('click', async (event) => {
    const button = event.currentTarget;

    if (button.dataset.retrying === '1') {
        return;
    }

    button.dataset.retrying = '1';

    try {
        await window.YPosOffline?.retryFailedOps?.();
        await window.YPosOffline?.syncNow?.();
    } catch {
        // Gagal jaringan ditangani sync engine.
    } finally {
        button.dataset.retrying = '0';
        await renderLastSync();
    }
});

// Perbarui ringkasan antrean setiap selesai satu siklus sync.
window.addEventListener('sync:done', () => {
    renderLastSync();
});

// Tab Kas: bottom sheet tambah pengeluaran/pemasukan
const cashAddSheet = document.querySelector('[data-cash-add-sheet]');

const wireSheet = (sheet, openSelector, closeSelector) => {
    if (! sheet) {
        return;
    }

    const open = () => sheet.classList.remove('hidden');
    const close = () => sheet.classList.add('hidden');

    document.querySelectorAll(openSelector).forEach((el) => el.addEventListener('click', open));
    sheet.querySelectorAll(closeSelector).forEach((el) => el.addEventListener('click', close));

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            close();
        }
    });
};

wireSheet(cashAddSheet, '[data-cash-add-open]', '[data-cash-add-close]');

// Jumlah diketik tanpa titik; tampilkan versi terbaca agar nol tidak salah hitung.
const cashAmount = cashAddSheet?.querySelector('#cash-amount');
const cashAmountPreview = cashAddSheet?.querySelector('[data-cash-amount-preview]');
const renderCashAmount = () => {
    const amount = Number(cashAmount.value);

    cashAmountPreview.textContent = amount > 0 ? 'Rp' + amount.toLocaleString('id-ID') : '';
};

if (cashAmount && cashAmountPreview) {
    cashAmount.addEventListener('input', renderCashAmount);
    renderCashAmount();
}

// Piutang: sheet filter periode + sheet bayar piutang
wireSheet(
    document.querySelector('[data-receivable-filter-sheet]'),
    '[data-receivable-filter-open]',
    '[data-receivable-filter-close]',
);

// Laporan: sheet filter (periode/status/metode) + sheet export
wireSheet(
    document.querySelector('[data-report-filter-sheet]'),
    '[data-report-filter-open]',
    '[data-report-filter-close]',
);

wireSheet(
    document.querySelector('[data-report-export-sheet]'),
    '[data-report-export-open]',
    '[data-report-export-close]',
);

const receivablePaySheet = document.querySelector('[data-receivable-pay-sheet]');

wireSheet(receivablePaySheet, '[data-receivable-pay-open]', '[data-receivable-pay-close]');

// Tombol "Bayar" mengisi form pelunasan dari data kartu piutang.
document.querySelectorAll('[data-receivable-pay-open]').forEach((button) => {
    button.addEventListener('click', () => {
        if (! receivablePaySheet) {
            return;
        }

        const payUrl = button.dataset.receivablePayUrl;
        const remaining = Number(button.dataset.receivableRemaining) || 0;

        receivablePaySheet.querySelector('[data-receivable-pay-name]').textContent = button.dataset.receivableName || '';
        receivablePaySheet.querySelector('[data-receivable-pay-remaining]').textContent =
            'Rp' + Math.round(remaining).toLocaleString('id-ID');
        receivablePaySheet.querySelector('[data-receivable-pay-form]').setAttribute('action', payUrl);
        receivablePaySheet.querySelector('[data-receivable-pay-amount]').value = remaining || '';
        receivablePaySheet.dataset.remaining = String(remaining);
    });
});

// Tombol "Bayar penuh" mengisi jumlah dengan sisa piutang.
receivablePaySheet?.querySelector('[data-receivable-pay-full]')?.addEventListener('click', () => {
    const remaining = Number(receivablePaySheet.dataset.remaining) || 0;
    receivablePaySheet.querySelector('[data-receivable-pay-amount]').value = remaining || '';
});

// Konfirmasi aksi destruktif (hapus produk, kategori, diskon, dll) — pakai modal seragam,
// bukan alert bawaan browser. Listener capture: jalan sebelum handler submit/progress lain.
document.addEventListener('submit', async (event) => {
    const form = event.target;

    if (! (form instanceof HTMLFormElement) || ! form.hasAttribute('data-confirm')) {
        return;
    }

    // Sudah dikonfirmasi → biarkan submit berjalan normal (progress bar, loading tombol).
    if (form.dataset.confirmConfirmed === '1') {
        delete form.dataset.confirmConfirmed;

        return;
    }

    event.preventDefault();
    event.stopImmediatePropagation();

    const ok = await confirmDialog({
        title: form.dataset.confirmTitle || 'Hapus Data?',
        message: form.dataset.confirm || '',
        confirmLabel: form.dataset.confirmButton || 'Hapus',
    });

    if (ok) {
        form.dataset.confirmConfirmed = '1';
        form.requestSubmit();
    }
}, true);

// Kelola Produk: mode pilih untuk menghapus beberapa produk sekaligus.
const selectList = document.querySelector('[data-select-list]');

if (selectList) {
    const toggle = document.querySelector('[data-select-toggle]');
    const bar = document.querySelector('[data-select-bar]');
    const form = bar.querySelector('[data-select-form]');
    const inputs = bar.querySelector('[data-select-inputs]');
    const submit = bar.querySelector('[data-select-submit]');
    const all = bar.querySelector('[data-select-all]');
    const cards = [...selectList.querySelectorAll('[data-product-id]')];
    const selecting = () => selectList.hasAttribute('data-selecting');
    const visible = () => cards.filter((card) => ! card.closest('li').hidden);

    const render = () => {
        const chosen = cards.filter((card) => card.getAttribute('aria-pressed') === 'true');

        inputs.replaceChildren(...chosen.map((card) => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'ids[]';
            input.value = card.dataset.productId;

            return input;
        }));
        submit.textContent = `Hapus (${chosen.length})`;
        submit.disabled = chosen.length === 0;
        all.textContent = chosen.length > 0 && chosen.length === visible().length ? 'Batal Pilih' : 'Pilih Semua';
        form.dataset.confirm = `${chosen.length} produk akan dihapus dari daftar produk. Tindakan ini tidak bisa dibatalkan.`;
    };

    const setMode = (on) => {
        selectList.toggleAttribute('data-selecting', on);
        bar.classList.toggle('hidden', ! on);
        bar.classList.toggle('flex', on);
        toggle.textContent = on ? 'Selesai' : 'Pilih';
        toggle.setAttribute('aria-pressed', String(on));
        cards.forEach((card) => (on ? card.setAttribute('aria-pressed', 'false') : card.removeAttribute('aria-pressed')));
        render();
    };

    toggle.addEventListener('click', () => setMode(! selecting()));

    all.addEventListener('click', () => {
        const value = String(visible().some((card) => card.getAttribute('aria-pressed') !== 'true'));
        visible().forEach((card) => card.setAttribute('aria-pressed', value));
        render();
    });

    // Produk yang tersembunyi karena pencarian tidak boleh ikut terhapus.
    document.addEventListener('products:filtered', () => {
        if (! selecting()) {
            return;
        }

        cards.filter((card) => card.closest('li').hidden).forEach((card) => card.setAttribute('aria-pressed', 'false'));
        render();
    });

    // Capture: saat mode pilih, ketukan kartu tidak boleh membuka form edit.
    selectList.addEventListener('click', (event) => {
        const card = event.target.closest('[data-product-id]');

        if (! selecting() || ! card) {
            return;
        }

        event.stopPropagation();
        card.setAttribute('aria-pressed', String(card.getAttribute('aria-pressed') !== 'true'));
        render();
    }, true);
}

// Pencarian produk: disaring langsung di halaman, tanpa memuat ulang. Kata kunci disimpan
// di hash (#q=) supaya bertahan saat pindah chip kategori atau setelah reload.
const productSearch = document.querySelector('[data-product-search]');

if (productSearch) {
    const input = productSearch.querySelector('input[name="q"]');
    const clear = productSearch.querySelector('[data-search-clear]');
    const empty = document.querySelector('[data-search-empty]');
    const cards = [...document.querySelectorAll('[data-product-id]')];
    const fromServer = input.defaultValue;

    const apply = () => {
        const term = input.value.trim().toLowerCase();
        let shown = 0;

        cards.forEach((card) => {
            const match = card.dataset.productName.toLowerCase().includes(term);

            card.closest('li').hidden = ! match;
            shown += match ? 1 : 0;
        });

        clear.classList.toggle('hidden', input.value === '');
        empty?.classList.toggle('hidden', cards.length === 0 || shown > 0);
        history.replaceState(null, '', `${location.pathname}${location.search}${term ? `#q=${encodeURIComponent(input.value.trim())}` : ''}`);
        document.dispatchEvent(new CustomEvent('products:filtered'));
    };

    // Daftar dari URL lama `?q=` hanya sebagian: mengosongkan pencarian harus memuat semuanya.
    const reset = () => {
        const url = new URL(location.href);
        url.searchParams.delete('q');
        url.hash = '';
        location.href = url.href;
    };

    input.addEventListener('input', () => (fromServer && input.value === '' ? reset() : apply()));
    productSearch.addEventListener('submit', (event) => {
        event.preventDefault();
        input.blur();
    });
    clear.addEventListener('click', () => {
        if (fromServer) {
            reset();

            return;
        }

        input.value = '';
        apply();
        input.focus();
    });

    document.querySelectorAll('[data-keep-search] a').forEach((link) => {
        link.addEventListener('click', () => {
            link.hash = location.hash;
        });
    });

    if (location.hash.startsWith('#q=')) {
        input.value = decodeURIComponent(location.hash.slice(3));
        apply();
    }
}

// Demo skeleton -> konten setelah "data siap" (diganti fetch IndexedDB di Fase 3)
const loadingSkeleton = document.querySelector('[data-loading-skeleton]');
const loadedContent = document.querySelector('[data-loaded-content]');

if (loadingSkeleton && loadedContent) {
    const reveal = () => {
        loadingSkeleton.classList.add('hidden');
        loadedContent.classList.remove('hidden');
    };

    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        reveal();
    } else {
        window.setTimeout(reveal, 600);
    }
}

// Pengaturan: pratinjau gambar (logo struk, QRIS) begitu file dipilih, sebelum disimpan.
document.querySelectorAll('[data-image-input]').forEach((wrapper) => {
    const input = wrapper.querySelector('input[type="file"]');
    const preview = wrapper.querySelector('[data-image-preview]');

    input?.addEventListener('change', () => {
        const file = input.files?.[0];

        if (! file || ! preview) {
            return;
        }

        preview.src = URL.createObjectURL(file);
        preview.classList.remove('hidden');
        wrapper.querySelector('[data-image-placeholder]')?.classList.add('hidden');

        const hint = wrapper.querySelector('[data-image-hint]');

        if (hint) {
            hint.textContent = `${file.name} dipilih. Tekan Simpan untuk memakainya.`;
        }
    });
});

// Grafik penjualan: sentuh/geser/fokus batang untuk membaca nilainya.
document.querySelectorAll('[data-chart]').forEach((chart) => {
    const bars = [...chart.querySelectorAll('[data-chart-bar]')];
    const title = chart.querySelector('[data-chart-title]');
    const value = chart.querySelector('[data-chart-value]');

    const select = (bar) => {
        if (! bar) {
            return;
        }

        title.textContent = bar.dataset.title;
        value.textContent = bar.dataset.value;
        bars.forEach((item) => item.toggleAttribute('data-active', item === bar));
    };

    // Seluruh lebar kolom jadi area sentuh, jadi batang tipis tetap mudah dipilih.
    const fromPointer = (event) => select(bars.find((bar) => event.clientX <= bar.getBoundingClientRect().right));
    const plot = chart.querySelector('[data-chart-plot]');

    plot?.addEventListener('pointerdown', fromPointer);
    plot?.addEventListener('pointermove', fromPointer);
    bars.forEach((bar) => bar.addEventListener('focus', () => select(bar)));
});

// Pelanggan: panel Import dan Export; tombol Import aktif setelah file dipilih.
wireModal(document.querySelector('[data-excel-modal]'), '[data-excel-modal-open]', '[data-excel-modal-close]');

document.querySelector('[data-excel-file]')?.addEventListener('change', (event) => {
    const file = event.target.files?.[0];

    document.querySelector('[data-excel-file-name]').textContent = file?.name ?? 'Pilih File';
    document.querySelector('[data-excel-submit]').disabled = ! file;
});

// Isian tidak valid di dalam "Data tambahan" harus terlihat supaya pesannya muncul.
document.querySelector('[data-customer-extra]')?.addEventListener('invalid', (event) => {
    event.currentTarget.open = true;
}, true);

// Pengaturan Struk: pratinjau mengikuti isian form sebelum disimpan.
// Ada dua kertas (panel di ponsel, kolom samping di layar lebar), keduanya diperbarui.
const receiptForm = document.querySelector('[data-receipt-form]');

if (receiptForm) {
    const papers = document.querySelectorAll('[data-paper]');
    const savedLogo = document.querySelector('[data-paper-logo]').getAttribute('src');

    const renderPaper = () => {
        const wide = receiptForm.elements.paper_size.value === '80mm';
        const file = receiptForm.elements.logo.files?.[0];
        const source = file ? URL.createObjectURL(file) : (receiptForm.elements.remove_logo?.checked ? null : savedLogo);

        const logoSize = receiptForm.elements.logo_size.value;
        receiptForm.querySelector('[data-logo-size-value]').textContent = `${logoSize}%`;

        papers.forEach((paper) => {
            paper.querySelector('[data-paper-logo]').style.width = `${logoSize}%`;
            paper.querySelectorAll('[data-paper-text]').forEach((line) => {
                const value = receiptForm.elements[line.dataset.paperText].value.trim();

                line.textContent = value;
                line.classList.toggle('hidden', value === '');
            });

            paper.querySelectorAll('[data-paper-toggle]').forEach((line) => {
                const box = receiptForm.querySelector(`[type="checkbox"][name="${line.dataset.paperToggle}"]`);

                line.classList.toggle('hidden', ! box.checked);
            });

            paper.classList.toggle('max-w-[302px]', wide);
            paper.classList.toggle('max-w-[219px]', ! wide);

            const logo = paper.querySelector('[data-paper-logo]');

            logo.classList.toggle('hidden', ! source);

            if (source) {
                logo.src = source;
            }
        });
    };

    receiptForm.addEventListener('input', renderPaper);
    receiptForm.addEventListener('change', renderPaper);
    renderPaper();

    wireModal(document.querySelector('[data-paper-modal]'), '[data-paper-modal-open]', '[data-paper-modal-close]');
}

initQuickMenu();
initScrollTop();

// Pintasan "Tambah Produk" dari layar Kasir: langsung buka form produk baru.
if (window.location.hash === '#tambah') {
    history.replaceState(null, '', window.location.pathname);
    document.querySelector('[data-product-modal-open="create"]')?.click();
}

// Aplikasi terpasang: bilah judul jendela selalu nama aplikasi, bukan nama tiap halaman.
if (window.matchMedia('(display-mode: standalone)').matches) {
    document.title = 'Y-POS (Point of Sales)';
}
