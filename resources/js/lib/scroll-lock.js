export function lockScroll() {
    const scrollbarWidth = window.innerWidth - document.documentElement.clientWidth;
    document.documentElement.style.setProperty('--scroll-lock-gap', `${scrollbarWidth}px`);
    document.body.style.overflow = 'hidden';
}

export function unlockScroll() {
    document.body.style.overflow = '';
    document.documentElement.style.removeProperty('--scroll-lock-gap');
}
