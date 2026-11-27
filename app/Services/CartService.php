<?php

namespace App\Services;

use App\Data\DemoStore;

class CartService
{
    public function __construct(private DemoStore $store) {}

    public function summaryFor(int $userId): array
    {
        $data = $this->store->read();
        $productsById = array_column($data['products'], null, 'id');
        $items = [];

        foreach ($this->itemsOf($data['cart_items'], $userId) as $cartItem) {
            $product = $productsById[(int) $cartItem['product_id']] ?? null;
            if ($product === null) {
                continue;
            }

            $quantity = (int) $cartItem['quantity'];
            $available = empty($product['is_active']) ? 0 : (int) $product['stock'];

            $items[] = [
                'id' => (int) $cartItem['id'],
                'product' => $product,
                'quantity' => $quantity,
                'available' => $available,
                'exceeds' => $quantity > $available,
                'subtotal' => (int) $product['price'] * $quantity,
            ];
        }

        return [
            'items' => $items,
            'subtotal' => array_sum(array_column($items, 'subtotal')),
            'hasStockIssue' => in_array(true, array_column($items, 'exceeds'), true),
        ];
    }

    public function countFor(int $userId): int
    {
        return $this->totalQuantity($this->store->read()['cart_items'], $userId);
    }

    public function itemsFor(int $userId): array
    {
        return $this->itemsOf($this->store->read()['cart_items'], $userId);
    }

    public function add(int $userId, int $productId, int $quantity): array
    {
        return $this->store->transaction(function (array &$data) use ($userId, $productId, $quantity): array {
            $product = array_column($data['products'], null, 'id')[$productId] ?? null;
            if ($product === null || empty($product['is_active'])) {
                return ['error' => 'Produk tidak ditemukan atau sedang nonaktif.'];
            }

            if ((int) $product['stock'] < 1) {
                return ['error' => 'Stok '.$product['name'].' sedang habis.'];
            }

            $existingIndex = $this->findIndex($data['cart_items'], $userId, $productId);
            $currentQuantity = $existingIndex !== null ? (int) $data['cart_items'][$existingIndex]['quantity'] : 0;
            $desiredQuantity = $currentQuantity + $quantity;

            if ($desiredQuantity > (int) $product['stock']) {
                return ['error' => "Jumlah melebihi stok tersedia ({$product['stock']} {$product['unit']})."];
            }

            if ($existingIndex !== null) {
                $data['cart_items'][$existingIndex]['quantity'] = $desiredQuantity;
            } else {
                $data['cart_items'][] = [
                    'id' => $this->store->nextId($data['cart_items']),
                    'user_id' => $userId,
                    'product_id' => $productId,
                    'quantity' => $desiredQuantity,
                ];
            }

            return ['cart_count' => $this->totalQuantity($data['cart_items'], $userId)];
        });
    }

    public function updateQuantity(int $userId, int $cartItemId, int $quantity): array
    {
        return $this->store->transaction(function (array &$data) use ($userId, $cartItemId, $quantity): array {
            $productsById = array_column($data['products'], null, 'id');

            foreach ($data['cart_items'] as $index => $cartItem) {
                if ((int) $cartItem['id'] !== $cartItemId || (int) $cartItem['user_id'] !== $userId) {
                    continue;
                }

                $product = $productsById[(int) $cartItem['product_id']] ?? null;
                if ($product === null || empty($product['is_active'])) {
                    return ['error' => 'Produk sudah tidak tersedia.'];
                }

                if ($quantity > (int) $product['stock']) {
                    return ['error' => "Stok hanya tersisa {$product['stock']} {$product['unit']}."];
                }

                $data['cart_items'][$index]['quantity'] = $quantity;

                return [
                    'ok' => true,
                    'quantity' => $quantity,
                    'line_subtotal' => (int) $product['price'] * $quantity,
                    'subtotal' => $this->subtotal($data['cart_items'], $productsById, $userId),
                    'cart_count' => $this->totalQuantity($data['cart_items'], $userId),
                ];
            }

            return ['error' => 'Item keranjang tidak ditemukan.'];
        });
    }

    public function remove(int $userId, int $cartItemId): ?array
    {
        return $this->store->transaction(function (array &$data) use ($userId, $cartItemId): ?array {
            foreach ($data['cart_items'] as $index => $cartItem) {
                if ((int) $cartItem['id'] === $cartItemId && (int) $cartItem['user_id'] === $userId) {
                    array_splice($data['cart_items'], $index, 1);

                    return $cartItem;
                }
            }

            return null;
        });
    }

    private function itemsOf(array $cartItems, int $userId): array
    {
        return array_values(array_filter(
            $cartItems,
            fn (array $cartItem): bool => (int) $cartItem['user_id'] === $userId,
        ));
    }

    private function findIndex(array $cartItems, int $userId, int $productId): ?int
    {
        foreach ($cartItems as $index => $cartItem) {
            if ((int) $cartItem['user_id'] === $userId && (int) $cartItem['product_id'] === $productId) {
                return $index;
            }
        }

        return null;
    }

    private function totalQuantity(array $cartItems, int $userId): int
    {
        return array_sum(array_map(fn (array $cartItem): int => (int) $cartItem['quantity'], $this->itemsOf($cartItems, $userId)));
    }

    private function subtotal(array $cartItems, array $productsById, int $userId): int
    {
        $subtotal = 0;
        foreach ($this->itemsOf($cartItems, $userId) as $cartItem) {
            $product = $productsById[(int) $cartItem['product_id']] ?? null;
            if ($product !== null) {
                $subtotal += (int) $product['price'] * (int) $cartItem['quantity'];
            }
        }

        return $subtotal;
    }
}
