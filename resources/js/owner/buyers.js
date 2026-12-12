import { matchesSearch, ownerPage, paginated, showToast } from './shared';

const PASSWORD_CHARS = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789';

function temporaryPassword(length = 10) {
    const values = crypto.getRandomValues(new Uint32Array(length));
    return Array.from(values, (value) => PASSWORD_CHARS[value % PASSWORD_CHARS.length]).join('');
}

export function buyerList(buyers, detailBase) {
    return ownerPage(paginated('pembeli'), {
        buyers,
        search: '',
        status: '',

        init() {
            ['search', 'status'].forEach((key) => this.$watch(key, () => { this.page = 1; }));
        },

        get filtered() {
            return this.buyers.filter((buyer) => matchesSearch(this.search, buyer.name, buyer.email, buyer.phone)
                && (this.status === '' || buyer.is_active === (this.status === 'active')));
        },

        get hasFilters() {
            return this.search !== '' || this.status !== '';
        },

        detailUrl: (buyer) => `${detailBase}/${buyer.id}`,

        openRow(event, buyer) {
            if (!event.target.closest('a')) window.location.href = this.detailUrl(buyer);
        },

        clearFilters() {
            this.search = '';
            this.status = '';
        },
    });
}

export function buyerDetail(buyer) {
    return ownerPage({
        buyer,
        deleted: false,
        password: '',
        copied: false,

        openReset() {
            this.password = '';
            this.copied = false;
            this.openDialog('reset');
        },

        submitReset() {
            this.password = temporaryPassword();
            this.$nextTick(() => this.$refs.resetDone.focus());
        },

        async copyPassword() {
            await navigator.clipboard?.writeText(this.password);
            this.copied = true;
        },

        closeReset() {
            this.password = '';
            this.closeDialog();
        },

        submitToggle() {
            this.buyer.is_active = !this.buyer.is_active;
            this.closeDialog();
            showToast(this.buyer.is_active ? 'Akun diaktifkan lagi.' : 'Akun dinonaktifkan. Sesi pembeli diakhiri.');
        },

        submitDelete() {
            this.deleted = true;
            this.buyer.is_active = false;
            this.closeDialog();
            showToast('Akun dihapus. Riwayat pesanan tetap tersimpan.');
        },
    });
}
