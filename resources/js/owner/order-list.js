import { downloadCsv, formatDateTime, inDateRange, matchesSearch, nowIso, ORDER_STATUS, ownerPage, paginated, showToast, todayKey } from './shared';

const OWNER = 'Pak Hendra';

export default (orders, detailBase) => ownerPage(paginated('pesanan'), {
    orders,
    detailBase,
    tab: 'all',
    search: '',
    method: '',
    range: { from: null, to: null },
    sortKey: 'created_at',
    sortDir: 'desc',
    selected: [],

    init() {
        const status = new URLSearchParams(window.location.search).get('status');
        if (status && ORDER_STATUS[status]) this.tab = status;
        this.$watch('tab', () => this.resetPaging());
        this.$watch('search', () => this.resetPaging());
        this.$watch('method', () => this.resetPaging());
    },

    resetPaging() {
        this.page = 1;
        this.selected = [];
    },

    setRange(range) {
        this.range = range;
        this.resetPaging();
    },

    get base() {
        return this.orders.filter((order) => matchesSearch(this.search, order.number, order.buyer, order.recipient_name)
            && (this.method === '' || order.fulfillment === this.method)
            && inDateRange(order.created_at, this.range));
    },

    get tabs() {
        const counts = this.base.reduce((total, order) => ({ ...total, [order.status]: (total[order.status] ?? 0) + 1 }), {});
        return [
            { key: 'all', label: 'Semua', count: this.base.length },
            ...Object.entries(ORDER_STATUS).map(([key, status]) => ({ key, label: status.short, count: counts[key] ?? 0 })),
        ];
    },

    get filtered() {
        const list = this.tab === 'all' ? this.base : this.base.filter((order) => order.status === this.tab);
        const direction = this.sortDir === 'asc' ? 1 : -1;
        return [...list].sort((a, b) => (a[this.sortKey] > b[this.sortKey] ? 1 : -1) * direction);
    },

    get hasFilters() {
        return this.search !== '' || this.method !== '' || this.range.from !== null || this.tab !== 'all';
    },

    get allPageSelected() {
        return this.paged.length > 0 && this.paged.every((order) => this.selected.includes(order.number));
    },

    get somePageSelected() {
        return !this.allPageSelected && this.paged.some((order) => this.selected.includes(order.number));
    },

    get selectedOrders() {
        return this.orders.filter((order) => this.selected.includes(order.number));
    },

    get completableCount() {
        return this.selectedOrders.filter((order) => ['shipped', 'ready_for_pickup'].includes(order.status)).length;
    },

    get readyableCount() {
        return this.selectedOrders.filter((order) => order.status === 'processing' && order.fulfillment === 'pickup').length;
    },

    sortBy(key) {
        this.sortDir = this.sortKey === key && this.sortDir === 'desc' ? 'asc' : 'desc';
        this.sortKey = key;
        this.page = 1;
    },

    ariaSort(key) {
        if (this.sortKey !== key) return 'none';
        return this.sortDir === 'asc' ? 'ascending' : 'descending';
    },

    toggleAll() {
        const numbers = this.paged.map((order) => order.number);
        this.selected = this.allPageSelected
            ? this.selected.filter((number) => !numbers.includes(number))
            : [...new Set([...this.selected, ...numbers])];
    },

    toggle(number) {
        this.selected = this.selected.includes(number)
            ? this.selected.filter((item) => item !== number)
            : [...this.selected, number];
    },

    detailUrl(order) {
        return `${this.detailBase}/${order.number}`;
    },

    openRow(event, order) {
        if (!event.target.closest('a, label, button, input')) window.location.href = this.detailUrl(order);
    },

    isOverdue(order) {
        return order.status === 'ready_for_pickup' && order.pickup_date < todayKey();
    },

    clearFilters() {
        this.search = '';
        this.method = '';
        this.tab = 'all';
        this.$dispatch('reset-filters');
    },

    transition(eligible, status, message) {
        const targets = this.selectedOrders.filter(eligible);
        const skipped = this.selected.length - targets.length;
        targets.forEach((order) => {
            order.status = status;
            order.logs.push({ status, at: nowIso(), actor: OWNER, note: null });
        });
        this.selected = [];
        showToast(skipped > 0 ? `${targets.length} ${message}, ${skipped} dilewati karena statusnya belum sesuai.` : `${targets.length} ${message}.`);
    },

    completeSelected() {
        this.transition((order) => ['shipped', 'ready_for_pickup'].includes(order.status), 'completed', 'pesanan ditandai selesai');
    },

    markSelectedReady() {
        this.transition((order) => order.status === 'processing' && order.fulfillment === 'pickup', 'ready_for_pickup', 'pesanan ditandai siap diambil');
    },

    exportSelected() {
        const rows = [['Nomor', 'Tanggal', 'Pembeli', 'Telepon', 'Cara ambil', 'Status', 'Subtotal', 'Ongkir', 'Total']];
        this.selectedOrders.forEach((order) => rows.push([
            order.number,
            formatDateTime(order.created_at),
            order.buyer,
            order.buyer_phone,
            order.fulfillment === 'pickup' ? 'Ambil di toko' : 'Kirim',
            ORDER_STATUS[order.status].label,
            order.subtotal,
            order.shipping_fee,
            order.total,
        ]));
        downloadCsv(`pesanan-${todayKey()}.csv`, rows);
        showToast(`${this.selected.length} pesanan diekspor ke CSV.`);
    },
});
