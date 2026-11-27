<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Services\CatalogService;
use App\Support\ProductCatalog;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __construct(private CatalogService $catalogService) {}

    public function index(): View
    {
        return view('store.home', [
            'categories' => $this->catalogService->categories(),
            'products' => ProductCatalog::groupByType($this->catalogService->activeProducts()),
            'zones' => $this->catalogService->activeZones(),
        ]);
    }
}
