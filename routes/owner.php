<?php

use App\Http\Controllers\Owner\BuyerController;
use App\Http\Controllers\Owner\CategoryController;
use App\Http\Controllers\Owner\DashboardController;
use App\Http\Controllers\Owner\OrderController;
use App\Http\Controllers\Owner\ProductController;
use App\Http\Controllers\Owner\SettingController;
use App\Http\Controllers\Owner\StockController;
use App\Http\Controllers\Owner\StoreSaleController;
use App\Http\Middleware\EnsureUserIsLoggedIn;
use App\Http\Middleware\EnsureUserIsOwner;
use App\Http\Middleware\ExpireOverdueOrders;
use Illuminate\Support\Facades\Route;

Route::middleware([ExpireOverdueOrders::class, EnsureUserIsLoggedIn::class, EnsureUserIsOwner::class])
    ->prefix('owner')
    ->name('owner.')
    ->group(function (): void {
        Route::get('/', DashboardController::class)->name('dashboard');

        Route::get('/pesanan', [OrderController::class, 'index'])->name('orders.index');
        Route::get('/pesanan/{number}', [OrderController::class, 'show'])->name('orders.show');
        Route::get('/pesanan/{number}/bukti', [OrderController::class, 'proof'])->name('orders.proof');

        Route::get('/penjualan', [StoreSaleController::class, 'index'])->name('store-sales.index');
        Route::get('/penjualan/buat', [StoreSaleController::class, 'create'])->name('store-sales.create');
        Route::get('/penjualan/{number}', [StoreSaleController::class, 'show'])->name('store-sales.show');

        Route::get('/produk', [ProductController::class, 'index'])->name('products.index');
        Route::get('/produk/buat', [ProductController::class, 'create'])->name('products.create');
        Route::get('/produk/{id}/ubah', [ProductController::class, 'edit'])->whereNumber('id')->name('products.edit');

        Route::get('/kategori', [CategoryController::class, 'index'])->name('categories.index');
        Route::get('/stok', [StockController::class, 'index'])->name('stock.index');

        Route::get('/pembeli', [BuyerController::class, 'index'])->name('buyers.index');
        Route::get('/pembeli/{id}', [BuyerController::class, 'show'])->whereNumber('id')->name('buyers.show');

        Route::get('/pengaturan', [SettingController::class, 'index'])->name('settings');

        Route::middleware('throttle:owner-writes')->group(function (): void {
            Route::post('/pesanan/{number}/konfirmasi-pembayaran', [OrderController::class, 'confirmPayment'])->name('orders.confirm-payment');
            Route::post('/pesanan/{number}/tolak-pembayaran', [OrderController::class, 'rejectPayment'])->name('orders.reject-payment');
            Route::post('/pesanan/{number}/kirim', [OrderController::class, 'ship'])->name('orders.ship');
            Route::post('/pesanan/{number}/siap-diambil', [OrderController::class, 'markReady'])->name('orders.ready');
            Route::post('/pesanan/{number}/selesai', [OrderController::class, 'complete'])->name('orders.complete');
            Route::post('/pesanan/{number}/batalkan', [OrderController::class, 'cancel'])->name('orders.cancel');
            Route::patch('/pesanan/{number}/tanggal-ambil', [OrderController::class, 'changePickupDate'])->name('orders.pickup-date');

            Route::post('/penjualan', [StoreSaleController::class, 'store'])->name('store-sales.store');
            Route::post('/penjualan/{number}/batalkan', [StoreSaleController::class, 'cancel'])->name('store-sales.cancel');

            Route::post('/produk', [ProductController::class, 'store'])->name('products.store');
            Route::put('/produk/{id}', [ProductController::class, 'update'])->whereNumber('id')->name('products.update');
            Route::patch('/produk/{id}/tampil', [ProductController::class, 'visibility'])->whereNumber('id')->name('products.visibility');

            Route::post('/kategori', [CategoryController::class, 'store'])->name('categories.store');
            Route::put('/kategori/{id}', [CategoryController::class, 'update'])->whereNumber('id')->name('categories.update');
            Route::delete('/kategori/{id}', [CategoryController::class, 'destroy'])->whereNumber('id')->name('categories.destroy');

            Route::post('/stok/masuk', [StockController::class, 'storeIn'])->name('stock.in');
            Route::post('/stok/koreksi', [StockController::class, 'adjust'])->name('stock.adjust');

            Route::patch('/pembeli/{id}/status', [BuyerController::class, 'status'])->whereNumber('id')->name('buyers.status');
            Route::delete('/pembeli/{id}', [BuyerController::class, 'destroy'])->whereNumber('id')->name('buyers.destroy');

            Route::put('/pengaturan/identitas', [SettingController::class, 'identity'])->name('settings.identity');
            Route::put('/pengaturan/hari-tutup', [SettingController::class, 'closedDays'])->name('settings.closed-days');
            Route::put('/pengaturan/titik-toko', [SettingController::class, 'storePoint'])->name('settings.store-point');
            Route::put('/pengaturan/pembayaran', [SettingController::class, 'payment'])->name('settings.payment');
            Route::put('/pengaturan/tarif-ongkir', [SettingController::class, 'shippingRates'])->name('settings.shipping-rates');

            Route::middleware('throttle:owner-sensitive')->group(function (): void {
                Route::post('/pembeli/{id}/reset-password', [BuyerController::class, 'resetPassword'])->whereNumber('id')->name('buyers.reset-password');
                Route::put('/pengaturan/password', [SettingController::class, 'password'])->name('settings.password');
            });
        });
    });
