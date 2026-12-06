import { showToast } from '../features/toast';
import { formatRupiah } from '../lib/format';
import { lockScroll, unlockScroll } from '../lib/scroll-lock';

export { formatRupiah, showToast };

export const ORDER_STATUS = {
    awaiting_payment: { label: 'Menunggu Pembayaran', short: 'Menunggu Bayar', tone: 'bg-accent-soft text-accent-hover' },
    awaiting_confirmation: { label: 'Menunggu Konfirmasi', short: 'Konfirmasi', tone: 'bg-warning-soft text-warning' },
    processing: { label: 'Diproses', short: 'Diproses', tone: 'bg-info-soft text-info' },
    shipped: { label: 'Dikirim', short: 'Dikirim', tone: 'bg-info-soft text-info' },
    ready_for_pickup: { label: 'Siap Diambil', short: 'Siap Diambil', tone: 'bg-info-soft text-info' },
    completed: { label: 'Selesai', short: 'Selesai', tone: 'bg-success-soft text-success' },
    cancelled: { label: 'Dibatalkan', short: 'Dibatalkan', tone: 'bg-surface text-ink-muted' },
};

export const BADGE_BASE = 'inline-flex w-fit items-center rounded-full px-2.5 py-0.5 text-xs font-medium whitespace-nowrap';

const dateTimeFormat = new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
const dateFormat = new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
const longDateFormat = new Intl.DateTimeFormat('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
const relativeFormat = new Intl.RelativeTimeFormat('id-ID', { numeric: 'auto' });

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

export function downloadCsv(filename, rows) {
    const escape = (value) => `"${String(value ?? '').replaceAll('"', '""')}"`;
    const csv = rows.map((row) => row.map(escape).join(',')).join('\n');
    const link = document.createElement('a');
    link.href = URL.createObjectURL(new Blob([`﻿${csv}`], { type: 'text/csv;charset=utf-8' }));
    link.download = filename;
    link.click();
    URL.revokeObjectURL(link.href);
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
    statusBadge: (status) => `${BADGE_BASE} ${ORDER_STATUS[status]?.tone ?? ''}`,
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

        get pageSummary() {
            if (this.filtered.length === 0) return `0 ${noun}`;
            return `${(this.page - 1) * perPage + 1}-${Math.min(this.page * perPage, this.filtered.length)} dari ${this.filtered.length}`;
        },

        goTo(page) {
            this.page = Math.min(Math.max(1, page), this.totalPages);
            this.$refs.list?.scrollIntoView({ behavior: 'smooth', block: 'start' });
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
