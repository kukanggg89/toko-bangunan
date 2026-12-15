import { firstErrors, ownerPage, postJson, serverFilters, showToast } from './shared';

const isWholeNumber = (value, min = 0) => /^\d+$/.test(String(value).trim()) && Number(value) >= min;

export default (filters, products, movements, pickerVariants, urls) => ownerPage(serverFilters(['q', 'filter']), {
    products,
    variants: products.flatMap((product) => product.variants),
    chooser: null,
    variantSearch: '',
    movements,
    pickerVariants,
    search: filters.q ?? '',
    filter: filters.filter ?? '',
    target: null,
    picker: '',
    quantity: '',
    note: '',
    counted: '',
    reason: '',
    errors: {},
    saving: false,

    init() {
        const params = new URLSearchParams(window.location.search);
        if (params.has('masuk')) {
            params.delete('masuk');
            const query = params.toString();
            window.history.replaceState(null, '', window.location.pathname + (query ? `?${query}` : ''));
            this.$nextTick(() => this.openIncoming(null));
        }
        this.$watch('filter', () => this.navigate());
    },

    isLow: (variant) => variant.stock <= variant.min_stock,

    get hasFilters() {
        return this.search !== '' || this.filter !== '';
    },

    get pickerResults() {
        const term = this.picker.trim().toLowerCase();
        return this.pickerVariants
            .filter((variant) => term === '' || variant.name.toLowerCase().includes(term) || variant.category.toLowerCase().includes(term))
            .slice(0, 6);
    },

    get history() {
        return this.target ? (this.movements[this.target.id] ?? []) : [];
    },

    get difference() {
        return isWholeNumber(this.counted) && this.target ? Number(this.counted) - this.target.stock : 0;
    },

    signed: (quantity) => (quantity > 0 ? `+${quantity}` : `${quantity}`),

    findVariant(id) {
        return this.variants.find((variant) => variant.id === id)
            ?? this.pickerVariants.find((variant) => variant.id === id)
            ?? null;
    },

    stockText(id) {
        const variant = this.findVariant(id);
        return `${variant.stock} ${variant.unit}`;
    },

    stockTag(id) {
        const variant = this.findVariant(id);
        if (variant.stock <= 0) return { label: 'Habis', tone: 'cancel', icon: null };
        if (variant.stock <= variant.min_stock) return { label: 'Menipis', tone: 'pending', icon: 'alert' };
        return { label: 'Aman', tone: 'done', icon: null };
    },

    act(productId, action) {
        const variants = this.productVariants(productId);
        if (variants.length === 1) {
            this.runAction(action, variants[0]);
            return;
        }
        this.chooser = { productId, action };
        this.variantSearch = '';
        this.openDialog('variants');
    },

    runAction(action, variant) {
        if (action === 'incoming') this.openIncoming(variant);
        else if (action === 'correction') this.openCorrection(variant);
        else this.openHistory(variant);
    },

    choose(variant) {
        this.runAction(this.chooser.action, variant);
    },

    get chooserProduct() {
        return this.chooser ? this.products.find((product) => product.id === this.chooser.productId) : null;
    },

    get chooserVariants() {
        if (!this.chooser) return [];
        const term = this.variantSearch.trim().toLowerCase();
        return this.productVariants(this.chooser.productId)
            .filter((variant) => term === '' || variant.label.toLowerCase().includes(term));
    },

    productVariants(productId) {
        const ids = this.products.find((product) => product.id === productId).variants.map((variant) => variant.id);
        return this.variants.filter((variant) => ids.includes(variant.id));
    },

    groupTag(productId) {
        const variants = this.productVariants(productId);
        if (variants.length === 1) return this.stockTag(variants[0].id);
        const out = variants.filter((variant) => variant.stock <= 0).length;
        const low = variants.filter((variant) => variant.stock > 0 && variant.stock <= variant.min_stock).length;
        if (out > 0) return { label: `${out} habis`, tone: 'cancel', icon: null };
        if (low > 0) return { label: `${low} menipis`, tone: 'pending', icon: 'alert' };
        return { label: 'Aman', tone: 'done', icon: null };
    },

    groupStock(productId) {
        const variants = this.productVariants(productId);
        const units = new Set(variants.map((variant) => variant.unit));
        const total = variants.reduce((sum, variant) => sum + variant.stock, 0);
        return units.size === 1 ? `${total} ${variants[0].unit}` : '';
    },

    openHistory(variant) {
        this.target = variant;
        if (this.dialog) this.switchDialog('history');
        else this.openDialog('history');
    },

    switchDialog(name) {
        const trigger = this.dialogTrigger;
        this.dialog = name;
        this.dialogTrigger = trigger;
    },

    resetForm() {
        this.picker = '';
        this.quantity = '';
        this.note = '';
        this.counted = '';
        this.reason = '';
        this.errors = {};
    },

    openIncoming(variant) {
        this.target = variant;
        this.resetForm();
        if (this.dialog) this.switchDialog('incoming');
        else this.openDialog('incoming');
    },

    openCorrection(variant) {
        this.target = variant;
        this.resetForm();
        this.counted = String(variant.stock);
        if (this.dialog) this.switchDialog('correction');
        else this.openDialog('correction');
    },

    pick(variant) {
        this.target = variant;
        delete this.errors.target;
        this.$nextTick(() => document.getElementById('incoming-quantity')?.focus());
    },

    record(result) {
        const variant = this.findVariant(result.variant_id);
        if (variant) variant.stock = result.stock;
        const pickerVariant = this.pickerVariants.find((item) => item.id === result.variant_id);
        if (pickerVariant) pickerVariant.stock = result.stock;
        if (this.target?.id === result.variant_id) this.target.stock = result.stock;
        this.movements[result.variant_id] = [result.movement, ...(this.movements[result.variant_id] ?? [])].slice(0, 12);
    },

    async submitIncoming() {
        if (this.saving) return;
        const errors = {};
        if (!this.target) errors.target = 'Pilih barangnya dulu.';
        if (!isWholeNumber(this.quantity, 1)) errors.quantity = 'Isi jumlah 1 atau lebih.';
        this.errors = errors;
        if (Object.keys(errors).length) return;

        this.saving = true;
        const result = await postJson(urls.in, {
            variant_id: this.target.id,
            quantity: Number(this.quantity),
            note: this.note.trim(),
        });
        this.saving = false;

        if (!result.ok) {
            const serverErrors = firstErrors(result.data);
            this.errors = {
                target: serverErrors.variant_id,
                quantity: serverErrors.quantity,
            };
            if (!serverErrors.variant_id && !serverErrors.quantity) showToast(result.data.message ?? 'Stok gagal ditambah.', 'error');
            return;
        }

        this.record(result.data);
        showToast(result.data.message);
        this.closeDialog();
    },

    async submitCorrection() {
        if (this.saving) return;
        const errors = {};
        if (!isWholeNumber(this.counted)) errors.counted = 'Isi jumlah hasil hitung, 0 atau lebih.';
        else if (this.difference === 0) errors.counted = 'Jumlahnya sama dengan stok sekarang.';
        if (this.reason.trim() === '') errors.reason = 'Tulis alasan koreksinya.';
        this.errors = errors;
        if (Object.keys(errors).length) return;

        this.saving = true;
        const result = await postJson(urls.adjust, {
            variant_id: this.target.id,
            counted_quantity: Number(this.counted),
            reason: this.reason.trim(),
        });
        this.saving = false;

        if (!result.ok) {
            const serverErrors = firstErrors(result.data);
            this.errors = {
                counted: serverErrors.counted_quantity,
                reason: serverErrors.reason,
            };
            if (!serverErrors.counted_quantity && !serverErrors.reason) showToast(result.data.message ?? 'Stok gagal dikoreksi.', 'error');
            return;
        }

        this.record(result.data);
        showToast(result.data.message);
        this.closeDialog();
    },

    clearFilters() {
        window.location.href = window.location.pathname;
    },
});
