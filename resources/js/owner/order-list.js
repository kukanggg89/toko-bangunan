import { inDateRange, matchesSearch, ORDER_STATUS, ownerPage, paginated, sortable, todayKey } from './shared';

export default (orders, detailBase) => ownerPage(paginated('pesanan'), sortable(), {
    orders,
    detailBase,
    status: '',
    search: '',
    method: '',
    range: { from: null, to: null },

    init() {
        const status = new URLSearchParams(window.location.search).get('status');
        if (status && ORDER_STATUS[status]) this.status = status;
        this.$watch('status', () => this.resetPaging());
        this.$watch('search', () => this.resetPaging());
        this.$watch('method', () => this.resetPaging());
    },

    resetPaging() {
        this.page = 1;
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

    get statusOptions() {
        const counts = this.base.reduce((total, order) => ({ ...total, [order.status]: (total[order.status] ?? 0) + 1 }), {});
        return [
            { value: '', label: 'Semua', count: this.base.length },
            ...Object.entries(ORDER_STATUS).map(([value, status]) => ({ value, label: status.short, count: counts[value] ?? 0 })),
        ];
    },

    get filtered() {
        return this.sortList(this.status === '' ? this.base : this.base.filter((order) => order.status === this.status));
    },

    get hasFilters() {
        return this.search !== '' || this.method !== '' || this.range.from !== null || this.status !== '';
    },

    detailUrl(order) {
        return `${this.detailBase}/${order.number}`;
    },

    openRow(event, order) {
        if (!event.target.closest('a')) window.location.href = this.detailUrl(order);
    },

    isOverdue(order) {
        return order.status === 'ready_for_pickup' && order.pickup_date < todayKey();
    },

    clearFilters() {
        this.search = '';
        this.method = '';
        this.status = '';
        this.$dispatch('reset-filters');
    },
});
