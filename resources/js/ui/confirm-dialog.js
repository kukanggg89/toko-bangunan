import { lockScroll, unlockScroll } from '../lib/scroll-lock';

export default () => ({
    open: false,
    trigger: null,

    show() {
        this.trigger = document.activeElement;
        this.open = true;
        lockScroll();
    },

    hide() {
        if (!this.open) return;
        this.open = false;
        unlockScroll();
        this.trigger?.focus();
    },
});
