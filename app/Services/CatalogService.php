<?php

namespace App\Services;

use App\Data\DemoStore;
use App\Support\ProductCatalog;

class CatalogService
{
    public function __construct(private DemoStore $store) {}

    public function categories(): array
    {
        return $this->store->read()['categories'];
    }

    public function activeZones(): array
    {
        return array_values(array_filter(
            $this->store->read()['shipping_zones'],
            fn (array $zone): bool => ! empty($zone['is_active']),
        ));
    }

    public function activeProducts(): array
    {
        $data = $this->store->read();
        $categoriesById = array_column($data['categories'], null, 'id');

        return array_map(
            fn (array $product): array => $product + ['category' => $categoriesById[(int) $product['category_id']] ?? null],
            array_values(array_filter($data['products'], fn (array $product): bool => ! empty($product['is_active']))),
        );
    }

    public function findCategoryBySlug(string $slug): ?array
    {
        foreach ($this->categories() as $category) {
            if ($category['slug'] === $slug) {
                return $category;
            }
        }

        return null;
    }

    public function browse(string $search, ?array $category, string $sort): array
    {
        $matches = array_filter(
            $this->activeProducts(),
            fn (array $product): bool => $this->belongsTo($product, $category) && $this->matchesSearch($product, $search),
        );

        $groups = ProductCatalog::groupByType(array_values($matches));
        usort($groups, fn (array $a, array $b): int => $this->compareBy($sort, $a, $b));

        return $groups;
    }

    public function findActiveBySlug(string $slug): ?array
    {
        foreach ($this->activeProducts() as $product) {
            if ($product['slug'] === $slug) {
                return $product;
            }
        }

        return null;
    }

    public function variantsOf(array $product): array
    {
        return array_values(array_filter(
            $this->activeProducts(),
            fn (array $candidate): bool => $this->typeKey($candidate) === $this->typeKey($product),
        ));
    }

    public function relatedTo(array $product, int $limit = 4): array
    {
        $others = array_filter(
            $this->activeProducts(),
            fn (array $candidate): bool => $this->typeKey($candidate) !== $this->typeKey($product),
        );

        $groups = ProductCatalog::groupByType(array_values($others));
        $isSameCategory = fn (array $group): bool => (int) $group['category_id'] === (int) $product['category_id'];
        usort($groups, fn (array $a, array $b): int => $isSameCategory($b) <=> $isSameCategory($a));

        return array_slice($groups, 0, $limit);
    }

    private function belongsTo(array $product, ?array $category): bool
    {
        return $category === null || (int) $product['category_id'] === (int) $category['id'];
    }

    private function matchesSearch(array $product, string $search): bool
    {
        if ($search === '') {
            return true;
        }

        $haystack = mb_strtolower($product['name'].' '.$product['description'].' '.$product['unit']);

        return str_contains($haystack, mb_strtolower($search));
    }

    private function compareBy(string $sort, array $a, array $b): int
    {
        return match ($sort) {
            'termurah' => $a['min_price'] <=> $b['min_price'],
            'termahal' => $b['max_price'] <=> $a['max_price'],
            'stok' => $b['total_stock'] <=> $a['total_stock'],
            default => (int) $a['id'] <=> (int) $b['id'],
        };
    }

    private function typeKey(array $product): string
    {
        return $product['type_slug'] ?? $product['slug'];
    }
}
