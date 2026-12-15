import { ownerPage, serverFilters } from './shared';

export default (filters, statusOptions, totalCount) => ownerPage(serverFilters(['q', 'status', 'method', 'from', 'to', 'sort', 'dir']), {
    search: filters.q ?? '',
    status: filters.status ?? '',
    method: filters.method ?? '',
    from: filters.from ?? null,
    to: filters.to ?? null,
    sort: filters.sort ?? '',
    dir: filters.dir ?? '',

    init() {
        this.$watch('status', () => this.navigate());
        this.$watch('method', () => this.navigate());
    },

    get statusOptions() {
        return [{ value: '', label: 'Semua', count: totalCount }, ...statusOptions];
    },

    get hasFilters() {
        return this.search !== '' || this.method !== '' || this.from !== null || this.status !== '';
    },

    clearFilters() {
        window.location.href = window.location.pathname;
    },
});
