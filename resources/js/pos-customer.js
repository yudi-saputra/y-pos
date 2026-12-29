import { db, deviceReady, enqueue, syncNow } from './pos-offline';

/**
 * Tambah pelanggan langsung dari sheet pembayaran. Offline-first: disimpan ke
 * IndexedDB + outbox, sehingga terkirim lebih dulu daripada transaksinya.
 */

/** UUID v4; `randomUUID` tidak tersedia di HTTP non-localhost (mis. diakses lewat IP LAN). */
const uuidV4 = () => crypto.randomUUID?.()
    ?? '10000000-1000-4000-8000-100000000000'.replace(/[018]/g, (c) => (Number(c) ^ (crypto.getRandomValues(new Uint8Array(1))[0] & (15 >> (Number(c) / 4)))).toString(16));

/** Samakan penulisan nomor: spasi/tanda baca diabaikan, +62 dianggap 0. */
const normalizePhone = (phone) => String(phone ?? '').replace(/\D/g, '').replace(/^62/, '0');

const addOption = (select, customer) => {
    const option = new Option(`${customer.name} (${customer.phone ?? '-'})`, customer.uuid);
    option.dataset.phone = customer.phone ?? '';
    select.add(option);
};

export function initQuickCustomer(sheet) {
    const select = sheet?.querySelector('[data-checkout-customer]');
    const panel = sheet?.querySelector('[data-quick-customer]');

    if (! select || ! panel) {
        return;
    }

    const toggle = sheet.querySelector('[data-quick-customer-toggle]');
    const name = panel.querySelector('[data-quick-customer-name]');
    const phone = panel.querySelector('[data-quick-customer-phone]');
    const error = panel.querySelector('[data-quick-customer-error]');
    const notice = sheet.querySelector('[data-quick-customer-notice]');
    const save = panel.querySelector('[data-quick-customer-save]');

    // Pelanggan yang belum ada di HTML (mis. ditambah saat offline) diambil dari perangkat.
    deviceReady.then(() => db.customers.toArray()).then((customers) => {
        const known = new Set([...select.options].map((option) => option.value));

        customers
            .filter((customer) => ! known.has(customer.uuid) && ! customer.deleted_at && customer.is_active !== false)
            .forEach((customer) => addOption(select, customer));
    });

    const setOpen = (open) => {
        panel.classList.toggle('hidden', ! open);
        panel.classList.toggle('flex', open);
        toggle.setAttribute('aria-expanded', String(open));
        error.classList.add('hidden');

        if (open) {
            notice.classList.add('hidden');
            name.focus();
        } else {
            name.value = '';
            phone.value = '';
        }
    };

    const choose = (uuid, message) => {
        select.value = uuid;
        setOpen(false);
        notice.textContent = message;
        notice.classList.remove('hidden');
    };

    const submit = async () => {
        const data = { name: name.value.trim(), phone: phone.value.trim() };

        if (! data.name || ! data.phone) {
            error.textContent = 'Nama dan No. HP wajib diisi.';
            error.classList.remove('hidden');
            (data.name ? phone : name).focus();

            return;
        }

        const duplicate = [...select.options].find((option) => option.value && normalizePhone(option.dataset.phone) === normalizePhone(data.phone));

        if (duplicate) {
            choose(duplicate.value, `No. HP sudah terdaftar, memakai ${duplicate.text}.`);

            return;
        }

        save.disabled = true;

        try {
            const customer = { uuid: uuidV4(), ...data, type: 'reguler', is_active: true };

            await db.transaction('rw', db.customers, db.outbox, async () => {
                await db.customers.put({ ...customer, updated_at: new Date().toISOString() });
                await enqueue('customer', 'create', customer.uuid, customer);
            });

            addOption(select, customer);
            choose(customer.uuid, `${customer.name} ditambahkan.`);
            syncNow().catch(() => {});
        } catch {
            error.textContent = 'Gagal menyimpan pelanggan. Coba lagi.';
            error.classList.remove('hidden');
        } finally {
            save.disabled = false;
        }
    };

    toggle.addEventListener('click', () => setOpen(panel.classList.contains('hidden')));
    panel.querySelector('[data-quick-customer-cancel]').addEventListener('click', () => setOpen(false));
    save.addEventListener('click', submit);
    panel.addEventListener('input', () => error.classList.add('hidden'));
    panel.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && event.target.matches('input')) {
            event.preventDefault();
            submit();
        }
    });
}
