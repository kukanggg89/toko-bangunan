import { lockScroll, unlockScroll } from '../lib/scroll-lock';

const desktopQuery = window.matchMedia('(min-width: 64rem)');

export default () => ({
    drawerOpen: false,

    init() {
        desktopQuery.addEventListener('change', (event) => {
            if (event.matches) this.closeDrawer();
        });
    },

    openDrawer() {
        this.drawerOpen = true;
        lockScroll();
    },

    closeDrawer() {
        if (!this.drawerOpen) return;
        this.drawerOpen = false;
        unlockScroll();
    },
});
