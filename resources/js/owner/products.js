import { matchesSearch, ownerPage, paginated, showToast } from './shared';

export const CALCULATOR_BASIS = {
    area: { label: 'Luas', measure: 'm²' },
    length: { label: 'Panjang', measure: 'm' },
    volume: { label: 'Volume', measure: 'm³' },
};

const MAX_IMAGES = 5;
const MAX_IMAGE_BYTES = 2 * 1024 * 1024;
const IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

const sum = (values) => values.reduce((total, value) => total + value, 0);

export function productList(products, editBase) {
    return ownerPage(paginated('produk'), {
        products,
        search: '',
        category: '',
        status: '',

        init() {
            ['search', 'category', 'status'].forEach((key) => this.$watch(key, () => { this.page = 1; }));
        },

        get categoryOptions() {
            const names = [...new Set(this.products.map((product) => product.category))].sort();
            return [{ value: '', label: 'Semua kategori' }, ...names.map((name) => ({ value: name, label: name }))];
        },

        get filtered() {
            return this.products.filter((product) => matchesSearch(this.search, product.name, ...product.variants.map((variant) => variant.brand))
                && (this.category === '' || product.category === this.category)
                && (this.status === '' || product.is_active === (this.status === 'active')));
        },

        get hasFilters() {
            return this.search !== '' || this.category !== '' || this.status !== '';
        },

        priceRange(product) {
            const prices = product.variants.map((variant) => variant.price);
            const [low, high] = [Math.min(...prices), Math.max(...prices)];
            return low === high ? this.rupiah(low) : `${this.rupiah(low)} - ${this.rupiah(high)}`;
        },

        totalStock: (product) => sum(product.variants.map((variant) => variant.stock)),

        lowCount: (product) => product.variants.filter((variant) => variant.is_active && variant.stock <= variant.min_stock).length,

        editUrl: (product) => `${editBase}/${product.id}/ubah`,

        openRow(event, product) {
            if (!event.target.closest('a')) window.location.href = this.editUrl(product);
        },

        clearFilters() {
            this.search = '';
            this.category = '';
            this.status = '';
        },
    });
}

let variantKey = 0;

const blankVariant = (unit = '') => ({
    key: `new-${variantKey++}`,
    id: null,
    brand: '',
    variant_name: '',
    unit,
    price: '',
    min_stock: '',
    stock: 0,
    initial_stock: '',
    is_active: true,
    calculator_basis: '',
    capacity_per_unit: '',
    waste_percent: '',
    showCalculator: false,
});

const toFormVariant = (variant) => ({
    ...blankVariant(variant.unit),
    key: `v-${variant.id}`,
    id: variant.id,
    brand: variant.brand ?? '',
    variant_name: variant.variant_name ?? '',
    price: String(variant.price),
    min_stock: String(variant.min_stock),
    stock: variant.stock,
    is_active: variant.is_active,
    calculator_basis: variant.calculator_basis ?? '',
    capacity_per_unit: variant.capacity_per_unit === null ? '' : String(variant.capacity_per_unit),
    waste_percent: variant.calculator_basis ? String(variant.waste_percent) : '',
});

const isWholeNumber = (value, min = 0) => /^\d+$/.test(String(value).trim()) && Number(value) >= min;

export function productForm(product, context) {
    return ownerPage({
        isNew: product === null,
        form: {
            name: product?.name ?? '',
            category_id: product?.category_id ?? '',
            description: product?.description ?? '',
            is_active: product?.is_active ?? true,
            images: (product?.images ?? []).map((url) => ({ url, uploaded: false })),
            variants: product ? product.variants.map(toFormVariant) : [blankVariant()],
        },
        categoryOptions: context.categories.map((category) => ({ value: category.id, label: category.name })),
        unitOptions: context.units.map((unit) => ({ value: unit, label: unit })),
        basisOptions: [
            { value: '', label: 'Tidak dipakai' },
            ...Object.entries(CALCULATOR_BASIS).map(([value, basis]) => ({ value, label: `${basis.label} (${basis.measure})` })),
        ],
        errors: {},
        imageError: '',
        saving: false,

        get activeVariants() {
            return this.form.variants.filter((variant) => variant.is_active).length;
        },

        get totalStock() {
            return sum(this.form.variants.map((variant) => variant.id ? variant.stock : Number(variant.initial_stock) || 0));
        },

        variantTitle(variant, index) {
            const name = [variant.brand.trim(), variant.variant_name.trim()].filter(Boolean).join(' ');
            return name || `Varian ${index + 1}`;
        },

        measure: (variant) => CALCULATOR_BASIS[variant.calculator_basis]?.measure ?? '',

        error(key) {
            return this.errors[key] ?? '';
        },

        clearError(key) {
            delete this.errors[key];
        },

        addVariant() {
            const last = this.form.variants.at(-1);
            this.form.variants.push(blankVariant(last?.unit ?? ''));
            this.$nextTick(() => this.$refs.variants.querySelector('[data-variant]:last-child input')?.focus());
        },

        removeVariant(variant) {
            this.form.variants = this.form.variants.filter((item) => item !== variant);
        },

        addImages(event) {
            this.imageError = '';
            const files = [...event.target.files];
            event.target.value = '';
            const room = MAX_IMAGES - this.form.images.length;
            if (files.length > room) this.imageError = `Maksimal ${MAX_IMAGES} foto per produk.`;
            files.slice(0, room).forEach((file) => {
                if (!IMAGE_TYPES.includes(file.type)) {
                    this.imageError = 'Format foto harus JPG, PNG, atau WebP.';
                } else if (file.size > MAX_IMAGE_BYTES) {
                    this.imageError = 'Ukuran foto maksimal 2 MB.';
                } else {
                    this.form.images.push({ url: URL.createObjectURL(file), uploaded: true });
                }
            });
        },

        removeImage(image) {
            if (image.uploaded) URL.revokeObjectURL(image.url);
            this.form.images = this.form.images.filter((item) => item !== image);
            this.imageError = '';
        },

        makeCover(image) {
            this.form.images = [image, ...this.form.images.filter((item) => item !== image)];
        },

        validateVariant(variant, index, errors) {
            const field = (name) => `variants.${index}.${name}`;
            if (variant.unit === '') errors[field('unit')] = 'Pilih satuan.';
            if (!isWholeNumber(variant.price, 1)) errors[field('price')] = 'Isi harga dalam rupiah, tanpa titik.';
            if (!isWholeNumber(variant.min_stock)) errors[field('min_stock')] = 'Isi angka 0 atau lebih.';
            if (!variant.id && variant.initial_stock !== '' && !isWholeNumber(variant.initial_stock)) errors[field('initial_stock')] = 'Isi angka 0 atau lebih.';
            if (variant.calculator_basis !== '') {
                if (!(Number(variant.capacity_per_unit) > 0)) errors[field('capacity_per_unit')] = 'Isi angka lebih dari 0.';
                if (variant.waste_percent !== '' && !(isWholeNumber(variant.waste_percent) && Number(variant.waste_percent) <= 50)) errors[field('waste_percent')] = 'Isi 0 sampai 50.';
            }
        },

        validate() {
            const errors = {};
            if (this.form.name.trim() === '') errors.name = 'Nama produk wajib diisi.';
            if (this.form.category_id === '') errors.category_id = 'Pilih kategori.';
            const seen = new Set();
            this.form.variants.forEach((variant, index) => {
                this.validateVariant(variant, index, errors);
                const identity = `${variant.brand.trim().toLowerCase()}|${variant.variant_name.trim().toLowerCase()}`;
                if (seen.has(identity)) errors[`variants.${index}.variant_name`] = 'Merek dan nama varian ini sudah ada.';
                seen.add(identity);
                if (Object.keys(errors).some((key) => key.startsWith(`variants.${index}.capacity`) || key.startsWith(`variants.${index}.waste`))) variant.showCalculator = true;
            });
            if (this.form.variants.length > 1 && this.form.variants.some((variant) => variant.variant_name.trim() === '' && variant.brand.trim() === '')) {
                this.form.variants.forEach((variant, index) => {
                    if (variant.variant_name.trim() === '' && variant.brand.trim() === '') errors[`variants.${index}.variant_name`] = 'Beri nama supaya varian bisa dibedakan.';
                });
            }
            this.errors = errors;
            return Object.keys(errors).length === 0;
        },

        focusFirstError() {
            this.$nextTick(() => this.$root.querySelector('[aria-invalid="true"]')?.focus());
        },

        save() {
            if (this.saving) return;
            if (!this.validate()) {
                showToast('Ada isian yang perlu dicek.');
                this.focusFirstError();
                return;
            }
            this.saving = true;
            window.setTimeout(() => {
                this.saving = false;
                this.form.variants.forEach((variant) => {
                    if (!variant.id) {
                        variant.id = variant.key;
                        variant.stock = Number(variant.initial_stock) || 0;
                    }
                });
                showToast(this.isNew ? 'Produk ditambahkan.' : 'Perubahan produk disimpan.');
                this.isNew = false;
            }, 450);
        },
    });
}

export function categoryList(categories) {
    return ownerPage({
        categories,
        name: '',
        error: '',
        target: null,

        get sorted() {
            return [...this.categories].sort((a, b) => a.name.localeCompare(b.name, 'id'));
        },

        openCreate() {
            this.target = null;
            this.name = '';
            this.error = '';
            this.openDialog('category');
        },

        openRename(category) {
            this.target = category;
            this.name = category.name;
            this.error = '';
            this.openDialog('category');
        },

        openDelete(category) {
            this.target = category;
            this.openDialog('delete');
        },

        submit() {
            const name = this.name.trim().replace(/\s+/g, ' ');
            const taken = this.categories.some((category) => category !== this.target && category.name.toLowerCase() === name.toLowerCase());
            if (name === '') this.error = 'Nama kategori wajib diisi.';
            else if (taken) this.error = 'Nama ini sudah dipakai kategori lain.';
            if (this.error) return;

            if (this.target) {
                this.target.name = name;
                showToast('Nama kategori diubah.');
            } else {
                this.categories.push({ id: `new-${Date.now()}`, name, products: 0 });
                showToast(`Kategori ${name} ditambahkan.`);
            }
            this.closeDialog();
        },

        submitDelete() {
            this.categories = this.categories.filter((category) => category !== this.target);
            showToast(`Kategori ${this.target.name} dihapus.`);
            this.closeDialog();
        },
    });
}
