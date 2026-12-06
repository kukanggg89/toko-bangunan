import { formatRupiah } from '../lib/format';

export default (variants, currentId) => ({
    variants,
    currentId,
    quantity: 1,
    buyActionsVisible: true,
    footerVisible: false,
    colorQuery: '',
    colorsOpen: false,
    hovered: null,

    init() {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.target === this.$refs.buyActions) this.buyActionsVisible = entry.isIntersecting;
                else this.footerVisible = entry.isIntersecting;
            });
        });
        observer.observe(this.$refs.buyActions);
        const footer = document.querySelector('footer');
        if (footer) observer.observe(footer);
    },

    get showStickyBar() {
        return !this.buyActionsVisible && !this.footerVisible;
    },

    setQuantity(value) {
        this.quantity = Number.parseInt(value, 10) || 1;
    },

    get clampedQuantity() {
        return Math.min(Math.max(1, this.quantity), Math.max(1, this.current.stock));
    },

    get isLowStock() {
        return this.current.stock > 0 && this.current.stock <= this.current.min_stock;
    },

    get formattedSubtotal() {
        return formatRupiah(this.current.price * this.clampedQuantity);
    },

    get current() {
        return this.variants.find((variant) => variant.id === this.currentId);
    },

    get brands() {
        return [...new Set(this.variants.map((variant) => variant.brand).filter(Boolean))];
    },

    get brandVariants() {
        return this.variants.filter((variant) => variant.brand === this.current.brand);
    },

    get attributeKeys() {
        return Object.keys(this.current.variant);
    },

    optionsFor(key) {
        return [...new Set(this.brandVariants.map((variant) => variant.variant[key]))];
    },

    fitsCurrent(key, value) {
        return this.brandVariants.some((variant) => variant.variant[key] === value
            && this.attributeKeys.every((other) => other === key || variant.variant[other] === this.current.variant[other]));
    },

    pickBrand(brand) {
        this.goTo(this.variants.filter((variant) => variant.brand === brand));
    },

    pick(key, value) {
        this.goTo(this.brandVariants.filter((variant) => variant.variant[key] === value));
    },

    goTo(candidates) {
        const shared = (variant) => Object.keys(variant.variant).filter((key) => variant.variant[key] === this.current.variant[key]).length;
        const next = [...candidates].sort((a, b) => shared(b) - shared(a))[0];
        if (!next || next.id === this.currentId) return;
        this.currentId = next.id;
        window.history.replaceState(null, '', next.url);
        this.$nextTick(() => this.$refs.quantity?.dispatchEvent(new Event('change', { bubbles: true })));
    },

    get previewed() {
        return this.hovered ?? this.current;
    },

    get shownSwatches() {
        const query = this.colorQuery.trim().toLowerCase();
        return this.brandVariants.filter((variant) => !query || `${variant.variant.Varian} ${variant.color.code}`.toLowerCase().includes(query));
    },

    openColors() {
        this.colorsOpen = true;
        if (window.matchMedia('(pointer: fine)').matches) this.$nextTick(() => this.$refs.colorSearch?.focus());
    },

    closeColors() {
        this.colorsOpen = false;
        this.hovered = null;
        this.colorQuery = '';
    },

    chooseColor(variant) {
        this.goTo([variant]);
        this.closeColors();
        this.$refs.colorTrigger.focus();
    },

    colorLabel(variant) {
        return `${variant.variant.Varian}, kode ${variant.color.code}`;
    },

    get formattedPrice() {
        return formatRupiah(this.current.price);
    },
});
