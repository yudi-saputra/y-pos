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
