export default (initial = null) => ({
    openIndex: initial,

    toggle(index) {
        this.openIndex = this.openIndex === index ? null : index;
    },

    isOpen(index) {
        return this.openIndex === index;
    },
});
