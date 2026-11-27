export function initDoubleSubmitGuard() {
    document.querySelectorAll('form[data-prevent-double]').forEach((form) => {
        form.addEventListener('submit', () => {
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
        button.addEventListener('click', async () => {
            const value = button.getAttribute('data-copy-text') || '';
            if (!value) return;
            try {
                await navigator.clipboard.writeText(value);
                const original = button.textContent;
                button.textContent = 'Tersalin';
                window.setTimeout(() => {
                    button.textContent = original;
                }, 1600);
            } catch {
                button.textContent = 'Gagal salin';
            }
        });
    });
}
