import './bootstrap';

// Toggle visibilitas input password (tombol mata di form auth)
document.querySelectorAll('[data-toggle-password]').forEach((button) => {
    button.addEventListener('click', () => {
        const input = document.getElementById(button.dataset.togglePassword);

        if (! input) {
            return;
        }

        const visible = input.type === 'text';
        input.type = visible ? 'password' : 'text';
        button.setAttribute('aria-label', visible ? 'Tampilkan password' : 'Sembunyikan password');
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
    const showProgress = () => pageProgress.classList.remove('hidden');

    window.addEventListener('pageshow', () => pageProgress.classList.add('hidden'));

    document.addEventListener('click', (event) => {
        const link = event.target.closest('a[href]');

        if (! link || link.target === '_blank' || link.getAttribute('href')?.startsWith('#')) {
            return;
        }

        showProgress();
    });

    document.addEventListener('submit', (event) => {
        const form = event.target;

        if (! (form instanceof HTMLFormElement)) {
            return;
        }

        showProgress();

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
