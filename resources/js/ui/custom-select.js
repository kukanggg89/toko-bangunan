export default (initialValue = '', initialLabel = 'Pilih opsi', autoSubmit = false) => ({
    open: false,
    value: String(initialValue ?? ''),
    label: initialLabel,

    choose(value, label) {
        this.value = String(value);
        this.label = label;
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
