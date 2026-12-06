import Alpine from 'alpinejs';
import focus from '@alpinejs/focus';
import checkoutForm from './components/checkout-form';
import confirmDialog from './components/confirm-dialog';
import customSelect from './components/custom-select';
import accordion from './components/accordion';
import headerNav from './components/header-nav';
import homeCatalog from './components/home-catalog';
import materialCalculator from './components/material-calculator';
import ownerShell from './components/owner-shell';
import quickActions from './components/quick-actions';
import salesChart from './components/sales-chart';
import productVariants from './components/product-variants';
import searchSuggest from './components/search-suggest';
import storeMap from './components/store-map';
import { initAjaxAddToCart, initCartAutoUpdate } from './features/cart';
import { initChipRowFades } from './features/chip-row';
import { releasePointerFocusOnLeave } from './features/focus';
import { initCopyButtons, initDoubleSubmitGuard } from './features/forms';
import { initMotion } from './features/motion';
import { initPaymentCountdowns, initPaymentProgress, initPaymentProofPreview } from './features/payment';
import { initQuantitySteppers } from './features/quantity-stepper';
import { initToasts } from './features/toast';
import { initFormValidation } from './features/validation';

Alpine.plugin(focus);

Alpine.data('headerNav', headerNav);
Alpine.data('ownerShell', ownerShell);
Alpine.data('quickActions', quickActions);
Alpine.data('salesChart', salesChart);
Alpine.data('customSelect', customSelect);
Alpine.data('homeCatalog', homeCatalog);
Alpine.data('materialCalculator', materialCalculator);
Alpine.data('productVariants', productVariants);
Alpine.data('searchSuggest', searchSuggest);
Alpine.data('accordion', accordion);
Alpine.data('confirmDialog', confirmDialog);
Alpine.data('checkoutForm', checkoutForm);
Alpine.data('storeMap', storeMap);

window.Alpine = Alpine;
Alpine.start();
releasePointerFocusOnLeave();

document.addEventListener('DOMContentLoaded', () => {
    initMotion();
    initToasts();
    initFormValidation();
    initQuantitySteppers();
    initChipRowFades();
    initAjaxAddToCart();
    initCartAutoUpdate();
    initDoubleSubmitGuard();
    initCopyButtons();
    initPaymentProofPreview();
    initPaymentCountdowns();
    initPaymentProgress();
});
