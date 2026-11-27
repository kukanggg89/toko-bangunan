export function showToast(message, type = 'success', action = null) {
    const root = document.getElementById('toast-root');
    if (!root) return;

    root.querySelectorAll('[data-toast-dynamic]').forEach((el) => el.remove());

    const isError = type === 'error';
    const wrapper = document.createElement('div');
    wrapper.setAttribute('data-toast', '');
    wrapper.setAttribute('data-toast-dynamic', 'true');
    wrapper.setAttribute('role', isError ? 'alert' : 'status');
    wrapper.className = isError
        ? 'toast-enter pointer-events-auto flex items-center gap-3 rounded-2xl bg-[#991B1B] px-4 py-3.5 text-sm text-white shadow-[0_12px_32px_rgba(153,27,27,0.28)]'
        : 'toast-enter pointer-events-auto flex items-center gap-3 rounded-2xl bg-ink px-4 py-3.5 text-sm text-white shadow-[0_12px_32px_rgba(24,24,27,0.22)]';

    const iconWrap = document.createElement('span');
    iconWrap.className = isError
        ? 'flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-white/15 text-white'
        : 'flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#166534] text-white';
    iconWrap.innerHTML = isError
        ? '<svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16.5v.5"/></svg>'
        : '<svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>';

    const text = document.createElement('p');
    text.className = 'flex-1 font-medium leading-snug';
    text.textContent = message;

    const closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.setAttribute('aria-label', 'Tutup notifikasi');
    closeBtn.className = 'inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-[#A1A1AA] hover:bg-white/10 hover:text-white';
    closeBtn.innerHTML = '<svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>';

    const dismiss = () => {
        wrapper.style.opacity = '0';
        wrapper.style.transform = 'translateY(8px)';
        wrapper.style.transition = 'opacity 180ms ease, transform 180ms ease';
        window.setTimeout(() => wrapper.remove(), 200);
    };

    closeBtn.addEventListener('click', dismiss);
    wrapper.append(iconWrap, text);
    if (action) {
        const link = document.createElement('a');
        link.href = action.href;
        link.textContent = action.label;
        link.className = 'inline-flex min-h-11 shrink-0 items-center rounded-full px-3 font-semibold text-white underline underline-offset-4 hover:bg-white/10';
        wrapper.append(link);
    }
    wrapper.append(closeBtn);
    root.appendChild(wrapper);
    window.setTimeout(dismiss, isError ? 4600 : action ? 5000 : 3000);
}

export function initToasts() {
    document.querySelectorAll('[data-toast]').forEach((toast) => {
        const dismiss = () => {
            toast.style.opacity = '0';
            toast.style.transform = 'translateY(8px)';
            toast.style.transition = 'opacity 180ms ease, transform 180ms ease';
            window.setTimeout(() => toast.remove(), 200);
        };

        const closeBtn = toast.querySelector('[data-toast-close]');
        if (closeBtn) closeBtn.addEventListener('click', dismiss);

        const autoMs = parseInt(toast.getAttribute('data-toast-ms') || '3200', 10);
        if (autoMs > 0) window.setTimeout(dismiss, autoMs);
    });
}
