import { formatRupiah } from '../lib/format';

export default (variants, currentId) => ({
    variants,
    currentId,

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

    get formattedPrice() {
        return formatRupiah(this.current.price);
    },
});
