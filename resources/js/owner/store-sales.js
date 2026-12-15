import { firstErrors, ownerPage, postJson, serverFilters, showToast, todayKey } from './shared';

export const METHOD_LABEL = { cash: 'Tunai', transfer: 'Transfer/QRIS' };

export function storeSaleList(filters, totals) {
    return ownerPage(serverFilters(['q', 'method', 'from', 'to', 'all', 'sort', 'dir']), {
        totals,
        search: filters.q ?? '',
        method: filters.method ?? '',
        from: filters.from ?? null,
        to: filters.to ?? null,
        all: filters.all ? '1' : '',
        sort: filters.sort ?? '',
        dir: filters.dir ?? '',
        methodLabel: (method) => METHOD_LABEL[method],

        init() {
            this.$watch('method', () => this.navigate());
        },

        setRange(range) {
            this.from = range.from;
            this.to = range.to;
            this.all = range.from === null ? '1' : '';
            this.navigate();
        },

        get hasFilters() {
            return this.search !== '' || this.method !== '' || this.from !== todayKey() || this.to !== todayKey();
        },

        clearFilters() {
            window.location.href = `${window.location.pathname}?all=1`;
        },
    });
}

export function storeSaleForm(variants, nextNumber, storeUrl) {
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

        async save() {
            if (this.saving || !this.validate()) return;
            this.saving = true;
            const result = await postJson(storeUrl, {
                items: this.lines.map((line) => ({ variant_id: line.id, quantity: line.quantity })),
                payment_method: this.method,
                customer_name: this.buyerName.trim(),
                customer_phone: this.buyerPhone.trim(),
                note: this.note.trim(),
            });
            this.saving = false;

            if (!result.ok) {
                const errors = firstErrors(result.data);
                if (errors.customer_phone) errors.phone = errors.customer_phone;
                if (errors.items) errors.lines = errors.items;
                this.errors = errors;
                if (Object.keys(errors).length === 0) showToast(result.data.message ?? 'Nota gagal disimpan.', 'error');
                return;
            }

            this.saved = result.data.saved;
            this.lines.forEach((line) => {
                const variant = this.variants.find((item) => item.id === line.id);
                if (variant) variant.stock = Math.max(0, variant.stock - line.quantity);
            });
            this.nextNumber = result.data.saved.next_number;
            this.openDialog('saved');
        },

        startNew() {
            this.lines = [];
            this.buyerName = '';
            this.buyerPhone = '';
            this.note = '';
            this.method = 'cash';
            this.query = '';
            this.errors = {};
            this.saved = null;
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
            document.getElementById('cancel-sale-form')?.requestSubmit();
        },
    });
}
