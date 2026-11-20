<?php

namespace App\Http\Controllers\Store;

use App\Data\DemoStore;
use App\Http\Controllers\Controller;
use App\Http\Requests\Store\AddToCartRequest;
use App\Http\Requests\Store\CheckoutRequest;
use App\Services\AuthService;
use App\Services\OrderService;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

    public function direct(AddToCartRequest $request): RedirectResponse
    {
        session(['direct_checkout' => [
            'product_id' => (int) $request->validated('product_id'),
            'quantity' => (int) $request->validated('quantity'),
        ]]);

        return redirect()->route('checkout.index', ['langsung' => 1]);
    }

    public function index(Request $request): View|RedirectResponse
    {
        $this->orderService->expireOverdueOrders();
        $user = $this->auth->currentUser();
        $data = $this->store->read();
        $directItem = $request->boolean('langsung') ? session('direct_checkout') : null;

        if ($request->boolean('langsung') && $directItem === null) {
            return redirect()->route('catalog.index');
        }

        $userCart = $directItem !== null ? [$directItem] : array_values(array_filter(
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

            if ($directItem !== null) {
                return back()->with('error', 'Stok tidak mencukupi: '.implode(', ', $details).'.');
            }

            return redirect()->route('cart.index')->with('error', 'Sesuaikan jumlah di keranjang: '.implode(', ', $details).'.');
        }

        $productsById = [];
        foreach ($data['products'] as $product) {
            if (! empty($product['is_active'])) {
                $productsById[(int) $product['id']] = $product;
            }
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
            'isDirect' => $directItem !== null,
        ]);
    }

    public function store(CheckoutRequest $request): RedirectResponse
    {
        $user = $this->auth->currentUser();
        $validated = $request->validated();

        $isDirect = ! empty($validated['langsung']);
        $directItem = $isDirect ? session('direct_checkout') : null;

        if ($isDirect && $directItem === null) {
            return redirect()->route('catalog.index');
        }

        $result = $this->orderService->createFromCart(
            (int) $user['id'],
            $validated,
            (string) $validated['idempotency_key'],
            $directItem,
        );

        if (isset($result['error'])) {
            return redirect()->route('checkout.index', $isDirect ? ['langsung' => 1] : [])->withInput()->with('error', $result['error']);
        }

        if ($isDirect) {
            session()->forget('direct_checkout');
        }

        return redirect()
            ->route('orders.payment', $result['order_number'])
            ->with('success', 'Pesanan '.$result['order_number'].' berhasil dibuat. Stok sudah diamankan untuk Anda.');
    }
}
