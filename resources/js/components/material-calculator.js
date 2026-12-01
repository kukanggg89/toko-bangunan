import { formatDecimal, formatRupiah } from '../lib/format';

const BASES = {
    area: { label: 'Luas bidang', unit: 'm²' },
    length: { label: 'Total panjang', unit: 'm' },
    volume: { label: 'Volume', unit: 'm³' },
};
const DEFAULT_AMOUNT = '10';

const parseAmount = (value) => Number(String(value).trim().replace(',', '.'));

export default (materials, initialIndex = 0) => ({
    materials,
    materialIndex: initialIndex,
    variantIndex: 0,
    amount: DEFAULT_AMOUNT,

    get material() {
        return this.materials[this.materialIndex];
    },

    get variant() {
        return this.material.variants[this.variantIndex];
    },

    get basis() {
        return BASES[this.material.basis];
    },

    get units() {
        const amount = parseAmount(this.amount);
        if (!(amount > 0)) return 0;

        return Math.ceil((amount * (1 + this.variant.waste_percent / 100)) / this.variant.capacity);
    },

    get hasAmount() {
        return this.units > 0;
    },

    get isShort() {
        return this.units > this.variant.stock;
    },

    get title() {
        return this.variant.label ? `${this.material.name} (${this.variant.label})` : this.material.name;
    },

    get quantityText() {
        return this.hasAmount ? `${this.units} ${this.variant.unit}` : '-';
    },

    get costText() {
        return this.hasAmount ? formatRupiah(this.units * this.variant.price) : '';
    },

    get noteText() {
        const coverage = `1 ${this.variant.unit} untuk ${formatDecimal(this.variant.capacity)} ${this.basis.unit}`;
        const waste = this.variant.waste_percent > 0 ? `, cadangan ${this.variant.waste_percent}%` : '';

        return `Perkiraan. ${coverage}${waste}.`;
    },

    get stockText() {
        return this.variant.stock === 0 ? 'Stok habis.' : `Stok tersisa ${this.variant.stock} ${this.variant.unit}.`;
    },

    get productUrl() {
        return `${this.material.url}?varian=${this.variant.id}`;
    },

    selectMaterial(index) {
        this.materialIndex = Number(index);
        this.variantIndex = 0;
    },
});
