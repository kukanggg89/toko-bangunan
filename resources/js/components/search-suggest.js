import { formatRupiah } from '../lib/format';

const DEBOUNCE_MS = 200;
const TIMEOUT_MS = 5000;
const MIN_LENGTH = 2;

const imageBase = (url) => (url ?? '').replace(/\.(jpe?g|png|webp|avif)$/i, '');

export default (endpoint, listboxId) => ({
    items: [],
    term: '',
    active: -1,
    open: false,
    timer: null,
    controller: null,

    init() {
        const input = this.searchInput();
        input.setAttribute('role', 'combobox');
        input.setAttribute('autocomplete', 'off');
        input.setAttribute('aria-autocomplete', 'list');
        input.setAttribute('aria-controls', listboxId);
    },

    searchInput() {
        return this.$root.querySelector('input[type="search"]');
    },

    syncAria() {
        const input = this.searchInput();
        input.setAttribute('aria-expanded', String(this.open));
        if (this.active < 0) input.removeAttribute('aria-activedescendant');
        else input.setAttribute('aria-activedescendant', `${listboxId}-${this.active}`);
    },

    query(value) {
        this.term = value.trim();
        window.clearTimeout(this.timer);
        if (this.term.length < MIN_LENGTH) {
            this.controller?.abort();
            this.close();
            return;
        }
        this.timer = window.setTimeout(() => this.fetchItems(this.term), DEBOUNCE_MS);
    },

    async fetchItems(term) {
        this.controller?.abort();
        this.controller = new AbortController();
        const { signal } = this.controller;
        const timeout = window.setTimeout(() => this.controller?.abort(), TIMEOUT_MS);

        try {
            const response = await fetch(`${endpoint}?q=${encodeURIComponent(term)}`, {
                headers: { Accept: 'application/json' },
                signal,
            });
            if (!response.ok) throw new Error(String(response.status));
            const payload = await response.json();
            if (term !== this.term) return;
            this.items = payload.items ?? [];
            this.active = -1;
            this.open = true;
        } catch {
            if (!signal.aborted) this.close();
        } finally {
            window.clearTimeout(timeout);
        }
    },

    move(step) {
        if (!this.open || this.items.length === 0) return;
        const count = this.items.length;
        this.active = (this.active + step + count) % count;
    },

    choose(event) {
        const item = this.items[this.active];
        if (!this.open || !item) return;
        event.preventDefault();
        window.location.href = item.url;
    },

    close() {
        this.open = false;
        this.active = -1;
    },

    escape(event) {
        if (!this.open) return;
        event.preventDefault();
        event.stopPropagation();
        this.close();
    },

    avifOf(item) {
        return `${imageBase(item.image)}.avif`;
    },

    fallbackOf(item) {
        const base = imageBase(item.image);
        return base === item.image ? `${base}.jpg` : item.image;
    },

    priceOf(item) {
        return `${formatRupiah(item.price)} / ${item.unit}`;
    },

    get statusText() {
        if (!this.open) return '';
        return this.items.length === 0 ? `Tidak ada produk untuk ${this.term}` : `${this.items.length} saran produk`;
    },
});
