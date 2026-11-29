export default (point) => ({
    async init() {
        const { createStoreMap } = await import('../lib/pin-map');
        createStoreMap(this.$el, point);
    },
});
