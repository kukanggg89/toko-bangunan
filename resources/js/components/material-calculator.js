import { formatRupiah } from '../lib/format';

export default () => ({
    activeKey: 'granit',
    area: 20,
    presets: {
        granit: { name: 'Granit Lantai Roman Abu 60 × 60 cm', unit: 'dus', price: 168000, perSqm: 1 / 1.44, slug: '/produk/granit-lantai-60x60-matte', note: '1 dus untuk 1,44 m². Sudah ditambah 10% untuk potongan.', factor: 1.1 },
        hebel: { name: 'Bata Ringan Grand Elephant 10 cm', unit: 'buah', price: 9000, perSqm: 8.33, slug: '/produk/bata-ringan-hebel-10cm', note: '8,3 buah untuk 1 m² dinding. Sudah ditambah 5% cadangan.', factor: 1.05 },
        cat: { name: 'Cat Tembok Interior Dulux Putih 5 kg', unit: 'kaleng', price: 145000, perSqm: 2 / 55, slug: '/produk/cat-tembok-interior-5kg', note: '1 kaleng untuk ±55 m² per lapis. Dihitung 2 lapis.', factor: 1.0 },
        semen: { name: 'Semen Portland Semen Gresik 50 kg', unit: 'sak', price: 65000, perSqm: 6.24 / 50, slug: '/produk/semen-portland-50kg', note: '1 sak untuk ±8 m² plester 1:4 tebal 1,5 cm.', factor: 1.0 },
    },

    get preset() {
        return this.presets[this.activeKey];
    },

    get units() {
        const area = Math.max(1, Number(this.area) || 1);
        return Math.max(1, Math.ceil(area * this.preset.perSqm * this.preset.factor));
    },

    get formattedQty() {
        return `${this.units} ${this.preset.unit}`;
    },

    get formattedCost() {
        return formatRupiah(this.units * this.preset.price);
    },
});
