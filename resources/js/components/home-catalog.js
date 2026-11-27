export default (maxItems = 8) => ({
    activeCategory: 'all',
    visibleCount: maxItems,

    selectCategory(slug) {
        this.activeCategory = slug;
        const cards = Array.from(this.$root.querySelectorAll('[data-product-category]'));
        let shown = 0;

        cards.forEach((card) => {
            const match = slug === 'all' || card.getAttribute('data-product-category') === slug;
            const visible = match && shown < maxItems;
            card.classList.toggle('hidden', !visible);
            if (visible) {
                shown++;
                card.style.opacity = '';
                card.style.transform = '';
                card.classList.remove('filter-enter');
                void card.offsetWidth;
                card.classList.add('filter-enter');
            }
        });

        this.visibleCount = shown;
    },
});
