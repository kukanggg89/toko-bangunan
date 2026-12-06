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

        Route::get('/kategori', CategoryController::class)->name('categories.index');
        Route::get('/stok', StockController::class)->name('stock.index');

        Route::get('/pembeli', [BuyerController::class, 'index'])->name('buyers.index');
        Route::get('/pembeli/{id}', [BuyerController::class, 'show'])->whereNumber('id')->name('buyers.show');

        Route::get('/pengaturan', SettingController::class)->name('settings');
    });
