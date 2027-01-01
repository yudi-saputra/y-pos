/**
 * Menu Pintas di layar Kasir (owner). "Atur" memilih menu yang tampil;
 * pilihan disimpan per perangkat, jadi tetap jalan offline.
 */
const KEY = 'ypos:quick-menu';

export function initQuickMenu() {
    const dialog = document.querySelector('[data-quick-menu]');

    if (! dialog) {
        return;
    }

    const grid = dialog.querySelector('[data-quick-menu-grid]');
    const edit = dialog.querySelector('[data-quick-menu-edit]');
    const items = [...grid.querySelectorAll('[data-quick-item]')];

    const saved = (() => {
        try {
            const value = JSON.parse(localStorage.getItem(KEY));

            return Array.isArray(value) ? value : null;
        } catch {
            return null;
        }
    })();

    const chosen = new Set(saved ?? items.filter((item) => item.dataset.default === '1').map((item) => item.dataset.quickItem));
    const editing = () => grid.hasAttribute('data-editing');

    const render = () => {
        items.forEach((item) => {
            const on = chosen.has(item.dataset.quickItem);
            const link = item.querySelector('a');

            item.hidden = ! editing() && ! on;

            if (editing()) {
                link.setAttribute('role', 'checkbox');
                link.setAttribute('aria-checked', String(on));
            } else {
                link.removeAttribute('role');
                link.removeAttribute('aria-checked');
            }
        });

        dialog.querySelector('[data-quick-menu-hint]').classList.toggle('hidden', ! editing());
        dialog.querySelector('[data-quick-menu-empty]').classList.toggle('hidden', editing() || chosen.size > 0);
        edit.textContent = editing() ? 'Selesai' : 'Atur';
        edit.setAttribute('aria-pressed', String(editing()));
    };

    const setOpen = (open) => {
        grid.removeAttribute('data-editing');
        render();
        dialog.classList.toggle('hidden', ! open);
        dialog.classList.toggle('flex', open);
    };

    document.querySelectorAll('[data-quick-menu-open]').forEach((button) => button.addEventListener('click', () => setOpen(true)));
    dialog.querySelectorAll('[data-quick-menu-close]').forEach((el) => el.addEventListener('click', () => setOpen(false)));
    document.addEventListener('keydown', (event) => event.key === 'Escape' && setOpen(false));

    edit.addEventListener('click', () => {
        grid.toggleAttribute('data-editing');
        render();
    });

    grid.addEventListener('click', (event) => {
        const item = event.target.closest('[data-quick-item]');

        if (! editing() || ! item) {
            return;
        }

        // Saat mengatur, ketukan mencentang menu, bukan membuka halamannya.
        event.preventDefault();

        const key = item.dataset.quickItem;

        if (chosen.has(key)) {
            chosen.delete(key);
        } else {
            chosen.add(key);
        }

        localStorage.setItem(KEY, JSON.stringify([...chosen]));
        render();
    });
}
