<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Services\CatalogService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function __construct(private CatalogService $catalogService) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $categorySlug = trim((string) $request->query('kategori', ''));
        $sort = (string) $request->query('urut', 'terbaru');
        $selectedCategory = $categorySlug !== '' ? $this->catalogService->findCategoryBySlug($categorySlug) : null;

        return view('store.catalog', [
            'products' => $this->catalogService->browse($search, $selectedCategory, $sort),
            'categories' => $this->catalogService->categories(),
            'selectedCategory' => $selectedCategory,
            'search' => $search,
            'sort' => $sort,
        ]);
    }

    public function show(string $slug): View
    {
        $product = $this->catalogService->findActiveBySlug($slug) ?? abort(404);

        return view('store.product-detail', [
            'product' => $product,
            'variants' => $this->catalogService->variantsOf($product),
            'relatedProducts' => $this->catalogService->relatedTo($product),
        ]);
    }
}
