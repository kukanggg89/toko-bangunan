import { buyerDetail, buyerList } from './buyers';
import dateRange from './date-range';
import ownerInteractions from './interactions';
import orderDetail from './order-detail';
import orderList from './order-list';
import { categoryList, productForm, productList } from './products';
import quickActions from './quick-actions';
import salesChart from './sales-chart';
import settingsPage from './settings';
import ownerShell from './shell';
import stockPage from './stock';
import { storeSaleDetail, storeSaleForm, storeSaleList } from './store-sales';

export function registerOwner(Alpine) {
    Alpine.plugin(ownerInteractions);
    Alpine.data('ownerShell', ownerShell);
    Alpine.data('quickActions', quickActions);
    Alpine.data('salesChart', salesChart);
    Alpine.data('dateRange', dateRange);
    Alpine.data('orderList', orderList);
    Alpine.data('orderDetail', orderDetail);
    Alpine.data('storeSaleList', storeSaleList);
    Alpine.data('storeSaleForm', storeSaleForm);
    Alpine.data('storeSaleDetail', storeSaleDetail);
    Alpine.data('productList', productList);
    Alpine.data('productForm', productForm);
    Alpine.data('categoryList', categoryList);
    Alpine.data('stockPage', stockPage);
    Alpine.data('buyerList', buyerList);
    Alpine.data('buyerDetail', buyerDetail);
    Alpine.data('settingsPage', settingsPage);
}
