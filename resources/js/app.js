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
