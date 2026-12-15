import { firstErrors, ownerPage, postJson, serverFilters, showToast } from './shared';

export const CALCULATOR_BASIS = {
    area: { label: 'Luas', measure: 'm²' },
    length: { label: 'Panjang', measure: 'm' },
    volume: { label: 'Volume', measure: 'm³' },
};

const MAX_IMAGES = 5;
const MAX_IMAGE_BYTES = 2 * 1024 * 1024;
const IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

const sum = (values) => values.reduce((total, value) => total + value, 0);

export function productList(filters, categories) {
    return ownerPage(serverFilters(['q', 'category_id', 'status']), {
        search: filters.q ?? '',
        category_id: filters.category_id ?? '',
        status: filters.status ?? '',

        init() {
            this.$watch('category_id', () => this.navigate());
            this.$watch('status', () => this.navigate());
        },

        get categoryOptions() {
            return [{ value: '', label: 'Semua' }, ...categories.map((category) => ({ value: category.id, label: category.name }))];
        },

        get hasFilters() {
            return this.search !== '' || this.category_id !== '' || this.status !== '';
        },

        clearFilters() {
            window.location.href = window.location.pathname;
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
    color_code: '',
    color_hex: '',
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
    color_code: variant.color_code ?? '',
    color_hex: variant.color_hex ?? '',
});

const isWholeNumber = (value, min = 0) => /^\d+$/.test(String(value).trim()) && Number(value) >= min;

export function productForm(product, context, saveUrl, saveMethod) {
    return ownerPage({
        isNew: product === null,
        form: {
            name: product?.name ?? '',
            category_id: product?.category_id ?? '',
            description: product?.description ?? '',
            is_active: product?.is_active ?? true,
            images: (product?.images ?? []).map((image) => ({ id: image.id, url: image.url, file: null, uploaded: false })),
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
                    this.form.images.push({ id: null, url: URL.createObjectURL(file), file, uploaded: true });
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

        buildFormData() {
            const form = new FormData();
            form.append('name', this.form.name.trim());
            form.append('category_id', this.form.category_id);
            form.append('description', this.form.description.trim());
            form.append('is_active', this.form.is_active ? '1' : '0');
            this.form.variants.forEach((variant, index) => {
                const field = (name) => `variants[${index}][${name}]`;
                if (variant.id) form.append(field('id'), variant.id);
                form.append(field('brand'), variant.brand.trim());
                form.append(field('variant_name'), variant.variant_name.trim());
                form.append(field('unit'), variant.unit);
                form.append(field('price'), variant.price);
                form.append(field('min_stock'), variant.min_stock);
                if (!variant.id) form.append(field('initial_stock'), variant.initial_stock === '' ? '0' : variant.initial_stock);
                form.append(field('is_active'), variant.is_active ? '1' : '0');
                form.append(field('calculator_basis'), variant.calculator_basis);
                form.append(field('capacity_per_unit'), variant.calculator_basis ? variant.capacity_per_unit : '');
                form.append(field('waste_percent'), variant.calculator_basis && variant.waste_percent !== '' ? variant.waste_percent : '0');
                form.append(field('color_code'), variant.color_code ?? '');
                form.append(field('color_hex'), variant.color_hex ?? '');
            });
            let photoIndex = 0;
            this.form.images.forEach((image) => {
                if (image.uploaded) {
                    form.append('photos[]', image.file);
                    form.append('image_order[]', `new:${photoIndex++}`);
                } else {
                    form.append('image_ids[]', image.id);
                    form.append('image_order[]', String(image.id));
                }
            });
            return form;
        },

        async save() {
            if (this.saving) return;
            if (!this.validate()) {
                showToast('Ada isian yang perlu dicek.', 'error');
                this.focusFirstError();
                return;
            }
            this.saving = true;
            const result = await postJson(saveUrl, this.buildFormData(), saveMethod);
            this.saving = false;

            if (!result.ok) {
                const errors = firstErrors(result.data);
                this.errors = errors;
                this.imageError = errors.photos ?? Object.entries(errors).find(([key]) => key.startsWith('photos.'))?.[1] ?? '';
                if (Object.keys(errors).length === 0) showToast(result.data.message ?? 'Produk gagal disimpan.', 'error');
                else showToast('Ada isian yang perlu dicek.', 'error');
                this.focusFirstError();
                return;
            }

            window.location.href = result.data.redirect;
        },
    });
}

export function categoryList(categories, urls) {
    return ownerPage({
        categories,
        name: '',
        error: '',
        target: null,
        saving: false,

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

        async submit() {
            if (this.saving) return;
            const name = this.name.trim().replace(/\s+/g, ' ');
            const taken = this.categories.some((category) => category !== this.target && category.name.toLowerCase() === name.toLowerCase());
            if (name === '') this.error = 'Nama kategori wajib diisi.';
            else if (taken) this.error = 'Nama ini sudah dipakai kategori lain.';
            if (this.error) return;

            this.saving = true;
            const result = this.target
                ? await postJson(`${urls.updateBase}/${this.target.id}`, { name }, 'PUT')
                : await postJson(urls.store, { name });
            this.saving = false;

            if (!result.ok) {
                this.error = firstErrors(result.data).name ?? result.data.message ?? 'Kategori gagal disimpan.';
                return;
            }

            if (this.target) Object.assign(this.target, result.data.category);
            else this.categories.push(result.data.category);
            showToast(result.data.message);
            this.closeDialog();
        },

        async submitDelete() {
            if (this.saving || !this.target) return;
            this.saving = true;
            const result = await postJson(`${urls.destroyBase}/${this.target.id}`, {}, 'DELETE');
            this.saving = false;

            if (!result.ok) {
                showToast(result.data.message ?? 'Kategori gagal dihapus.', 'error');
                return;
            }

            this.categories = this.categories.filter((category) => category !== this.target);
            showToast(result.data.message);
            this.closeDialog();
        },
    });
}
