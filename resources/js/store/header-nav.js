import { lockScroll, unlockScroll } from '../lib/scroll-lock';

export default () => ({
    searchOpen: false,
    drawerOpen: false,
    accountOpen: false,

    toggleSearch() {
        this.searchOpen = !this.searchOpen;
        if (this.searchOpen) {
            this.$nextTick(() => document.getElementById('global-search-input')?.focus());
        }
    },

    closeSearch() {
        this.searchOpen = false;
    },

    openDrawer() {
        this.drawerOpen = true;
        lockScroll();
    },

    closeDrawer() {
        this.drawerOpen = false;
        unlockScroll();
    },

    toggleAccount() {
        this.accountOpen = !this.accountOpen;
    },

    closeAll() {
        if (this.drawerOpen) this.closeDrawer();
        this.searchOpen = false;
        this.accountOpen = false;
    },
});
