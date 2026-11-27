<?php

use App\Http\Controllers\Store\AccountOrderController;
use App\Http\Controllers\Store\AuthController;
use App\Http\Controllers\Store\CartController;
use App\Http\Controllers\Store\CatalogController;
use App\Http\Controllers\Store\CheckoutController;
use App\Http\Controllers\Store\HomeController;
use App\Http\Controllers\Store\PageController;
use App\Http\Middleware\EnsureUserIsLoggedIn;
use App\Http\Middleware\ExpireOverdueOrders;
use Illuminate\Support\Facades\Route;

Route::middleware(ExpireOverdueOrders::class)->group(function (): void {
    Route::get('/', [HomeController::class, 'index'])->name('home');
    Route::get('/produk', [CatalogController::class, 'index'])->name('catalog.index');
    Route::get('/produk/{slug}', [CatalogController::class, 'show'])->name('catalog.show');
    Route::get('/kontak', [PageController::class, 'contact'])->name('contact');
    Route::get('/privasi', [PageController::class, 'privacy'])->name('privacy');

    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.submit');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::middleware(EnsureUserIsLoggedIn::class)->group(function (): void {
        Route::get('/keranjang', [CartController::class, 'index'])->name('cart.index');
        Route::post('/keranjang', [CartController::class, 'store'])->name('cart.store');
        Route::patch('/keranjang/{id}', [CartController::class, 'update'])->name('cart.update');
        Route::delete('/keranjang/{id}', [CartController::class, 'destroy'])->name('cart.destroy');

        Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
        Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
        Route::post('/checkout/langsung', [CheckoutController::class, 'direct'])->name('checkout.direct');

        Route::get('/pesanan/{orderNumber}/bayar', [AccountOrderController::class, 'payment'])->name('orders.payment');
        Route::post('/pesanan/{orderNumber}/bayar', [AccountOrderController::class, 'uploadPayment'])->name('orders.payment.upload');
        Route::get('/pesanan/{orderNumber}/bukti/{paymentId}', [AccountOrderController::class, 'viewProof'])->name('orders.payment.proof');

        Route::get('/akun/pesanan', [AccountOrderController::class, 'index'])->name('account.orders.index');
        Route::get('/akun/pesanan/{orderNumber}', [AccountOrderController::class, 'show'])->name('account.orders.show');
        Route::post('/akun/pesanan/{orderNumber}/batalkan', [AccountOrderController::class, 'cancel'])->name('account.orders.cancel');
        Route::post('/akun/pesanan/{orderNumber}/terima', [AccountOrderController::class, 'confirmReceived'])->name('account.orders.receive');
        Route::post('/akun/pesanan/{orderNumber}/pesan-ulang', [AccountOrderController::class, 'reorder'])->name('account.orders.reorder');
    });

    Route::get('/owner', [PageController::class, 'ownerPlaceholder'])->name('owner.dashboard');
});
