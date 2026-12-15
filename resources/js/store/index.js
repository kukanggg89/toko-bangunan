import { initAjaxAddToCart, initCartAutoUpdate } from './cart';
import checkoutForm from './checkout-form';
import headerNav from './header-nav';
import homeCatalog from './home-catalog';
import materialCalculator from './material-calculator';
import { initPaymentCountdowns, initPaymentProgress, initPaymentProofPreview } from './payment';
import productVariants from './product-variants';
import searchSuggest from './search-suggest';
import storeMap from './store-map';

export function registerStore(Alpine) {
    Alpine.data('headerNav', headerNav);
    Alpine.data('homeCatalog', homeCatalog);
    Alpine.data('materialCalculator', materialCalculator);
    Alpine.data('productVariants', productVariants);
    Alpine.data('searchSuggest', searchSuggest);
    Alpine.data('checkoutForm', checkoutForm);
    Alpine.data('addressForm', (config) => checkoutForm({ method: 'delivery', addressId: 'new', subtotal: 0, addresses: {}, ...config }));
    Alpine.data('storeMap', storeMap);
}

export function initStore() {
    document.addEventListener('DOMContentLoaded', () => {
        initAjaxAddToCart();
        initCartAutoUpdate();
        initPaymentProofPreview();
        initPaymentCountdowns();
        initPaymentProgress();
    });
}
