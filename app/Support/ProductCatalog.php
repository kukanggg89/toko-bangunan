<?php

namespace App\Support;

final class ProductCatalog
{
    public static function title(array $product): string
    {
        return $product['type'] ?? $product['name'];
    }

    public static function variantLabel(array $product): string
    {
        return implode(' / ', array_filter([$product['brand'] ?? null, ...array_values($product['variant'] ?? [])]));
    }

    public static function groupByType(array $products): array
    {
        $groups = [];
        foreach ($products as $product) {
            $key = $product['type_slug'] ?? $product['slug'];
            $groups[$key] ??= ['lead' => $product, 'members' => []];
            $groups[$key]['members'][] = $product;
        }

        return array_values(array_map(function (array $group): array {
            $prices = array_map(fn (array $p): int => (int) $p['price'], $group['members']);

            return $group['lead'] + [
                'min_price' => min($prices),
                'max_price' => max($prices),
                'variant_count' => count($group['members']),
                'total_stock' => array_sum(array_map(fn (array $p): int => (int) $p['stock'], $group['members'])),
            ];
        }, $groups));
    }
}
