<?php

namespace App\Http\Controllers\Store;

use App\Data\DemoStore;
use App\Http\Controllers\Controller;
use App\Http\Requests\Store\CheckoutRequest;
use App\Services\AuthService;
use App\Services\OrderService;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function __construct(
        private DemoStore $store,
        private AuthService $auth,
        private OrderService $orderService,
        private StockService $stockService,
    ) {}

    public function index(): View|RedirectResponse
    {
        $this->orderService->expireOverdueOrders();
        $user = $this->auth->currentUser();
        $data = $this->store->read();

        $userCart = array_values(array_filter(
            $data['cart_items'],
            fn (array $item): bool => (int) $item['user_id'] === (int) $user['id'],
        ));

        if ($userCart === []) {
            return redirect()->route('cart.index')->with('error', 'Tambahkan minimal satu produk sebelum checkout.');
        }

        $shortages = $this->stockService->findShortages($data['products'], $userCart);
        if ($shortages !== []) {
            $details = array_map(
                fn (array $row): string => "{$row['name']} tersisa {$row['available']} {$row['unit']}",
                $shortages,
            );

            return redirect()->route('cart.index')->with('error', 'Sesuaikan jumlah di keranjang: '.implode(', ', $details).'.');
        }

        $productsById = [];
        foreach ($data['products'] as $product) {
            $productsById[(int) $product['id']] = $product;
        }

        $items = [];
        $subtotal = 0;
        foreach ($userCart as $cartItem) {
            $product = $productsById[(int) $cartItem['product_id']];
            $lineSubtotal = (int) $product['price'] * (int) $cartItem['quantity'];
            $subtotal += $lineSubtotal;
            $items[] = [
                'product' => $product,
                'quantity' => (int) $cartItem['quantity'],
                'subtotal' => $lineSubtotal,
            ];
        }

        $addresses = array_values(array_filter(
            $data['addresses'],
            fn (array $addr): bool => (int) $addr['user_id'] === (int) $user['id'],
        ));

        $activeZones = array_values(array_filter(
            $data['shipping_zones'],
            fn (array $zone): bool => ! empty($zone['is_active']),
        ));

        return view('store.checkout', [
            'items' => $items,
            'subtotal' => $subtotal,
            'addresses' => $addresses,
            'zones' => $activeZones,
            'defaultAddress' => $addresses[0] ?? null,
            'idempotencyKey' => Str::uuid()->toString(),
        ]);
    }

    public function store(CheckoutRequest $request): RedirectResponse
    {
        $user = $this->auth->currentUser();
        $validated = $request->validated();

        $result = $this->orderService->createFromCart(
            (int) $user['id'],
            $validated,
            (string) $validated['idempotency_key'],
        );

        if (isset($result['error'])) {
            return redirect()->route('checkout.index')->withInput()->with('error', $result['error']);
        }

        return redirect()
            ->route('orders.payment', $result['order_number'])
            ->with('success', 'Pesanan '.$result['order_number'].' berhasil dibuat. Stok sudah diamankan untuk Anda.');
    }
}
