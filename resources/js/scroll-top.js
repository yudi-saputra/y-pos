/**
 * Tombol mengambang "Ke atas". Muncul setelah halaman digeser cukup jauh, dan selalu
 * duduk di atas bar bawah yang sedang tampil ([data-bottom-bar]: menu, keranjang, simpan).
 */
const SHOW_AFTER = 300;
const GAP = 12;

export function initScrollTop() {
    const button = document.querySelector('[data-scroll-top]');

    if (! button) {
        return;
    }

    const bars = [...document.querySelectorAll('[data-bottom-bar]')];
    let queued = false;

    const update = () => {
        queued = false;

        const show = window.scrollY > SHOW_AFTER;
        button.classList.toggle('hidden', ! show);
        button.classList.toggle('grid', show);

        if (! show) {
            return;
        }

        // Bar yang tersembunyi tingginya 0, jadi diabaikan.
        const tops = bars
            .map((bar) => bar.getBoundingClientRect())
            .filter((rect) => rect.height > 0)
            .map((rect) => rect.top);

        button.style.bottom = `${window.innerHeight - Math.min(window.innerHeight, ...tops) + GAP}px`;
    };

    const schedule = () => {
        if (! queued) {
            queued = true;
            window.requestAnimationFrame(update);
        }
    };

    button.addEventListener('click', () => {
        const calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        window.scrollTo({ top: 0, behavior: calm ? 'auto' : 'smooth' });
    });

    window.addEventListener('scroll', schedule, { passive: true });
    window.addEventListener('resize', schedule);

    // Bar keranjang bisa muncul tanpa ada scroll (mis. baru menambah produk).
    if (window.ResizeObserver) {
        const observer = new ResizeObserver(schedule);
        bars.forEach((bar) => observer.observe(bar));
    }

    update();
}
