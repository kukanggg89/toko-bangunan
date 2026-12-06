import { inDateRange, matchesSearch, nowIso, ownerPage, paginated, showToast, todayKey } from './shared';

export const METHOD_LABEL = { cash: 'Tunai', transfer: 'Transfer/QRIS' };

const sumTotal = (sales) => sales.reduce((total, sale) => total + sale.total, 0);

export function storeSaleList(sales, detailBase) {
    return ownerPage(paginated('nota'), {
        sales,
        search: '',
        method: '',
        range: { from: todayKey(), to: todayKey() },
        methodLabel: (method) => METHOD_LABEL[method],

        init() {
            ['search', 'method'].forEach((key) => this.$watch(key, () => { this.page = 1; }));
        },

        setRange(range) {
            this.range = range;
            this.page = 1;
        },

        get filtered() {
            return this.sales.filter((sale) => matchesSearch(this.search, sale.number, sale.buyer_name)
                && (this.method === '' || sale.method === this.method)
                && inDateRange(sale.created_at, this.range));
        },

        get paid() {
            return this.filtered.filter((sale) => !sale.cancelled);
        },

        get totals() {
            return {
                all: sumTotal(this.paid),
                cash: sumTotal(this.paid.filter((sale) => sale.method === 'cash')),
                transfer: sumTotal(this.paid.filter((sale) => sale.method === 'transfer')),
                count: this.paid.length,
            };
        },

        get hasFilters() {
            return this.search !== '' || this.method !== '' || this.range.from !== null;
        },

        itemSummary(sale) {
            const [first, ...rest] = sale.items;
            return rest.length ? `${first.name} +${rest.length} lainnya` : first.name;
        },

        detailUrl(sale) {
            return `${detailBase}/${sale.number}`;
        },

        openRow(event, sale) {
            if (!event.target.closest('a, button')) window.location.href = this.detailUrl(sale);
        },

        clearFilters() {
            this.search = '';
            this.method = '';
            this.$dispatch('reset-filters');
        },
    });
}

export function storeSaleForm(variants, nextNumber) {
    return ownerPage({
        variants,
        nextNumber,
        query: '',
        lines: [],
        method: 'cash',
        buyerName: '',
        buyerPhone: '',
        note: '',
        saving: false,
        errors: {},
        saved: null,
        methodLabel: (method) => METHOD_LABEL[method],

        get results() {
            const term = this.query.trim().toLowerCase();
            const list = term === '' ? this.variants : this.variants.filter((variant) => variant.name.toLowerCase().includes(term));
            return list.slice(0, term === '' ? 8 : 20);
        },

        get total() {
            return this.lines.reduce((sum, line) => sum + line.price * line.quantity, 0);
        },

        get itemCount() {
            return this.lines.reduce((sum, line) => sum + line.quantity, 0);
        },

        inCart(variant) {
            return this.lines.some((line) => line.id === variant.id);
        },

        add(variant) {
            if (variant.stock === 0) return;
            const line = this.lines.find((item) => item.id === variant.id);
            if (line) {
                line.quantity = Math.min(line.quantity + 1, variant.stock);
            } else {
                this.lines.push({ id: variant.id, name: variant.name, unit: variant.unit, price: variant.price, stock: variant.stock, quantity: 1 });
            }
            delete this.errors.lines;
        },

        setQuantity(line, value) {
            const quantity = Number.parseInt(value, 10);
            line.quantity = Number.isNaN(quantity) ? 1 : Math.max(1, quantity);
        },

        remove(line) {
            this.lines = this.lines.filter((item) => item !== line);
        },

        validate() {
            const errors = {};
            if (this.lines.length === 0) errors.lines = 'Tambahkan minimal satu barang.';
            if (this.lines.some((line) => line.quantity > line.stock)) errors.stock = 'Ada barang yang jumlahnya melebihi stok.';
            if (this.buyerPhone.trim() !== '' && !/^0\d{8,13}$/.test(this.buyerPhone.replace(/[\s-]/g, ''))) errors.phone = 'Nomor HP diawali 0, 9 sampai 14 angka.';
            this.errors = errors;
            return Object.keys(errors).length === 0;
        },

        save() {
            if (this.saving || !this.validate()) return;
            this.saving = true;
            window.setTimeout(() => {
                this.saved = { number: this.nextNumber, total: this.total, method: this.method, items: this.itemCount };
                this.lines.forEach((line) => {
                    const variant = this.variants.find((item) => item.id === line.id);
                    variant.stock -= line.quantity;
                });
                this.nextNumber = this.nextNumber.replace(/\d{4}$/, (sequence) => String(Number(sequence) + 1).padStart(4, '0'));
                this.saving = false;
                this.openDialog('saved');
            }, 450);
        },

        startNew() {
            this.lines = [];
            this.buyerName = '';
            this.buyerPhone = '';
            this.note = '';
            this.method = 'cash';
            this.query = '';
            this.errors = {};
            this.closeDialog();
            this.$nextTick(() => this.$refs.search.focus());
        },
    });
}

export function storeSaleDetail(sale) {
    return ownerPage({
        sale,
        reason: '',
        error: '',
        methodLabel: (method) => METHOD_LABEL[method],

        openCancel() {
            this.reason = '';
            this.error = '';
            this.openDialog('cancel');
        },

        submitCancel() {
            if (this.reason.trim() === '') {
                this.error = 'Tulis alasannya dulu.';
                return;
            }
            this.sale.cancelled = true;
            this.sale.cancelled_at = nowIso();
            this.sale.cancel_reason = this.reason.trim();
            this.closeDialog();
            showToast('Nota dibatalkan. Stok dikembalikan.');
        },
    });
}
