<?php

namespace App\Http\Controllers\Store;

use App\Data\DemoStore;
use App\Http\Controllers\Controller;
use App\Http\Requests\Store\AddToCartRequest;
use App\Http\Requests\Store\UpdateCartRequest;
use App\Services\AuthService;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CartController extends Controller
{
    public function __construct(
        private DemoStore $store,
        private AuthService $auth,
        private OrderService $orderService,
    ) {}

    public function index(): View
    {
        $this->orderService->expireOverdueOrders();
        $user = $this->auth->currentUser();
        $data = $this->store->read();

        $productsById = [];
        foreach ($data['products'] as $product) {
            $productsById[(int) $product['id']] = $product;
        }

        $items = [];
        $subtotal = 0;
        $hasStockIssue = false;

        foreach ($data['cart_items'] as $cartItem) {
            if ((int) $cartItem['user_id'] !== (int) $user['id']) {
                continue;
            }

            $product = $productsById[(int) $cartItem['product_id']] ?? null;
            if ($product === null) {
                continue;
            }

            $qty = (int) $cartItem['quantity'];
            $available = empty($product['is_active']) ? 0 : (int) $product['stock'];
            $exceeds = $qty > $available;
            if ($exceeds) {
                $hasStockIssue = true;
            }

            $lineSubtotal = (int) $product['price'] * $qty;
            $subtotal += $lineSubtotal;

            $items[] = [
                'id' => (int) $cartItem['id'],
                'product' => $product,
                'quantity' => $qty,
                'available' => $available,
                'exceeds' => $exceeds,
                'subtotal' => $lineSubtotal,
            ];
        }

        return view('store.cart', [
            'items' => $items,
            'subtotal' => $subtotal,
            'hasStockIssue' => $hasStockIssue,
        ]);
    }

    public function store(AddToCartRequest $request): RedirectResponse|JsonResponse
    {
        $this->orderService->expireOverdueOrders();
        $user = $this->auth->currentUser();
        $productId = (int) $request->validated('product_id');
        $qty = (int) $request->validated('quantity');

        $result = $this->store->transaction(function (array &$data) use ($user, $productId, $qty): array {
            $product = null;
            foreach ($data['products'] as $candidate) {
                if ((int) $candidate['id'] === $productId && ! empty($candidate['is_active'])) {
                    $product = $candidate;
                    break;
                }
            }

            if ($product === null) {
                return ['error' => 'Produk tidak ditemukan atau sedang nonaktif.'];
            }

            if ((int) $product['stock'] < 1) {
                return ['error' => 'Stok '.$product['name'].' sedang habis.'];
            }

            $existingIndex = null;
            foreach ($data['cart_items'] as $idx => $item) {
                if ((int) $item['user_id'] === (int) $user['id'] && (int) $item['product_id'] === $productId) {
                    $existingIndex = $idx;
                    break;
                }
            }

            $currentQty = $existingIndex !== null ? (int) $data['cart_items'][$existingIndex]['quantity'] : 0;
            $desiredQty = $currentQty + $qty;

            if ($desiredQty > (int) $product['stock']) {
                return ['error' => "Jumlah melebihi stok tersedia ({$product['stock']} {$product['unit']})."];
            }

            if ($existingIndex !== null) {
                $data['cart_items'][$existingIndex]['quantity'] = $desiredQty;
            } else {
                $data['cart_items'][] = [
                    'id' => $this->store->nextId($data['cart_items']),
                    'user_id' => (int) $user['id'],
                    'product_id' => $productId,
                    'quantity' => $desiredQty,
                ];
            }

            $cartCount = 0;
            foreach ($data['cart_items'] as $ci) {
                if ((int) $ci['user_id'] === (int) $user['id']) {
                    $cartCount += (int) $ci['quantity'];
                }
            }

            return ['ok' => true, 'cart_count' => $cartCount];
        });

        if (isset($result['error'])) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $result['error']], 422);
            }

            return back()->with('error', $result['error']);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Masuk ke keranjang.',
                'cart_count' => $result['cart_count'],
            ]);
        }

        return back()->with('success', 'Masuk ke keranjang.');
    }

    public function update(UpdateCartRequest $request, int $id): RedirectResponse|JsonResponse
    {
        $user = $this->auth->currentUser();
        $qty = (int) $request->validated('quantity');

        $result = $this->store->transaction(function (array &$data) use ($user, $id, $qty): array {
            $productsById = [];
            foreach ($data['products'] as $candidate) {
                $productsById[(int) $candidate['id']] = $candidate;
            }

            foreach ($data['cart_items'] as $idx => $item) {
                if ((int) $item['id'] !== $id || (int) $item['user_id'] !== (int) $user['id']) {
                    continue;
                }

                $product = $productsById[(int) $item['product_id']] ?? null;
                if ($product === null || empty($product['is_active'])) {
                    return ['error' => 'Produk sudah tidak tersedia.'];
                }

                if ($qty > (int) $product['stock']) {
                    return ['error' => "Stok hanya tersisa {$product['stock']} {$product['unit']}."];
                }

                $data['cart_items'][$idx]['quantity'] = $qty;

                $subtotal = 0;
                $cartCount = 0;
                foreach ($data['cart_items'] as $ci) {
                    if ((int) $ci['user_id'] !== (int) $user['id']) {
                        continue;
                    }
                    $p = $productsById[(int) $ci['product_id']] ?? null;
                    if ($p !== null) {
                        $subtotal += (int) $p['price'] * (int) $ci['quantity'];
                        $cartCount += (int) $ci['quantity'];
                    }
                }

                return [
                    'ok' => true,
                    'quantity' => $qty,
                    'line_subtotal' => (int) $product['price'] * $qty,
                    'subtotal' => $subtotal,
                    'cart_count' => $cartCount,
                ];
            }

            return ['error' => 'Item keranjang tidak ditemukan.'];
        });

        if (isset($result['error'])) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $result['error']], 422);
            }

            return redirect()->route('cart.index')->with('error', $result['error']);
        }

        if ($request->expectsJson()) {
            return response()->json($result);
        }

        return redirect()->route('cart.index');
    }

    public function destroy(int $id): RedirectResponse
    {
        $user = $this->auth->currentUser();

        $removed = $this->store->transaction(function (array &$data) use ($user, $id): ?array {
            $isTarget = fn (array $item): bool => (int) $item['id'] === $id && (int) $item['user_id'] === (int) $user['id'];
            $removed = array_values(array_filter($data['cart_items'], $isTarget))[0] ?? null;
            $data['cart_items'] = array_values(array_filter($data['cart_items'], fn (array $item): bool => ! $isTarget($item)));

            return $removed;
        });

        if ($removed === null) {
            return redirect()->route('cart.index');
        }

        return redirect()->route('cart.index')->with('cart_removed', [
            'product_id' => (int) $removed['product_id'],
            'quantity' => (int) $removed['quantity'],
        ]);
    }
}
