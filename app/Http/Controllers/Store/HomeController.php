<?php

namespace App\Http\Controllers\Store;

use App\Data\DemoStore;
use App\Http\Controllers\Controller;
use App\Services\OrderService;
use App\Support\ProductCatalog;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __construct(
        private DemoStore $store,
        private OrderService $orderService,
    ) {}

    public function index(): View
    {
        $this->orderService->expireOverdueOrders();
        $data = $this->store->read();

        $categoriesById = [];
        foreach ($data['categories'] as $category) {
            $categoriesById[(int) $category['id']] = $category;
        }

        $products = [];
        foreach ($data['products'] as $product) {
            if (empty($product['is_active'])) {
                continue;
            }
            $product['category'] = $categoriesById[(int) $product['category_id']] ?? null;
            $products[] = $product;
        }

        $activeZones = array_values(array_filter(
            $data['shipping_zones'],
            fn (array $zone): bool => ! empty($zone['is_active']),
        ));

        return view('store.home', [
            'categories' => $data['categories'],
            'products' => ProductCatalog::groupByType($products),
            'zones' => $activeZones,
        ]);
    }
}
