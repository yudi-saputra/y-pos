/**
 * Lapor perangkat dan lokasi ke server (Pengaturan → Perangkat dan Lokasi).
 * Paling sering sekali per 5 menit per akun. Gagal (offline, izin ditolak) diabaikan.
 */
const KEY = 'ypos:device-ping';
const EVERY = 5 * 60 * 1000;

function position() {
    return new Promise((resolve) => {
        if (!navigator.geolocation || !window.isSecureContext) {
            resolve(null);

            return;
        }

        navigator.geolocation.getCurrentPosition(
            ({ coords }) => resolve({ latitude: coords.latitude, longitude: coords.longitude, accuracy: coords.accuracy }),
            () => resolve(null),
            { enableHighAccuracy: true, timeout: 15000, maximumAge: EVERY },
        );
    });
}

async function ping(userId) {
    const [lastUser, lastAt] = (localStorage.getItem(KEY) ?? '').split(':');

    if (!navigator.onLine || (lastUser === userId && Date.now() - Number(lastAt) < EVERY)) {
        return;
    }

    const model = await navigator.userAgentData?.getHighEntropyValues(['model']).then((data) => data.model, () => null);
    const device = {
        is_app: window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true,
        touch: navigator.maxTouchPoints > 1,
        screen: `${window.screen.width}x${window.screen.height}`,
        model: model || null,
    };

    try {
        // Kirim dulu tanpa lokasi: dialog izin bisa dibiarkan terbuka tanpa jawaban.
        await window.axios.post('/device/ping', device);
        localStorage.setItem(KEY, `${userId}:${Date.now()}`);

        const location = await position();

        if (location) {
            await window.axios.post('/device/ping', { ...device, ...location });
        }
    } catch {
        // Offline atau sesi habis: coba lagi saat halaman berikutnya dibuka.
    }
}

export function initDevicePing() {
    const userId = document.body.dataset.kasirId;

    if (!userId) {
        return;
    }

    ping(userId);

    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') {
            ping(userId);
        }
    });
}
