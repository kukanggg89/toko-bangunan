<?php

namespace App\Services;

use App\Data\DemoStore;

class OrderQueryService
{
    public function __construct(private DemoStore $store) {}

    public function listForUser(int $userId, string $statusFilter = ''): array
    {
        $data = $this->store->read();
        $itemsByOrder = [];
        foreach ($this->withProductInfo($data['order_items'], $data['products']) as $item) {
            $itemsByOrder[(int) $item['order_id']][] = $item;
        }

        $orders = array_filter(
            $data['orders'],
            fn (array $order): bool => (int) $order['user_id'] === $userId
                && ($statusFilter === '' || $order['status'] === $statusFilter),
        );

        $orders = array_map(
            fn (array $order): array => $order + ['items' => $itemsByOrder[(int) $order['id']] ?? []],
            array_values($orders),
        );

        return $this->latestFirst($orders);
    }

    public function findDetail(string $orderNumber): ?array
    {
        $data = $this->store->read();
        $order = array_column($data['orders'], null, 'order_number')[$orderNumber] ?? null;
        if ($order === null) {
            return null;
        }

        $belongsToOrder = fn (array $row): bool => (int) $row['order_id'] === (int) $order['id'];

        return [
            'order' => $order,
            'items' => $this->withProductInfo(array_values(array_filter($data['order_items'], $belongsToOrder)), $data['products']),
            'payments' => $this->latestFirst(array_values(array_filter($data['payments'], $belongsToOrder))),
            'shipment' => array_values(array_filter($data['shipments'], $belongsToOrder))[0] ?? null,
            'logs' => $this->latestFirst(array_values(array_filter($data['order_status_logs'], $belongsToOrder))),
        ];
    }

    private function withProductInfo(array $items, array $products): array
    {
        $productsById = array_column($products, null, 'id');

        return array_map(fn (array $item): array => $item + [
            'image' => $productsById[(int) $item['product_id']]['image'] ?? null,
            'slug' => $productsById[(int) $item['product_id']]['slug'] ?? null,
        ], $items);
    }

    private function latestFirst(array $rows): array
    {
        usort($rows, fn (array $a, array $b): int => strcmp((string) $b['created_at'], (string) $a['created_at']));

        return $rows;
    }
}
