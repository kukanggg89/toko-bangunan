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

function appendFormValue(form, key, value) {
    if (value === null || value === undefined) return;
    if (value instanceof File) {
        form.append(key, value);
        return;
    }
    if (Array.isArray(value)) {
        value.forEach((item, index) => appendFormValue(form, `${key}[${index}]`, item));
        return;
    }
    if (typeof value === 'object') {
        Object.entries(value).forEach(([name, item]) => appendFormValue(form, `${key}[${name}]`, item));
        return;
    }
    form.append(key, typeof value === 'boolean' ? (value ? '1' : '0') : String(value));
}

export async function postJson(url, data = {}, method = 'POST') {
    const form = data instanceof FormData ? data : new FormData();
    if (!(data instanceof FormData)) {
        Object.entries(data).forEach(([key, value]) => appendFormValue(form, key, value));
    }
    if (method !== 'POST') form.append('_method', method);

    let response;
    try {
        response = await fetch(url, {
            method: 'POST',
            body: form,
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });
    } catch {
        return { ok: false, status: 0, data: { message: 'Koneksi bermasalah. Coba lagi.' } };
    }

    const payload = await response.json().catch(() => ({}));
    if (response.status === 419) payload.message = 'Sesi berakhir. Muat ulang halaman.';
    if (response.status === 429) payload.message = 'Terlalu banyak permintaan. Tunggu sebentar lalu coba lagi.';

    return { ok: response.ok, status: response.status, data: payload };
}

export function firstErrors(payload) {
    const errors = {};
    Object.entries(payload?.errors ?? {}).forEach(([key, messages]) => {
        errors[key] = Array.isArray(messages) ? messages[0] : messages;
    });
    return errors;
}

export function serverFilters(keys) {
    return {
        navigate(extra = {}) {
            const params = new URLSearchParams();
            keys.forEach((key) => {
                const value = key === 'q' ? this.search : this[key];
                if (value !== '' && value !== null && value !== undefined && value !== false) params.set(key, value);
            });
            Object.entries(extra).forEach(([key, value]) => {
                if (value === null || value === '') params.delete(key);
                else params.set(key, value);
            });
            const query = params.toString();
            window.location.href = window.location.pathname + (query ? `?${query}` : '');
        },

        setRange(range) {
            this.from = range.from;
            this.to = range.to;
            this.navigate();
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
