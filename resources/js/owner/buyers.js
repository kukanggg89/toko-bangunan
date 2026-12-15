import { ownerPage, postJson, serverFilters, showToast } from './shared';

export function buyerList(filters) {
    return ownerPage(serverFilters(['q', 'status']), {
        search: filters.q ?? '',
        status: filters.status ?? '',

        init() {
            this.$watch('status', () => this.navigate());
        },

        get hasFilters() {
            return this.search !== '' || this.status !== '';
        },

        clearFilters() {
            window.location.href = window.location.pathname;
        },
    });
}

export function buyerDetail(buyer, urls) {
    return ownerPage({
        buyer,
        deleted: false,
        password: '',
        copied: false,
        saving: false,

        openReset() {
            this.password = '';
            this.copied = false;
            this.openDialog('reset');
        },

        async submitReset() {
            if (this.saving) return;
            this.saving = true;
            const result = await postJson(urls.reset);
            this.saving = false;

            if (!result.ok) {
                showToast(result.data.message ?? 'Password gagal direset.', 'error');
                return;
            }

            this.password = result.data.password;
            showToast(result.data.message);
            this.$nextTick(() => this.$refs.resetDone?.focus());
        },

        async copyPassword() {
            await navigator.clipboard?.writeText(this.password);
            this.copied = true;
        },

        closeReset() {
            this.password = '';
            this.closeDialog();
        },

        async submitToggle() {
            if (this.saving) return;
            this.saving = true;
            const result = await postJson(urls.status, { is_active: !this.buyer.is_active }, 'PATCH');
            this.saving = false;

            if (!result.ok) {
                showToast(result.data.message ?? 'Status akun gagal diubah.', 'error');
                return;
            }

            this.buyer.is_active = result.data.is_active;
            this.closeDialog();
            showToast(result.data.message);
        },

        async submitDelete() {
            if (this.saving) return;
            this.saving = true;
            const result = await postJson(urls.destroy, {}, 'DELETE');
            this.saving = false;

            if (!result.ok) {
                showToast(result.data.message ?? 'Akun gagal dihapus.', 'error');
                return;
            }

            window.location.href = result.data.redirect;
        },
    });
}
