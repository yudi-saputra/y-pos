/**
 * Service Worker Y-POS — app shell PWA (docs/04-ARCHITECTURE.md §6).
 *
 * Strategi:
 * - Precache app shell saat install (offline siap setelah kunjungan pertama).
 * - Navigasi halaman: network-first, fallback ke cache halaman itu sendiri.
 *   Struk yang belum pernah dibuka memakai cangkang struk (diisi dari IndexedDB).
 * - Aset statis (build, ikon, manifest): cache-first.
 * - API /api/v1/*: network-only (offline-first ditangani IndexedDB/outbox, bukan SW).
 */

const VERSION = 'ypos-v7';
const SHELL_CACHE = `${VERSION}-shell`;
const ASSET_CACHE = `${VERSION}-assets`;

const RECEIPT_SHELL = '/receipts/_offline';

const SHELL_URLS = [
    '/manifest.json',
    '/icons/icon-192.png',
    '/icons/icon-512.png',
    '/icons/icon-maskable-512.png',
    '/icons/apple-touch-icon.png',
    '/icons/logo.svg',
    '/icons/favicon.svg',
    '/favicon.ico',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        (async () => {
            const shell = await caches.open(SHELL_CACHE);
            const assets = await caches.open(ASSET_CACHE);

            // Halaman root & login disimpan agar app shell bisa dibuka offline.
            await shell.addAll(SHELL_URLS);

            for (const url of ['/', '/login']) {
                try {
                    const response = await fetch(url, { credentials: 'same-origin' });

                    // Hanya simpan bila tidak di-redirect (mis. tamu diarahkan ke /onboarding),
                    // supaya cache '/' tidak berisi halaman yang salah.
                    if (response.ok && new URL(response.url).pathname === url) {
                        await shell.put(url, response.clone());
                    }
                } catch {
                    // Server belum bisa diakses saat install — lewati, nanti di-cache saat runtime.
                }
            }

            // Precache bundle Vite (nama ber-hash) dari build/manifest.json
            // supaya CSS/JS tersedia saat offline walau halaman dibuka sebelum SW aktif.
            try {
                const response = await fetch('/build/manifest.json');

                if (response.ok) {
                    const manifest = await response.json();
                    const files = Object.values(manifest)
                        .map((entry) => entry.file)
                        .filter(Boolean)
                        .map((file) => `/build/${file}`);

                    await assets.addAll([...new Set(files)]);
                }
            } catch {
                // Build manifest belum ada (mis. mode dev) — lewati.
            }

            await self.skipWaiting();
        })(),
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        (async () => {
            const keys = await caches.keys();

            await Promise.all(
                keys.filter((key) => ! key.startsWith(VERSION)).map((key) => caches.delete(key)),
            );

            await self.clients.claim();
        })(),
    );
});

self.addEventListener('fetch', (event) => {
    const { request } = event;
    const url = new URL(request.url);

    if (request.method !== 'GET' || url.origin !== self.location.origin) {
        return;
    }

    // API & endpoint dinamis: network-only (jangan pernah di-cache).
    if (url.pathname.startsWith('/api/') || url.pathname.startsWith('/sanctum/')) {
        return;
    }

    // Navigasi halaman: network-first + fallback cache.
    if (request.mode === 'navigate') {
        event.respondWith(
            (async () => {
                try {
                    const response = await fetch(request);

                    if (response.ok) {
                        const cache = await caches.open(SHELL_CACHE);
                        await cache.put(request, response.clone());
                    }

                    return response;
                } catch {
                    const cache = await caches.open(SHELL_CACHE);
                    let cached = await cache.match(request);

                    if (! cached && url.pathname.startsWith('/receipts/')) {
                        cached = await cache.match(RECEIPT_SHELL);
                    }

                    // Jangan menampilkan halaman lain di URL ini: kasir akan mengira
                    // aksinya gagal (mis. struk berubah jadi layar Kasir).
                    return cached || new Response(
                        '<!DOCTYPE html><html lang="id"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
                        + '<title>Offline | Y-POS</title><body style="font-family:sans-serif;text-align:center;padding:48px 16px">'
                        + '<p>Halaman ini belum tersedia saat offline.</p><p><a href="/">Ke Menu Kasir</a></p></body></html>',
                        { status: 503, headers: { 'Content-Type': 'text/html; charset=UTF-8' } },
                    );
                }
            })(),
        );

        return;
    }

    // Aset statis (build Vite, ikon, gambar): cache-first lalu simpan.
    if (
        url.pathname.startsWith('/build/') ||
        url.pathname.startsWith('/icons/') ||
        url.pathname === '/manifest.json' ||
        url.pathname === '/favicon.ico' ||
        /\.(?:css|js|png|jpg|jpeg|svg|webp|ico|woff2?)$/.test(url.pathname)
    ) {
        event.respondWith(
            (async () => {
                const cache = await caches.open(ASSET_CACHE);
                const cached = await cache.match(request);

                if (cached) {
                    return cached;
                }

                const response = await fetch(request);

                if (response.ok) {
                    await cache.put(request, response.clone());
                }

                return response;
            })(),
        );
    }
});

/** Simpan halaman yang dibutuhkan untuk berjualan offline (butuh sesi login). */
async function warm(urls) {
    const cache = await caches.open(SHELL_CACHE);

    await Promise.all(urls.map(async (url) => {
        try {
            const response = await fetch(url, { credentials: 'same-origin' });

            // Redirect (mis. sesi habis → /login) jangan menimpa halaman yang benar.
            if (response.ok && ! response.redirected) {
                await cache.put(url, response);
            }
        } catch {
            // Offline: pertahankan cache lama.
        }
    }));
}

/** SKIP_WAITING (update SW) dan WARM (dikirim halaman app shell setelah dimuat). */
self.addEventListener('message', (event) => {
    if (event.data === 'SKIP_WAITING') {
        self.skipWaiting();
    }

    if (event.data?.type === 'WARM') {
        event.waitUntil(warm(['/', '/checkout', RECEIPT_SHELL]));
    }
});
