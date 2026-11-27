<?php

namespace App\Services;

use App\Data\DemoStore;

class CheckoutService
{
    public function __construct(
        private DemoStore $store,
        private CartService $cartService,
        private StockService $stockService,
        private CatalogService $catalogService,
    ) {}

    public function prepare(int $userId, ?array $directItem): array
    {
        $cartItems = $directItem !== null ? [$directItem] : $this->cartService->itemsFor($userId);
        if ($cartItems === []) {
            return ['issue' => 'empty'];
        }

        $data = $this->store->read();
        $shortages = $this->stockService->findShortages($data['products'], $cartItems);
        if ($shortages !== []) {
            return ['issue' => 'shortage', 'shortages' => $shortages];
        }

        $items = $this->priceItems($cartItems, $data['products']);

        return [
            'items' => $items,
            'subtotal' => array_sum(array_column($items, 'subtotal')),
            'addresses' => $this->addressesOf($data['addresses'], $userId),
            'zones' => $this->catalogService->activeZones(),
        ];
    }

    private function priceItems(array $cartItems, array $products): array
    {
        $productsById = array_column($products, null, 'id');

        return array_map(function (array $cartItem) use ($productsById): array {
            $product = $productsById[(int) $cartItem['product_id']];
            $quantity = (int) $cartItem['quantity'];

            return [
                'product' => $product,
                'quantity' => $quantity,
                'subtotal' => (int) $product['price'] * $quantity,
            ];
        }, $cartItems);
    }

    private function addressesOf(array $addresses, int $userId): array
    {
        return array_values(array_filter(
            $addresses,
            fn (array $address): bool => (int) $address['user_id'] === $userId,
        ));
    }
}
