export function lockScroll() {
    const gutterReserved = getComputedStyle(document.documentElement).scrollbarGutter.startsWith('stable');
    const scrollbarWidth = gutterReserved ? 0 : window.innerWidth - document.documentElement.clientWidth;
    document.documentElement.style.setProperty('--scroll-lock-gap', `${scrollbarWidth}px`);
    document.body.style.overflow = 'hidden';
}

export function unlockScroll() {
    document.body.style.overflow = '';
    document.documentElement.style.removeProperty('--scroll-lock-gap');
}
