import { showToast } from '../ui/toast';
import { formatRupiah } from '../lib/format';
import { lockScroll, unlockScroll } from '../lib/scroll-lock';

export { formatRupiah, showToast };

export const ORDER_STATUS = {
    awaiting_payment: { label: 'Menunggu Pembayaran', short: 'Belum Bayar', tone: 'pending' },
    awaiting_confirmation: { label: 'Menunggu Konfirmasi', short: 'Konfirmasi', tone: 'review' },
    processing: { label: 'Diproses', short: 'Diproses', tone: 'progress' },
    shipped: { label: 'Dikirim', short: 'Dikirim', tone: 'progress', icon: 'truck' },
    ready_for_pickup: { label: 'Siap Diambil', short: 'Siap Diambil', tone: 'progress', icon: 'bag' },
    completed: { label: 'Selesai', short: 'Selesai', tone: 'done' },
    cancelled: { label: 'Dibatalkan', short: 'Dibatalkan', tone: 'cancel' },
};

const dateTimeFormat = new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
const dateFormat = new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
const longDateFormat = new Intl.DateTimeFormat('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
const relativeFormat = new Intl.RelativeTimeFormat('id-ID', { numeric: 'auto' });

export const FULFILLMENT_LABEL = { delivery: 'Delivery', pickup: 'Pick Up' };

export const formatDateTime = (value) => (value ? dateTimeFormat.format(new Date(value)).replace('pukul ', '') : '');
export const formatDate = (value) => (value ? dateFormat.format(new Date(value)) : '');
export const formatLongDate = (value) => (value ? longDateFormat.format(new Date(value)) : '');

export function formatRelative(value) {
    const minutes = Math.round((new Date(value) - Date.now()) / 60000);
    if (Math.abs(minutes) < 60) return relativeFormat.format(minutes, 'minute');
    const hours = Math.round(minutes / 60);
    if (Math.abs(hours) < 24) return relativeFormat.format(hours, 'hour');
    return relativeFormat.format(Math.round(hours / 24), 'day');
}

export const toDateKey = (date) => {
    const local = new Date(date);
    return `${local.getFullYear()}-${String(local.getMonth() + 1).padStart(2, '0')}-${String(local.getDate()).padStart(2, '0')}`;
};

export const todayKey = () => toDateKey(new Date());

export const nowIso = () => new Date().toISOString();

export function inDateRange(value, range) {
    const key = toDateKey(value);
    return (!range.from || key >= range.from) && (!range.to || key <= range.to);
}

export function matchesSearch(search, ...fields) {
    const term = search.trim().toLowerCase();
    return term === '' || fields.some((field) => String(field ?? '').toLowerCase().includes(term));
}

const dialogState = {
    dialog: null,
    dialogTrigger: null,

    openDialog(name) {
        this.dialogTrigger = document.activeElement;
        this.dialog = name;
        lockScroll();
    },

    closeDialog() {
        if (this.dialog === null) return;
        this.dialog = null;
        unlockScroll();
        this.dialogTrigger?.focus?.();
    },
};

export const helpers = {
    rupiah: formatRupiah,
    dateTime: formatDateTime,
    date: formatDate,
    longDate: formatLongDate,
    relative: formatRelative,
    statusLabel: (status) => ORDER_STATUS[status]?.label ?? status,
    statusShort: (status) => ORDER_STATUS[status]?.short ?? status,
    statusTone: (status) => ORDER_STATUS[status]?.tone ?? 'idle',
    statusIcon: (status) => ORDER_STATUS[status]?.icon,
    fulfillmentLabel: (method) => FULFILLMENT_LABEL[method] ?? method,
};

export function paginated(noun, perPage = 15) {
    return {
        page: 1,

        get totalPages() {
            return Math.max(1, Math.ceil(this.filtered.length / perPage));
        },

        get paged() {
            return this.filtered.slice((this.page - 1) * perPage, this.page * perPage);
        },

        pageNoun: noun,

        get pageRange() {
            return `${(this.page - 1) * perPage + 1}-${Math.min(this.page * perPage, this.filtered.length)} dari ${this.filtered.length}`;
        },

        get pageItems() {
            const near = [...new Set([1, this.page - 1, this.page, this.page + 1, this.totalPages])]
                .filter((page) => page >= 1 && page <= this.totalPages)
                .sort((a, b) => a - b);
            return near.flatMap((page, index) => (index > 0 && page - near[index - 1] > 1 ? [`gap-${page}`, page] : [page]));
        },

        goTo(page) {
            this.page = Math.min(Math.max(1, page), this.totalPages);
            this.$refs.list?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        },
    };
}

export function sortable(key = 'created_at') {
    return {
        sortKey: key,
        sortDir: 'desc',

        sortList(list) {
            const direction = this.sortDir === 'asc' ? 1 : -1;
            return [...list].sort((a, b) => (a[this.sortKey] > b[this.sortKey] ? 1 : -1) * direction);
        },

        sortBy(next) {
            this.sortDir = this.sortKey === next && this.sortDir === 'desc' ? 'asc' : 'desc';
            this.sortKey = next;
            this.page = 1;
        },

        ariaSort(next) {
            if (this.sortKey !== next) return 'none';
            return this.sortDir === 'asc' ? 'ascending' : 'descending';
        },
    };
}

export function ownerPage(...parts) {
    return Object.defineProperties({}, Object.assign(
        {},
        Object.getOwnPropertyDescriptors(dialogState),
        Object.getOwnPropertyDescriptors(helpers),
        ...parts.map((part) => Object.getOwnPropertyDescriptors(part)),
    ));
}
