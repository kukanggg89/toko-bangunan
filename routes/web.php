<?php
use App\Http\Controllers\Store\CalculatorController;
use App\Http\Controllers\Store\CartController;
use App\Http\Controllers\Store\CatalogController;
use App\Http\Controllers\Store\CheckoutController;
use App\Http\Controllers\Store\HomeController;
use App\Http\Controllers\Store\LoginController;
use App\Http\Controllers\Store\OrderController;
use App\Http\Controllers\Store\OrderPaymentController;
use App\Http\Controllers\Store\PageController;
use App\Http\Controllers\Store\RegisterController;
use App\Http\Middleware\EnsureUserIsLoggedIn;
use App\Http\Middleware\ExpireOverdueOrders;
use Illuminate\Support\Facades\Route;


use App\Http\Controllers\Owner\BuyerController;
use App\Http\Controllers\Owner\CategoryController;
use App\Http\Controllers\Owner\DashboardController;
use App\Http\Controllers\Owner\OwnerOrderController;
use App\Http\Controllers\Owner\ProductController;
use App\Http\Controllers\Owner\SettingController;
use App\Http\Controllers\Owner\StockController;
use App\Http\Controllers\Owner\StoreSaleController;
use App\Http\Middleware\EnsureUserIsOwner;

Route::middleware(ExpireOverdueOrders::class)->group(function (): void {
    Route::get('/', [HomeController::class, 'index'])->name('home');
    Route::get('/produk', [CatalogController::class, 'index'])->name('catalog.index');
    Route::get('/produk/saran', [CatalogController::class, 'suggest'])->middleware('throttle:60,1')->withoutMiddleware(ExpireOverdueOrders::class)->name('catalog.suggest');
    Route::get('/produk/{slug}', [CatalogController::class, 'show'])->name('catalog.show');
    Route::get('/kalkulator', [CalculatorController::class, 'index'])->name('calculator');
    Route::get('/kontak', [PageController::class, 'contact'])->name('contact');
    Route::get('/privasi', [PageController::class, 'privacy'])->name('privacy');

    Route::middleware('guest')->group(function (): void {
        Route::get('/login', [LoginController::class, 'create'])->name('login');
        Route::post('/login', [LoginController::class, 'store'])->name('login.store');
        Route::get('/register', [RegisterController::class, 'create'])->name('register');
        Route::post('/register', [RegisterController::class, 'store'])->name('register.store');
    });
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::middleware(EnsureUserIsLoggedIn::class)->group(function (): void {
        Route::get('/keranjang', [CartController::class, 'index'])->name('cart.index');
        Route::post('/keranjang', [CartController::class, 'store'])->name('cart.store');
        Route::patch('/keranjang/{id}', [CartController::class, 'update'])->name('cart.update');
        Route::delete('/keranjang/{id}', [CartController::class, 'destroy'])->name('cart.destroy');

        Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
        Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
        Route::post('/checkout/langsung', [CheckoutController::class, 'direct'])->name('checkout.direct');

        Route::controller(OrderPaymentController::class)->prefix('/pesanan/{order:order_number}')->scopeBindings()->group(function (): void {
            Route::get('/bayar', 'create')->name('orders.payment.create')->can('manage', 'order');
            Route::post('/bayar', 'store')->name('orders.payment.store')->can('manage', 'order');
            Route::get('/bukti/{payment}', 'showProof')->name('orders.payment.proof')->can('view', 'order');
        });

        Route::controller(OrderController::class)->prefix('/akun/pesanan')->name('account.orders.')->group(function (): void {
            Route::get('/', 'index')->name('index');
            Route::get('/{order:order_number}', 'show')->name('show')->can('view', 'order');
            Route::post('/{order:order_number}/batalkan', 'cancel')->name('cancel')->can('manage', 'order');
            Route::post('/{order:order_number}/terima', 'confirmReceived')->name('receive')->can('manage', 'order');
            Route::post('/{order:order_number}/pesan-ulang', 'reorder')->name('reorder')->can('manage', 'order');
        });
    });
});


Route::middleware([ExpireOverdueOrders::class, EnsureUserIsLoggedIn::class, EnsureUserIsOwner::class])
    ->prefix('owner')
    ->name('owner.')
    ->group(function (): void {
        Route::get('/', DashboardController::class)->name('dashboard');

        Route::get('/pesanan', [OwnerOrderController::class, 'index'])->name('orders.index');
        Route::get('/pesanan/{number}', [OwnerOrderController::class, 'show'])->name('orders.show');
        Route::get('/pesanan/{number}/bukti', [OwnerOrderController::class, 'proof'])->name('orders.proof');

        Route::get('/penjualan', [StoreSaleController::class, 'index'])->name('store-sales.index');
        Route::get('/penjualan/buat', [StoreSaleController::class, 'create'])->name('store-sales.create');
        Route::get('/penjualan/{number}', [StoreSaleController::class, 'show'])->name('store-sales.show');

        Route::get('/produk', [ProductController::class, 'index'])->name('products.index');
        Route::get('/produk/buat', [ProductController::class, 'create'])->name('products.create');
        Route::get('/produk/{id}/ubah', [ProductController::class, 'edit'])->whereNumber('id')->name('products.edit');

        Route::get('/kategori', CategoryController::class)->name('categories.index');
        Route::get('/stok', StockController::class)->name('stock.index');

        Route::get('/pembeli', [BuyerController::class, 'index'])->name('buyers.index');
        Route::get('/pembeli/{id}', [BuyerController::class, 'show'])->whereNumber('id')->name('buyers.show');

        Route::get('/pengaturan', SettingController::class)->name('settings');
    });
