import 'bootstrap';

window.addEventListener('DOMContentLoaded', () => {
    const key = 'cc-theme';
    const saved = localStorage.getItem(key);
    if (saved) document.documentElement.setAttribute('data-bs-theme', saved);

    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const next = document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
            document.documentElement.setAttribute('data-bs-theme', next);
            localStorage.setItem(key, next);
        });
    });
});
