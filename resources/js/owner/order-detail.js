import { nowIso, ownerPage, showToast, todayKey } from './shared';

const OWNER = 'Pak Hendra';

const LOG_TEXT = {
    awaiting_confirmation: 'Pembeli mengunggah bukti transfer.',
    processing: 'Pembayaran dikonfirmasi.',
    shipped: 'Pesanan dikirim dengan armada toko.',
    ready_for_pickup: 'Barang siap diambil di toko.',
    completed: 'Pesanan selesai.',
};

export default (order, context) => ownerPage({
    order,
    dateOptions: context.dateOptions,
    rejectReasons: ['Nominal tidak sesuai total.', 'Bukti transfer tidak terbaca.', 'Rekening tujuan salah.'],
    cancelReasons: ['Pembeli minta batal.', 'Stok di gudang kurang.', 'Barang tidak diambil.'],
    reason: '',
    chosenDate: null,
    error: '',

    get logs() {
        return [...this.order.logs].reverse();
    },

    get isPickup() {
        return this.order.fulfillment === 'pickup';
    },

    get isOverdue() {
        return this.order.status === 'ready_for_pickup' && this.order.pickup_date < todayKey();
    },

    get canCancel() {
        return ['processing', 'ready_for_pickup'].includes(this.order.status);
    },

    get hint() {
        const hints = {
            awaiting_payment: 'Menunggu pembeli membayar dan mengunggah bukti transfer.',
            awaiting_confirmation: 'Cocokkan nominal dan rekening di bukti transfer, lalu konfirmasi.',
            processing: this.isPickup ? 'Siapkan barang, lalu tandai siap diambil.' : 'Siapkan barang, lalu kirim dengan armada toko.',
            shipped: 'Barang dalam pengiriman. Pembeli menandai selesai setelah barang tiba.',
            ready_for_pickup: this.isOverdue ? 'Tanggal ambil sudah lewat. Hubungi pembeli sebelum membatalkan.' : 'Cocokkan nomor pesanan dan nama pengambil saat barang diserahkan.',
            completed: 'Pesanan sudah selesai.',
            cancelled: this.order.cancel_reason ?? 'Pesanan dibatalkan.',
        };
        return hints[this.order.status];
    },

    logText(log, index) {
        if (log.note) return log.note;
        if (log.status === 'awaiting_payment') return index === this.logs.length - 1 ? 'Pesanan dibuat.' : 'Bukti transfer ditolak.';
        return LOG_TEXT[log.status] ?? '';
    },

    dateLabel(key) {
        return this.dateOptions.find((option) => option.key === key)?.label ?? key;
    },

    change(status, note, message) {
        this.order.status = status;
        this.order.logs.push({ status, at: nowIso(), actor: OWNER, note });
        this.closeDialog();
        showToast(message);
    },

    confirmPayment() {
        this.change('processing', null, 'Pembayaran dikonfirmasi.');
    },

    openWithReason(name) {
        this.reason = '';
        this.error = '';
        this.openDialog(name);
    },

    requireReason() {
        if (this.reason.trim() !== '') return true;
        this.error = 'Tulis alasannya dulu.';
        return false;
    },

    submitReject() {
        if (!this.requireReason()) return;
        this.order.proof = null;
        this.change('awaiting_payment', `Bukti transfer ditolak: ${this.reason.trim()}`, 'Bukti transfer ditolak. Pembeli bisa mengunggah ulang.');
    },

    submitCancel() {
        if (!this.requireReason()) return;
        this.order.cancel_reason = this.reason.trim();
        this.change('cancelled', this.reason.trim(), 'Pesanan dibatalkan. Stok dikembalikan.');
    },

    openShip() {
        this.chosenDate = context.defaultArrival;
        this.openDialog('ship');
    },

    submitShip() {
        this.order.estimated_arrival = this.chosenDate;
        this.change('shipped', `Estimasi tiba ${this.dateLabel(this.chosenDate)}.`, 'Pesanan ditandai dikirim.');
    },

    markReady() {
        this.change('ready_for_pickup', null, 'Pesanan ditandai siap diambil.');
    },

    submitComplete() {
        this.change('completed', null, 'Pesanan ditandai selesai.');
    },

    openPickupDate() {
        this.chosenDate = this.order.pickup_date;
        this.openDialog('pickup-date');
    },

    submitPickupDate() {
        this.order.pickup_date = this.chosenDate;
        this.closeDialog();
        showToast(`Tanggal ambil diubah ke ${this.dateLabel(this.chosenDate)}.`);
    },
});
