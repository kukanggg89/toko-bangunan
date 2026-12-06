import { matchesSearch, nowIso, ownerPage, paginated, showToast } from './shared';

const isWholeNumber = (value, min = 0) => /^\d+$/.test(String(value).trim()) && Number(value) >= min;

export default (variants, movements) => ownerPage(paginated('varian', 20), {
    variants,
    movements,
    search: '',
    filter: '',
    target: null,
    picker: '',
    quantity: '',
    note: '',
    counted: '',
    reason: '',
    errors: {},

    init() {
        const params = new URLSearchParams(window.location.search);
        if (['low', 'out'].includes(params.get('filter'))) this.filter = params.get('filter');
        if (params.has('masuk')) {
            window.history.replaceState(null, '', window.location.pathname);
            this.$nextTick(() => this.openIncoming(null));
        }
        ['search', 'filter'].forEach((key) => this.$watch(key, () => { this.page = 1; }));
    },

    isLow: (variant) => variant.stock <= variant.min_stock,

    get filtered() {
        return this.variants.filter((variant) => matchesSearch(this.search, variant.name, variant.category)
            && (this.filter === '' || (this.filter === 'out' ? variant.stock === 0 : this.isLow(variant))));
    },

    get hasFilters() {
        return this.search !== '' || this.filter !== '';
    },

    get pickerResults() {
        return this.variants.filter((variant) => matchesSearch(this.picker, variant.name, variant.category)).slice(0, 6);
    },

    get history() {
        return this.target ? (this.movements[this.target.id] ?? []) : [];
    },

    get difference() {
        return isWholeNumber(this.counted) && this.target ? Number(this.counted) - this.target.stock : 0;
    },

    daysLeft(variant) {
        if (!(variant.sold_per_day > 0)) return 'Belum ada penjualan';
        return `± ${Math.floor(variant.stock / variant.sold_per_day)} hari`;
    },

    stockTag(variant) {
        if (variant.stock === 0) return { label: 'Habis', tone: 'bg-danger-soft text-danger' };
        if (this.isLow(variant)) return { label: 'Menipis', tone: 'bg-warning-soft text-warning' };
        return null;
    },

    signed: (quantity) => (quantity > 0 ? `+${quantity}` : `${quantity}`),

    openRow(event, variant) {
        if (!event.target.closest('button')) this.openHistory(variant);
    },

    openHistory(variant) {
        this.target = variant;
        this.openDialog('history');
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

    record(variant, type, quantity, note) {
        variant.stock += quantity;
        this.movements[variant.id] = [{ type, quantity, at: nowIso(), note }, ...(this.movements[variant.id] ?? [])];
    },

    submitIncoming() {
        const errors = {};
        if (!this.target) errors.target = 'Pilih barangnya dulu.';
        if (!isWholeNumber(this.quantity, 1)) errors.quantity = 'Isi jumlah 1 atau lebih.';
        this.errors = errors;
        if (Object.keys(errors).length) return;

        this.record(this.target, 'Barang masuk', Number(this.quantity), this.note.trim() || 'Barang masuk');
        showToast(`Stok ${this.target.name} bertambah ${this.quantity} ${this.target.unit}.`);
        this.closeDialog();
    },

    submitCorrection() {
        const errors = {};
        if (!isWholeNumber(this.counted)) errors.counted = 'Isi jumlah hasil hitung, 0 atau lebih.';
        else if (this.difference === 0) errors.counted = 'Jumlahnya sama dengan stok sekarang.';
        if (this.reason.trim() === '') errors.reason = 'Tulis alasan koreksinya.';
        this.errors = errors;
        if (Object.keys(errors).length) return;

        this.record(this.target, 'Koreksi', this.difference, this.reason.trim());
        showToast(`Stok ${this.target.name} dikoreksi jadi ${this.target.stock} ${this.target.unit}.`);
        this.closeDialog();
    },

    clearFilters() {
        this.search = '';
        this.filter = '';
    },
});
