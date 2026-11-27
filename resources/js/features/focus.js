export function releasePointerFocusOnLeave() {
    window.addEventListener('pagehide', () => {
        const active = document.activeElement;
        if (active instanceof HTMLElement && active !== document.body && !active.matches(':focus-visible')) {
            active.blur();
        }
    });
}
