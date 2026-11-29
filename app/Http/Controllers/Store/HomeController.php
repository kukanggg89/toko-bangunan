<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Services\CatalogService;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __construct(private CatalogService $catalogService) {}

    public function index(): View
    {
        return view('store.home', [
            'categories' => $this->catalogService->categories(),
            'products' => $this->catalogService->cards(),
            'stats' => $this->catalogService->stats(),
            'zones' => $this->catalogService->activeZones(),
        ]);
    }
}
