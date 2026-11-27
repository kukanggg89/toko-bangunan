function dismissToast(toast) {
    toast.style.opacity = '0';
    toast.style.transform = 'translateY(8px)';
    toast.style.transition = 'opacity 180ms ease, transform 180ms ease';
    window.setTimeout(() => toast.remove(), 200);
}

function bindToast(toast, durationMs) {
    toast.querySelector('[data-toast-close]')?.addEventListener('click', () => dismissToast(toast));
    if (durationMs > 0) window.setTimeout(() => dismissToast(toast), durationMs);
}

function buildToast(type, message, action) {
    const template = document.querySelector(`template[data-toast-template="${type}"]`);
    const toast = template?.content.firstElementChild?.cloneNode(true);
    if (!toast) return null;

    toast.querySelector('[data-toast-message]').textContent = message;

    const actionLink = toast.querySelector('[data-toast-action]');
    if (actionLink && action) {
        actionLink.href = action.href;
        actionLink.textContent = action.label;
        actionLink.hidden = false;
    } else {
        actionLink?.remove();
    }

    return toast;
}

export function showToast(message, type = 'success', action = null) {
    const root = document.getElementById('toast-root');
    const toast = buildToast(type === 'error' ? 'error' : 'success', message, action);
    if (!root || !toast) return;

    root.querySelectorAll('[data-toast-dynamic]').forEach((el) => el.remove());
    toast.setAttribute('data-toast-dynamic', '');
    root.appendChild(toast);
    bindToast(toast, type === 'error' ? 4600 : action ? 5000 : 3000);
}

export function initToasts() {
    document.querySelectorAll('#toast-root [data-toast]').forEach((toast) => {
        bindToast(toast, parseInt(toast.dataset.toastMs || '3200', 10));
    });
}
