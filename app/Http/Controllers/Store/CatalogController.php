<?php

namespace App\Http\Controllers\Store;

use App\Data\DemoStore;
use App\Http\Controllers\Controller;
use App\Services\OrderService;
use App\Support\ProductCatalog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function __construct(
        private DemoStore $store,
        private OrderService $orderService,
    ) {}

    public function index(Request $request): View
    {
        $this->orderService->expireOverdueOrders();
        $data = $this->store->read();

        $categoriesById = [];
        foreach ($data['categories'] as $category) {
            $categoriesById[(int) $category['id']] = $category;
        }

        $search = trim((string) $request->query('q', ''));
        $categorySlug = trim((string) $request->query('kategori', ''));
        $sort = (string) $request->query('urut', 'terbaru');

        $selectedCategory = null;
        if ($categorySlug !== '') {
            foreach ($data['categories'] as $category) {
                if ($category['slug'] === $categorySlug) {
                    $selectedCategory = $category;
                    break;
                }
            }
        }

        $products = [];
        foreach ($data['products'] as $product) {
            if (empty($product['is_active'])) {
                continue;
            }

            if ($selectedCategory !== null && (int) $product['category_id'] !== (int) $selectedCategory['id']) {
                continue;
            }

            if ($search !== '') {
                $haystack = mb_strtolower($product['name'].' '.$product['description'].' '.$product['unit']);
                if (! str_contains($haystack, mb_strtolower($search))) {
                    continue;
                }
            }

            $product['category'] = $categoriesById[(int) $product['category_id']] ?? null;
            $products[] = $product;
        }

        $products = ProductCatalog::groupByType($products);

        usort($products, function (array $a, array $b) use ($sort): int {
            return match ($sort) {
                'termurah' => $a['min_price'] <=> $b['min_price'],
                'termahal' => $b['max_price'] <=> $a['max_price'],
                'stok' => $b['total_stock'] <=> $a['total_stock'],
                default => (int) $a['id'] <=> (int) $b['id'],
            };
        });

        return view('store.catalog', [
            'products' => $products,
            'categories' => $data['categories'],
            'selectedCategory' => $selectedCategory,
            'search' => $search,
            'sort' => $sort,
        ]);
    }

    public function show(string $slug): View
    {
        $this->orderService->expireOverdueOrders();
        $data = $this->store->read();

        $categoriesById = [];
        foreach ($data['categories'] as $category) {
            $categoriesById[(int) $category['id']] = $category;
        }

        $found = null;
        foreach ($data['products'] as $product) {
            if ($product['slug'] === $slug && ! empty($product['is_active'])) {
                $product['category'] = $categoriesById[(int) $product['category_id']] ?? null;
                $found = $product;
                break;
            }
        }

        if ($found === null) {
            abort(404);
        }

        $related = [];
        $variants = [];
        foreach ($data['products'] as $candidate) {
            if (empty($candidate['is_active'])) {
                continue;
            }
            if (($candidate['type_slug'] ?? $candidate['slug']) === ($found['type_slug'] ?? $found['slug'])) {
                $variants[] = $candidate;
                continue;
            }
            $candidate['category'] = $categoriesById[(int) $candidate['category_id']] ?? null;
            $related[] = $candidate;
        }

        $related = ProductCatalog::groupByType($related);
        usort($related, fn (array $a, array $b): int => ((int) $b['category_id'] === (int) $found['category_id']) <=> ((int) $a['category_id'] === (int) $found['category_id']));
        $related = array_slice($related, 0, 4);

        return view('store.product-detail', [
            'product' => $found,
            'variants' => $variants,
            'relatedProducts' => $related,
        ]);
    }
}
