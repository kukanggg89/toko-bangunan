import { showToast } from './toast';

export function initDoubleSubmitGuard() {
    document.querySelectorAll('form[data-prevent-double]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (event.defaultPrevented) return;
            const btn = form.querySelector('button[type="submit"]');
            if (!btn) return;
            btn.disabled = true;
            const loadingText = btn.getAttribute('data-loading-text') || 'Memproses...';
            btn.textContent = loadingText;
        });
    });
}

export function initCopyButtons() {
    document.querySelectorAll('[data-copy-text]').forEach((button) => {
        const status = button.querySelector('[data-copy-status]');
        let resetTimer;

        button.addEventListener('click', async () => {
            const value = button.getAttribute('data-copy-text') || '';
            if (!value) return;
            try {
                await navigator.clipboard.writeText(value);
            } catch {
                showToast('Gagal menyalin. Salin manual, ya.', 'error');
                return;
            }
            button.setAttribute('data-copied', '');
            if (status) status.textContent = 'Tersalin';
            window.clearTimeout(resetTimer);
            resetTimer = window.setTimeout(() => {
                button.removeAttribute('data-copied');
                if (status) status.textContent = '';
            }, 1600);
        });
    });
}
