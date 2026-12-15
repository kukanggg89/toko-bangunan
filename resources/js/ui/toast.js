function dismissToast(toast) {
    toast.style.opacity = '0';
    toast.style.transform = 'translateY(-8px)';
    toast.style.transition = 'opacity 180ms ease, transform 180ms ease';
    window.setTimeout(() => toast.remove(), 200);
}

const ACTION_EXTRA_MS = 2000;

const durationOf = (toast) => Number(toast.dataset.toastMs);

function startPausableTimer(toast, durationMs) {
    let remaining = durationMs;
    let startedAt = 0;
    let timer = null;

    const run = () => {
        startedAt = Date.now();
        timer = window.setTimeout(() => dismissToast(toast), remaining);
    };
    const pause = () => {
        if (timer === null) return;
        window.clearTimeout(timer);
        timer = null;
        remaining -= Date.now() - startedAt;
    };
    const resume = () => {
        if (timer !== null || toast.matches(':hover') || toast.contains(document.activeElement)) return;
        run();
    };

    toast.addEventListener('mouseenter', pause);
    toast.addEventListener('focusin', pause);
    toast.addEventListener('mouseleave', resume);
    toast.addEventListener('focusout', () => window.setTimeout(resume));
    run();
}

function bindToast(toast, durationMs) {
    toast.querySelector('[data-toast-close]')?.addEventListener('click', () => dismissToast(toast));
    if (durationMs > 0) startPausableTimer(toast, durationMs);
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

    root.querySelectorAll('[data-toast-dynamic]').forEach((previous) => previous.remove());
    toast.setAttribute('data-toast-dynamic', '');
    root.appendChild(toast);
    bindToast(toast, durationOf(toast) + (action ? ACTION_EXTRA_MS : 0));
}

export function initToasts() {
    document.querySelectorAll('#toast-root [data-toast]').forEach((toast) => {
        bindToast(toast, durationOf(toast));
    });
}
