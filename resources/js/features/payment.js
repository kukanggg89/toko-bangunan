export function initPaymentProofPreview() {
    const input = document.querySelector('[data-proof-input]');
    const previewWrap = document.querySelector('[data-proof-preview-wrap]');
    const previewImg = document.querySelector('[data-proof-preview-img]');
    const previewName = document.querySelector('[data-proof-preview-name]');
    const emptyState = document.querySelector('[data-proof-empty]');
    if (!input || !previewWrap || !previewImg) return;

    const showPreview = (visible) => {
        previewWrap.classList.toggle('hidden', !visible);
        emptyState?.classList.toggle('hidden', visible);
    };

    input.addEventListener('change', () => {
        const file = input.files && input.files[0];
        if (!file) {
            showPreview(false);
            return;
        }
        const reader = new FileReader();
        reader.onload = (e) => {
            previewImg.src = String(e.target?.result || '');
            if (previewName) previewName.textContent = `${file.name} (${Math.round(file.size / 1024)} KB)`;
            showPreview(true);
        };
        reader.readAsDataURL(file);
    });

    initProofDrop(input);
}

function initProofDrop(input) {
    const zone = document.querySelector('[data-proof-drop]');
    if (!zone) return;

    const setActive = (active) => zone.classList.toggle('border-ink', active);
    zone.addEventListener('dragover', (event) => {
        event.preventDefault();
        setActive(true);
    });
    zone.addEventListener('dragleave', () => setActive(false));
    zone.addEventListener('drop', (event) => {
        event.preventDefault();
        setActive(false);
        if (!event.dataTransfer?.files.length) return;
        input.files = event.dataTransfer.files;
        input.dispatchEvent(new Event('change'));
    });
}

export function initPaymentProgress() {
    document.querySelectorAll('[data-countdown-progress]').forEach((bar) => {
        const deadline = Date.parse(bar.getAttribute('data-countdown-progress') || '');
        const windowMs = Number(bar.getAttribute('data-window-ms'));
        if (Number.isNaN(deadline) || !windowMs) return;

        const render = () => {
            const remaining = Math.min(1, Math.max(0, (deadline - Date.now()) / windowMs));
            bar.style.width = `${remaining * 100}%`;
        };

        render();
        window.setInterval(render, 60000);
    });
}

export function initPaymentCountdowns() {
    document.querySelectorAll('[data-countdown-iso]').forEach((el) => {
        const deadline = Date.parse(el.getAttribute('data-countdown-iso') || '');
        if (Number.isNaN(deadline)) return;

        const render = () => {
            const diff = Math.max(0, deadline - Date.now());
            if (diff === 0) {
                el.textContent = 'Waktu habis';
                return;
            }
            const hours = Math.floor(diff / 3600000);
            const mins = Math.floor((diff % 3600000) / 60000);
            const secs = Math.floor((diff % 60000) / 1000);
            const pad = (n) => String(n).padStart(2, '0');
            el.textContent = `${pad(hours)}:${pad(mins)}:${pad(secs)}`;
        };

        render();
        window.setInterval(render, 1000);
    });
}
