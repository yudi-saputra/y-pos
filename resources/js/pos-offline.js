import Dexie from 'dexie';

/**
 * Store IndexedDB (docs/04-ARCHITECTURE.md §3.1).
 * Semua entity sync memakai `uuid` sebagai primary key.
 */
export const db = new Dexie('ypos');

db.version(1).stores({
    categories: 'uuid, name, priority, is_visible, updated_at',
    products: 'uuid, name, category_uuid, is_active, updated_at',
    product_variants: 'uuid, product_uuid, updated_at',
    variant_options: 'uuid, variant_uuid, updated_at',
    discounts: 'uuid, name, is_active, updated_at',
    customers: 'uuid, name, phone, is_active, updated_at',
    transactions: 'uuid, invoice_no, kasir_id, created_at, status',
    transaction_items: 'uuid, transaction_uuid, product_uuid',
    held_carts: 'uuid, kasir_id, created_at',
    receivables: 'uuid, customer_uuid, status, updated_at',
    // Outbox: antrean operasi push (status: pending | syncing | applied | failed)
    outbox: 'uuid, status, created_at',
    // Meta: last_pull_at, device_id
    meta: 'key',
});

// v2: log kegagalan/konflik permanen (docs/04-ARCHITECTURE.md §3.4).
db.version(2).stores({
    sync_log: 'uuid, status, created_at',
});

/** Jumlah percobaan maksimum sebelum operasi dianggap gagal permanen. */
const MAX_ATTEMPTS = 5;

/** Exponential backoff (detik): 5, 10, 20, 40, 80 … maks 15 menit. */
const backoffMs = (attempts) => Math.min(15000 * 2 ** Math.max(0, attempts - 1), 900000);

const outboxUuid = () => crypto.randomUUID?.() ?? `op-${Date.now()}-${Math.random().toString(16).slice(2)}`;

const currentUserId = () => Number(document.body.dataset.kasirId) || null;

/** Meta yang bertahan saat data dibersihkan; counter & id perangkat menjaga nomor invoice unik. */
const KEPT_META = ['device_id', 'invoice_counter', 'user_id'];

/** Data yang bisa diunduh ulang dari server, jadi aman dihapus. */
const CACHED_STORES = [
    'categories', 'products', 'product_variants', 'variant_options', 'discounts',
    'customers', 'transactions', 'transaction_items', 'receivables',
];

/**
 * Bersihkan data milik pengguna di perangkat bersama. `outbox`, `sync_log`, dan
 * `held_carts` dipertahankan karena belum tentu ada salinannya di server.
 */
export async function wipeLocalData() {
    await Promise.all(CACHED_STORES.map((store) => db[store].clear()));
    await db.meta.where('key').noneOf(KEPT_META).delete();

    if ('caches' in window) {
        const keys = await window.caches.keys();

        await Promise.all(keys.filter((key) => key.endsWith('-shell')).map((key) => window.caches.delete(key)));
    }
}

/** Pengguna berganti tanpa logout (mis. sesi habis) → data pengguna lama dibuang dulu. */
async function claimDevice() {
    const userId = currentUserId();

    if (! userId) {
        return;
    }

    const previous = (await db.meta.get('user_id'))?.value;

    if (previous && previous !== userId) {
        await wipeLocalData();
    }

    await db.meta.put({ key: 'user_id', value: userId });
}

export const deviceReady = claimDevice().catch(() => {});

/** Tambah operasi ke antrean outbox (idempotent per uuid). */
export async function enqueue(entity, action, entityUuid, payload) {
    const op = {
        uuid: outboxUuid(),
        entity,
        action,
        entity_uuid: entityUuid,
        payload,
        user_id: currentUserId(),
        status: 'pending',
        attempts: 0,
        created_at: new Date().toISOString(),
    };

    await db.outbox.add(op);

    return op;
}

/** Batch operasi pending → dinonaktifkan sementara supaya tidak dobel kirim. */
async function pendingBatch(limit = 50) {
    const now = Date.now();

    // Ambil semua pending dulu, baru saring backoff + potong `limit`,
    // supaya operasi yang masih menunggu backoff tidak memblokir antrean lain.
    // Operasi pengguna lain ditahan sampai ia (atau owner) masuk: server mencatat
    // transaksi kasir atas nama sesi yang mengirim. Owner memakai kasir_id di payload.
    const isOwner = document.body.dataset.userRole === 'owner';
    const userId = currentUserId();

    const ready = (await db.outbox.where('status').equals('pending').sortBy('created_at'))
        .filter((op) => isOwner || ! op.user_id || op.user_id === userId)
        .filter((op) => ! op.next_attempt_at || Date.parse(op.next_attempt_at) <= now)
        .slice(0, limit);

    await db.outbox.bulkPut(ready.map((op) => ({ ...op, status: 'syncing' })));

    return ready;
}

/**
 * Catat kegagalan permanen / konflik ke log lokal agar bisa diperiksa owner.
 */
async function logFailure(op, error) {
    await db.sync_log.put({
        uuid: op.uuid,
        entity: op.entity,
        entity_uuid: op.entity_uuid ?? null,
        action: op.action ?? null,
        payload: op.payload ?? {},
        user_id: op.user_id ?? null,
        error: String(error ?? 'Gagal tidak diketahui'),
        attempts: op.attempts ?? 0,
        status: 'failed',
        created_at: new Date().toISOString(),
    });
}

/** Daftar kegagalan permanen (log) untuk ditampilkan/diperiksa owner. */
export async function listFailedOps() {
    return db.sync_log.where('status').equals('failed').toArray();
}

/** Coba ulang semua kegagalan permanen: kembalikan ke outbox sebagai pending. */
export async function retryFailedOps() {
    const failed = await listFailedOps();

    for (const log of failed) {
        const op = {
            uuid: log.uuid,
            entity: log.entity,
            action: log.action ?? 'create',
            entity_uuid: log.entity_uuid ?? null,
            payload: log.payload ?? {},
            user_id: log.user_id ?? null,
            status: 'pending',
            attempts: 0,
            created_at: log.created_at,
        };

        await db.outbox.put(op);
        await db.sync_log.delete(log.uuid);
    }

    await setSyncStatus();

    return failed.length;
}

/** Operasi yang macet di status `syncing` (tab ditutup saat push) dikembalikan ke `pending`. */
async function recoverStuckOps() {
    const stuck = await db.outbox.where('status').equals('syncing').toArray();

    if (stuck.length > 0) {
        await db.outbox.bulkPut(stuck.map((op) => ({ ...op, status: 'pending' })));
    }
}

const endpoint = (path) => `/api/v1/sync${path}`;

/**
 * Sesi server habis → 401/419. Ambil cookie CSRF baru lalu ulangi sekali; dengan
 * "Tetap masuk" sesi pulih sendiri dari cookie remember.
 */
async function withSession(request) {
    try {
        return await request();
    } catch (error) {
        if (! [401, 419].includes(error.response?.status)) {
            throw error;
        }

        await window.axios.get('/sanctum/csrf-cookie');

        return request();
    }
}

/** Kegagalan jaringan baru diberitahukan setelah beberapa kali berturut-turut. */
const FAILURES_BEFORE_ALERT = 3;

async function recordSyncResult(error) {
    if (! error) {
        await db.meta.delete('sync_problem');

        return;
    }

    const previous = (await db.meta.get('sync_problem'))?.value;

    await db.meta.put({
        key: 'sync_problem',
        value: { status: error.response?.status ?? null, count: (previous?.count ?? 0) + 1 },
    });
}

/** Banner di app shell: sync tidak boleh gagal diam-diam. */
async function renderSyncProblem() {
    const banner = document.querySelector('[data-sync-alert]');

    if (! banner) {
        return;
    }

    const problem = (await db.meta.get('sync_problem'))?.value;
    const status = problem?.status;
    let message = '';

    if (status === 401 || status === 419) {
        message = 'Sesi berakhir. Data tersimpan di perangkat, belum terkirim ke server.';
    } else if (status === 403) {
        message = 'Akun ini tidak diizinkan menyinkronkan data. Hubungi pemilik toko.';
    } else if ((problem?.count ?? 0) >= FAILURES_BEFORE_ALERT) {
        message = 'Sinkronisasi gagal berulang kali. Data aman di perangkat dan akan dicoba lagi.';
    }

    banner.classList.toggle('hidden', message === '');
    banner.querySelector('[data-sync-alert-text]').textContent = message;
    banner.querySelector('[data-sync-alert-login]').classList.toggle('hidden', ! [401, 419].includes(status));
}

/**
 * Push outbox ke server. Operasi yang gagal dikembalikan ke `pending` untuk retry berikut.
 */
export async function pushOutbox() {
    const ops = await pendingBatch();

    if (ops.length === 0) {
        return { sent: 0, applied: 0, failed: 0 };
    }

    const deviceId = await getDeviceId();

    try {
        const { data } = await withSession(() => window.axios.post(endpoint('/push'), {
            device_id: deviceId,
            operations: ops.map(({ uuid, entity, action, entity_uuid, payload }) => ({
                uuid, entity, action, entity_uuid, payload,
            })),
        }));

        const results = data?.data?.results ?? [];
        let applied = 0;
        let failed = 0;

        for (const op of ops) {
            const result = results.find((r) => r.uuid === op.uuid);

            if (result?.status === 'applied') {
                applied++;
                await db.outbox.delete(op.uuid);
                // Sukses setelah pernah gagal → bersihkan catatan kegagalan lama.
                await db.sync_log.delete(op.uuid);
            } else {
                failed++;
                const attempts = (op.attempts ?? 0) + 1;
                const error = result?.error ?? 'Tidak ada respons server';

                if (attempts >= MAX_ATTEMPTS) {
                    // Gagal permanen → keluarkan dari antrean, catat ke log untuk owner.
                    await db.outbox.delete(op.uuid);
                    await logFailure({ ...op, attempts }, error);
                } else {
                    await db.outbox.update(op.uuid, {
                        status: 'pending',
                        error,
                        attempts,
                        next_attempt_at: new Date(Date.now() + backoffMs(attempts)).toISOString(),
                    });
                }
            }
        }

        await setSyncStatus();

        return { sent: ops.length, applied, failed };
    } catch (error) {
        // Offline / jaringan gagal → kembalikan ke pending, jangan buang.
        await db.outbox.bulkPut(ops.map((op) => ({ ...op, status: 'pending' })));

        throw error;
    }
}

/** Simpan daftar entity hasil pull ke store lokal (upsert). */
async function storeEntities(data) {
    const upsert = (store, rows) => db[store].bulkPut(rows ?? []);

    await upsert('categories', data.categories);
    await upsert('products', data.products);
    await upsert('product_variants', data.product_variants);
    await upsert('variant_options', data.variant_options);
    await upsert('discounts', data.discounts);
    await upsert('customers', data.customers);
    await upsert('receivables', data.receivables);

    for (const transaction of data.transactions ?? []) {
        await db.transactions.put(transaction);
        await db.transaction_items.bulkPut(
            (transaction.items ?? []).map((item) => ({ ...item, transaction_uuid: transaction.uuid })),
        );
    }
}

/** Pull delta dari server sejak `last_pull_at`. */
export async function pullDelta() {
    const deviceId = await getDeviceId();
    const since = await db.meta.get('last_pull_at');
    const url = since ? `${endpoint('/pull')}?since=${encodeURIComponent(since.value)}&device_id=${deviceId}` : endpoint('/pull');

    const { data } = await withSession(() => window.axios.get(url));
    const payload = data?.data ?? {};

    await storeEntities(payload);
    await db.meta.put({ key: 'last_pull_at', value: payload.server_time });
    await setSyncStatus();

    return payload;
}

/** UUID perangkat (dipakai untuk sync & invoice). */
export async function getDeviceId() {
    const existing = await db.meta.get('device_id');

    if (existing) {
        return existing.value;
    }

    const value = crypto.randomUUID?.() ?? `dev-${Date.now()}`;
    await db.meta.put({ key: 'device_id', value });

    return value;
}

/** Kode perangkat pendek untuk nomor invoice: `INV-{deviceCode}-{YYYYMMDD}-{counter}`. */
export async function deviceShortCode() {
    const id = await getDeviceId();

    return id.replace(/-/g, '').slice(0, 6).toUpperCase();
}

/**
 * Update indikator status sync: dot online/offline di avatar profil (hijau/merah)
 * + ringkasan antrean di banner Pengaturan.
 */
export async function setSyncStatus() {
    await renderSyncProblem();

    const online = navigator.onLine;
    const dot = document.querySelector('[data-sync-status]');

    if (dot) {
        dot.classList.toggle('bg-[var(--color-success)]', online);
        dot.classList.toggle('bg-[var(--color-danger)]', ! online);
    }

    document.querySelectorAll('[data-sync-status-text]').forEach((el) => {
        el.textContent = `Status: ${online ? 'Online' : 'Offline'}`;
    });

    document.querySelectorAll('[data-sync-status-dot-menu]').forEach((el) => {
        el.classList.toggle('bg-[var(--color-success)]', online);
        el.classList.toggle('bg-[var(--color-danger)]', ! online);
    });

    document.querySelectorAll('[data-sync-status-text-menu]').forEach((el) => {
        el.textContent = online ? 'Online' : 'Offline';
    });

    // Ringkasan antrean & kegagalan di banner Pengaturan (bila ada).
    const queueLabel = document.querySelector('[data-sync-queue]');

    if (queueLabel) {
        const pending = await db.outbox.where('status').anyOf('pending', 'syncing').count();
        const failed = await db.sync_log.where('status').equals('failed').count();

        queueLabel.textContent = failed > 0
            ? `${pending} antrean • ${failed} gagal`
            : `${pending} antrean`;
    }
}

let running = null;
let stopped = false;

/** Satu siklus penuh: push outbox lalu pull delta. Panggilan bersamaan berbagi siklus yang sama. */
export function syncNow() {
    if (stopped || ! navigator.onLine) {
        return Promise.resolve(null);
    }

    running ??= runSync().finally(() => {
        running = null;
    });

    return running;
}

async function runSync() {
    try {
        await deviceReady;
        await recoverStuckOps();

        const pushed = await pushOutbox();
        await pullDelta();
        await recordSyncResult(null);

        window.dispatchEvent(new CustomEvent('sync:done', { detail: pushed }));

        return pushed;
    } catch (error) {
        // Outbox tetap utuh; dicoba lagi di interval berikutnya.
        await recordSyncResult(error);

        return null;
    } finally {
        setSyncStatus();
    }
}

/** Jumlah data yang belum sampai ke server (antrean + gagal). */
export async function unsentCount() {
    return (await db.outbox.count()) + (await db.sync_log.where('status').equals('failed').count());
}

/** Sebelum logout: coba kirim sekali lagi (maks. beberapa detik), lalu hentikan sync. */
export async function flushAndStop(timeoutMs = 5000) {
    await Promise.race([syncNow(), new Promise((resolve) => window.setTimeout(resolve, timeoutMs))]);
    stopped = true;

    return unsentCount();
}

export function resumeSync() {
    stopped = false;
}

/** Hidupkan sync otomatis (saat online, interval 60 detik saat foreground, event online/offline). */
export function startSyncEngine({ intervalMs = 60000 } = {}) {
    const boot = () => {
        setSyncStatus();
        syncNow();
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }

    window.addEventListener('online', () => { setSyncStatus(); syncNow(); });
    window.addEventListener('offline', setSyncStatus);
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') {
            syncNow();
        }
    });

    window.setInterval(() => {
        if (document.visibilityState === 'visible') {
            syncNow();
        }
    }, intervalMs);
}

// Hook debug/diagnostik dari console.
window.YPosOffline = { db, enqueue, syncNow, pushOutbox, pullDelta, retryFailedOps, listFailedOps };

// Hanya nyalakan mesin sync di halaman dalam app shell (ada badge sync).
// Halaman auth/onboarding belum punya user & tidak boleh memanggil API.
// Pengaturan tanpa avatar tetap perlu sync: cirinya ringkasan antrean.
if (document.querySelector('[data-sync-status], [data-sync-queue]')) {
    startSyncEngine();
}
