import { nowIso, ownerPage, showToast, todayKey } from './shared';

const OWNER = 'Pak Hendra';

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

    get steps() {
        return ['awaiting_payment', 'awaiting_confirmation', 'processing', this.isPickup ? 'ready_for_pickup' : 'shipped', 'completed'];
    },

    get stepIndex() {
        return this.steps.indexOf(this.order.status);
    },

    get dueChip() {
        if (this.order.status === 'awaiting_payment') return `Bayar sebelum ${this.dateTime(this.order.payment_due_at)}`;
        if (this.isPickup && this.order.pickup_date) return `Ambil ${this.date(this.order.pickup_date)}`;
        if (this.order.estimated_arrival) return `Tiba ${this.date(this.order.estimated_arrival)}`;
        return null;
    },

    get hasActions() {
        return this.canCancel || ['awaiting_confirmation', 'processing', 'shipped', 'ready_for_pickup'].includes(this.order.status);
    },

    get canCancel() {
        return ['processing', 'ready_for_pickup'].includes(this.order.status);
    },

    get hint() {
        const hints = {
            awaiting_confirmation: 'Cek nominal dan rekening.',
            processing: this.isPickup ? 'Siapkan barang.' : 'Siapkan barang, lalu kirim.',
            shipped: 'Selesai setelah pembeli terima.',
            ready_for_pickup: this.isOverdue ? 'Hubungi pembeli dulu.' : 'Cocokkan nomor dan nama pengambil.',
            cancelled: this.order.cancel_reason,
        };
        return hints[this.order.status] ?? null;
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
