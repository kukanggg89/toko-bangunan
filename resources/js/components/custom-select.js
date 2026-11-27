export default (initialValue = '', initialLabel = 'Pilih opsi', autoSubmit = false) => ({
    open: false,
    value: String(initialValue ?? ''),
    label: initialLabel,

    init() {
        this.$refs.native?.addEventListener('sync-custom', () => this.syncFromNative());
    },

    syncFromNative() {
        const native = this.$refs.native;
        if (!native) return;
        this.value = native.value;
        const opt = Array.from(native.options).find((o) => o.value === this.value);
        this.label = opt ? opt.textContent.trim() : initialLabel;
    },

    choose(val, lbl) {
        this.value = String(val);
        this.label = lbl;
        this.open = false;
        const native = this.$refs.native;
        if (!native) return;
        native.value = this.value;
        native.dispatchEvent(new Event('change', { bubbles: true }));
        if (autoSubmit && native.form) {
            native.form.submit();
        }
    },
});
