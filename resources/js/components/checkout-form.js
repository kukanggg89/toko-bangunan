import { formatKm, formatRupiah } from '../lib/format';
import { distanceKm } from '../lib/geo';
import { scrollBehavior } from '../lib/motion';
import { searchPlaces } from '../lib/place-search';

const MIN_QUERY_LENGTH = 3;

export default (config) => {
    let pinMap = null;
    let searchController = null;

    return {
        method: config.method,
        addressId: config.addressId,
        pin: config.pin,
        pinError: config.pinError,
        query: '',
        suggestions: [],
        activeSuggestion: -1,
        searchState: 'idle',
        searchOpen: false,

        init() {
            this.$watch('isNewAddress', (isNew) => isNew && this.$nextTick(() => this.showMap()));
            if (this.isNewAddress) this.$nextTick(() => this.showMap());
        },

        get isDelivery() {
            return this.method === 'delivery';
        },

        get isNewAddress() {
            return this.isDelivery && this.addressId === 'new';
        },

        get quote() {
            if (!this.isDelivery) return { fee: 0 };
            if (this.addressId !== 'new') return config.addresses[this.addressId] ?? null;
            if (!this.pin) return null;

            const distance = distanceKm(config.store, this.pin);
            const rate = config.rates.find((candidate) => distance <= candidate.max_km);

            return rate ? { distance, fee: rate.fee, days: rate.days } : { distance, outOfRange: true };
        },

        get shippingText() {
            const quote = this.quote;
            if (!quote) return this.isNewAddress ? 'Tandai titik di peta' : 'Pilih alamat';
            if (quote.outOfRange) return 'Di luar jangkauan';

            return quote.fee === 0 ? 'Gratis' : formatRupiah(quote.fee);
        },

        get estimateText() {
            const quote = this.quote;
            if (!this.isDelivery || !quote || quote.outOfRange) return '';

            return `Estimasi ${quote.days} hari setelah pembayaran dikonfirmasi`;
        },

        get totalText() {
            const quote = this.quote;
            const fee = quote && !quote.outOfRange ? quote.fee : 0;

            return formatRupiah(config.subtotal + fee);
        },

        get pinText() {
            const quote = this.quote;
            if (!this.pin || !quote) return 'Klik peta atau geser pin ke titik rumah.';

            const distance = `${formatKm(quote.distance)} km dari toko`;
            if (quote.outOfRange) return `${distance}, di luar jangkauan kirim (maksimal ${formatKm(config.maxKm)} km).`;

            return `${distance} · Ongkir ${quote.fee === 0 ? 'gratis' : formatRupiah(quote.fee)}`;
        },

        async showMap() {
            if (pinMap) return;

            const { createPinMap } = await import('../lib/pin-map');
            pinMap = createPinMap(this.$refs.map, {
                center: config.store,
                pin: this.pin,
                onPinChange: (latLng) => {
                    this.pin = { lat: Number(latLng.lat.toFixed(6)), lng: Number(latLng.lng.toFixed(6)) };
                    this.pinError = '';
                },
            });
        },

        async search() {
            const query = this.query.trim();
            searchController?.abort();

            if (query.length < MIN_QUERY_LENGTH) {
                this.closeSearch();
                return;
            }

            searchController = new AbortController();
            this.searchState = 'loading';
            this.searchOpen = true;

            try {
                this.suggestions = await searchPlaces(query, config.store, searchController.signal);
                this.activeSuggestion = -1;
                this.searchState = this.suggestions.length > 0 ? 'idle' : 'empty';
            } catch (error) {
                if (error.name === 'AbortError') return;
                this.suggestions = [];
                this.searchState = 'failed';
            }
        },

        closeSearch() {
            this.searchOpen = false;
            this.suggestions = [];
            this.activeSuggestion = -1;
            this.searchState = 'idle';
        },

        moveSuggestion(step) {
            const count = this.suggestions.length;
            if (count === 0) return;
            this.searchOpen = true;
            this.activeSuggestion = (this.activeSuggestion + step + count) % count;
        },

        pickActiveSuggestion() {
            const suggestion = this.suggestions[this.activeSuggestion] ?? this.suggestions[0];
            if (suggestion) this.choose(suggestion);
        },

        choose(suggestion) {
            this.query = suggestion.title;
            this.closeSearch();
            pinMap?.moveTo({ lat: suggestion.lat, lng: suggestion.lng });

            const street = this.$refs.street;
            if (street && street.value.trim() === '') street.value = suggestion.full;
        },

        guardSubmit(event) {
            if (!this.isNewAddress) return;

            if (!this.pin) {
                this.pinError = 'Tandai titik alamat di peta.';
            } else if (this.quote?.outOfRange) {
                this.pinError = `Titik ini di luar jangkauan kirim (maksimal ${formatKm(config.maxKm)} km dari toko).`;
            } else {
                return;
            }

            event.preventDefault();
            this.$refs.map.scrollIntoView({ behavior: scrollBehavior(), block: 'center' });
        },
    };
};
