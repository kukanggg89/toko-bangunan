<?php

use App\Http\Controllers\Owner\DashboardController;
use App\Http\Middleware\EnsureUserIsLoggedIn;
use App\Http\Middleware\EnsureUserIsOwner;
use App\Http\Middleware\ExpireOverdueOrders;
use Illuminate\Support\Facades\Route;

Route::middleware([ExpireOverdueOrders::class, EnsureUserIsLoggedIn::class, EnsureUserIsOwner::class])
    ->prefix('owner')
    ->name('owner.')
    ->group(function (): void {
        Route::get('/', DashboardController::class)->name('dashboard');
        Route::view('/pesanan', 'owner.placeholder', ['title' => 'Pesanan'])->name('orders.index');
        Route::view('/penjualan', 'owner.placeholder', ['title' => 'Penjualan Toko'])->name('store-sales.index');
        Route::view('/produk', 'owner.placeholder', ['title' => 'Produk'])->name('products.index');
        Route::view('/kategori', 'owner.placeholder', ['title' => 'Kategori'])->name('categories.index');
        Route::view('/stok', 'owner.placeholder', ['title' => 'Stok'])->name('stock.index');
        Route::view('/pembeli', 'owner.placeholder', ['title' => 'Pembeli'])->name('buyers.index');
        Route::view('/pengaturan', 'owner.placeholder', ['title' => 'Pengaturan'])->name('settings');
    });
