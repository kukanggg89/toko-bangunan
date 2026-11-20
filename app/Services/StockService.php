<?php

namespace App\Services;

use App\Data\DemoStore;
use Carbon\Carbon;
use RuntimeException;

class StockService
{
    public function __construct(private DemoStore $store) {}

    public function findShortages(array $products, array $cartItems): array
    {
        $byId = [];
        foreach ($products as $product) {
            $byId[(int) $product['id']] = $product;
        }

        $shortages = [];
        foreach ($cartItems as $item) {
            $product = $byId[(int) $item['product_id']] ?? null;
            if (! $product || empty($product['is_active'])) {
                $shortages[] = [
                    'product_id' => (int) $item['product_id'],
                    'name' => $product['name'] ?? 'Produk tidak tersedia',
                    'unit' => $product['unit'] ?? 'unit',
                    'requested' => (int) $item['quantity'],
                    'available' => 0,
                ];
                continue;
            }

            if ((int) $item['quantity'] > (int) $product['stock']) {
                $shortages[] = [
                    'product_id' => (int) $product['id'],
                    'name' => $product['name'],
                    'unit' => $product['unit'],
                    'requested' => (int) $item['quantity'],
                    'available' => (int) $product['stock'],
                ];
            }
        }

        return $shortages;
    }

    public function deductForOrder(array &$data, array $items, int $orderId, string $orderNumber, int $userId): void
    {
        $now = Carbon::now('Asia/Jakarta')->toIso8601String();

        foreach ($items as $item) {
            $productIndex = $this->findProductIndex($data['products'], (int) $item['product_id']);
            if ($productIndex === null) {
                throw new RuntimeException('Produk tidak ditemukan.');
            }

            $before = (int) $data['products'][$productIndex]['stock'];
            $qty = (int) $item['quantity'];

            if ($qty > $before) {
                throw new RuntimeException('Stok '.$data['products'][$productIndex]['name'].' tidak mencukupi.');
            }

            $after = $before - $qty;
            $data['products'][$productIndex]['stock'] = $after;

            $data['stock_movements'][] = [
                'id' => $this->store->nextId($data['stock_movements']),
                'product_id' => (int) $item['product_id'],
                'order_id' => $orderId,
                'user_id' => $userId,
                'type' => 'pesanan',
                'quantity' => -$qty,
                'stock_before' => $before,
                'stock_after' => $after,
                'note' => 'Pesanan '.$orderNumber,
                'created_at' => $now,
            ];
        }
    }

    public function restoreForOrder(array &$data, array $items, int $orderId, ?int $userId, string $note): void
    {
        $now = Carbon::now('Asia/Jakarta')->toIso8601String();

        foreach ($items as $item) {
            $productIndex = $this->findProductIndex($data['products'], (int) $item['product_id']);
            if ($productIndex === null) {
                continue;
            }

            $before = (int) $data['products'][$productIndex]['stock'];
            $qty = (int) $item['quantity'];
            $after = $before + $qty;
            $data['products'][$productIndex]['stock'] = $after;

            $data['stock_movements'][] = [
                'id' => $this->store->nextId($data['stock_movements']),
                'product_id' => (int) $item['product_id'],
                'order_id' => $orderId,
                'user_id' => $userId,
                'type' => 'pembatalan',
                'quantity' => $qty,
                'stock_before' => $before,
                'stock_after' => $after,
                'note' => $note,
                'created_at' => $now,
            ];
        }
    }

    private function findProductIndex(array $products, int $productId): ?int
    {
        foreach ($products as $index => $product) {
            if ((int) $product['id'] === $productId) {
                return $index;
            }
        }

        return null;
    }
}
