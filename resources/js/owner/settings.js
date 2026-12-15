import { firstErrors, ownerPage, postJson, showToast } from './shared';

export const WEEKDAYS = [
    { value: 1, label: 'Sen' },
    { value: 2, label: 'Sel' },
    { value: 3, label: 'Rab' },
    { value: 4, label: 'Kam' },
    { value: 5, label: 'Jum' },
    { value: 6, label: 'Sab' },
    { value: 0, label: 'Min' },
];

const isWholeNumber = (value, min = 0) => /^\d+$/.test(String(value).trim()) && Number(value) >= min;
const isPhone = (value) => /^0\d{8,13}$/.test(String(value).replace(/[\s-]/g, ''));

let rateKey = 0;
const toRate = (rate) => ({ key: rateKey++, max_km: String(rate.max_km), fee: String(rate.fee), days: String(rate.days) });

export default (settings, urls) => ownerPage({
    weekdays: WEEKDAYS,
    store: {
        store_name: settings.store_name ?? '',
        store_phone: settings.store_phone ?? '',
        store_address: settings.store_address ?? '',
        opening_hours: settings.opening_hours ?? '',
    },
    closedDays: String(settings.closed_days ?? '').split(',').filter(Boolean).map(Number),
    location: settings.store_latitude ? { lat: Number(settings.store_latitude), lng: Number(settings.store_longitude) } : null,
    payment: {
        bank_name: settings.bank_name ?? '',
        bank_account_number: settings.bank_account_number ?? '',
        bank_account_holder: settings.bank_account_holder ?? '',
        payment_deadline_hours: String(settings.payment_deadline_hours ?? 24),
    },
    rates: (settings.shipping_rates ?? []).map(toRate),
    password: { current: '', next: '', confirm: '' },
    errors: {},
    saving: null,

    async initMap() {
        const { createPinMap } = await import('../lib/pin-map');
        createPinMap(this.$refs.map, {
            center: this.location ?? { lat: -6.4025, lng: 106.7942 },
            pin: this.location,
            onPinChange: ({ lat, lng }) => { this.location = { lat, lng }; },
        });
    },

    error(key) {
        return Object.values(this.errors).find((section) => section[key])?.[key] ?? '';
    },

    clearError(key) {
        Object.values(this.errors).forEach((section) => delete section[key]);
    },

    isClosed(day) {
        return this.closedDays.includes(day);
    },

    toggleDay(day) {
        this.closedDays = this.isClosed(day) ? this.closedDays.filter((item) => item !== day) : [...this.closedDays, day];
        this.clearError('closed_days');
    },

    addRate() {
        const last = this.rates.at(-1);
        this.rates.push({ key: rateKey++, max_km: String(last ? Number(last.max_km) + 5 : 5), fee: '', days: last?.days ?? '1' });
    },

    removeRate(rate) {
        this.rates = this.rates.filter((item) => item !== rate);
        this.clearError('rates');
    },

    validateStore(errors) {
        if (this.store.store_name.trim() === '') errors.store_name = 'Nama toko wajib diisi.';
        if (!isPhone(this.store.store_phone)) errors.store_phone = 'Nomor diawali 0, 9 sampai 14 angka.';
        if (this.store.store_address.trim() === '') errors.store_address = 'Alamat toko wajib diisi.';
    },

    validateClosedDays(errors) {
        if (this.closedDays.length === 7) errors.closed_days = 'Sisakan minimal satu hari buka.';
    },

    validateLocation(errors) {
        if (!this.location) errors.location = 'Klik peta untuk menaruh titik toko.';
    },

    validatePayment(errors) {
        if (this.payment.bank_name.trim() === '') errors.bank_name = 'Nama bank wajib diisi.';
        if (!/^[\d\s-]{6,24}$/.test(this.payment.bank_account_number.trim())) errors.bank_account_number = 'Isi nomor rekening, hanya angka.';
        if (this.payment.bank_account_holder.trim() === '') errors.bank_account_holder = 'Nama pemilik rekening wajib diisi.';
        const hours = this.payment.payment_deadline_hours;
        if (!(isWholeNumber(hours, 1) && Number(hours) <= 72)) errors.payment_deadline_hours = 'Isi 1 sampai 72 jam.';
    },

    validateRates(errors) {
        this.rates.forEach((rate, index) => {
            if (!(Number(rate.max_km) > 0)) errors[`rates.${index}.max_km`] = 'Lebih dari 0.';
            if (!isWholeNumber(rate.fee)) errors[`rates.${index}.fee`] = 'Isi 0 atau lebih.';
            if (!isWholeNumber(rate.days, 1)) errors[`rates.${index}.days`] = 'Minimal 1.';
        });
        const distances = this.rates.map((rate) => Number(rate.max_km));
        if (new Set(distances).size !== distances.length) errors.rates = 'Ada batas jarak yang sama.';
    },

    validatePassword(errors) {
        if (this.password.current === '') errors.current = 'Isi password saat ini.';
        if (this.password.next.length < 8) errors.next = 'Minimal 8 karakter.';
        else if (this.password.next === this.password.current) errors.next = 'Pakai password yang berbeda dari sekarang.';
        if (this.password.confirm !== this.password.next) errors.confirm = 'Konfirmasi belum sama.';
    },

    payload(section) {
        if (section === 'Store') {
            return {
                store_name: this.store.store_name.trim(),
                store_phone: this.store.store_phone.trim(),
                store_address: this.store.store_address.trim(),
                opening_hours: this.store.opening_hours.trim(),
            };
        }
        if (section === 'ClosedDays') return { closed_days: this.closedDays };
        if (section === 'Location') return { store_latitude: this.location.lat, store_longitude: this.location.lng };
        if (section === 'Payment') {
            return {
                bank_name: this.payment.bank_name.trim(),
                bank_account_number: this.payment.bank_account_number.trim(),
                bank_account_holder: this.payment.bank_account_holder.trim(),
                payment_deadline_hours: Number(this.payment.payment_deadline_hours),
            };
        }
        if (section === 'Rates') {
            return {
                rates: this.rates.map((rate) => ({
                    max_km: Number(rate.max_km),
                    fee: Number(rate.fee),
                    days: Number(rate.days),
                })),
            };
        }
        return {
            current_password: this.password.current,
            password: this.password.next,
            password_confirmation: this.password.confirm,
        };
    },

    sectionUrl(section) {
        return {
            Store: urls.identity,
            ClosedDays: urls.closedDays,
            Location: urls.storePoint,
            Payment: urls.payment,
            Rates: urls.shippingRates,
            Password: urls.password,
        }[section];
    },

    mapErrors(serverErrors) {
        const aliases = {
            current_password: 'current',
            password: 'next',
            password_confirmation: 'confirm',
            store_latitude: 'location',
            store_longitude: 'location',
        };
        const errors = {};
        Object.entries(serverErrors).forEach(([key, message]) => {
            errors[aliases[key] ?? key] = message;
        });
        return errors;
    },

    focusSectionError(section) {
        this.$nextTick(() => this.$root.querySelector(`[data-section="${section}"] [aria-invalid="true"]`)?.focus());
    },

    async save(section, message) {
        if (this.saving) return;
        const errors = {};
        this[`validate${section}`](errors);
        this.errors = { ...this.errors, [section]: errors };
        if (Object.keys(errors).length) {
            this.focusSectionError(section);
            return;
        }

        this.saving = section;
        const result = await postJson(this.sectionUrl(section), this.payload(section), 'PUT');
        this.saving = null;

        if (!result.ok) {
            const serverErrors = this.mapErrors(firstErrors(result.data));
            this.errors = { ...this.errors, [section]: serverErrors };
            if (Object.keys(serverErrors).length) this.focusSectionError(section);
            else showToast(result.data.message ?? 'Pengaturan gagal disimpan.', 'error');
            return;
        }

        if (section === 'Rates') this.rates.sort((a, b) => Number(a.max_km) - Number(b.max_km));
        if (section === 'Password') this.password = { current: '', next: '', confirm: '' };
        showToast(result.data.message ?? message);
    },

    rateLabel(rate, index) {
        const from = index === 0 ? 0 : Number(this.rates[index - 1].max_km) || 0;
        const to = Number(rate.max_km);
        if (!(to > 0)) return '';
        const fee = Number(rate.fee) === 0 ? 'gratis' : this.rupiah(Number(rate.fee) || 0);
        return `${from} - ${to} km: ${fee}, tiba ${rate.days || '?'} hari`;
    },
});
