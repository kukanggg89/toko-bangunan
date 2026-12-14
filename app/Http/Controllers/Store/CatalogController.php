<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Services\CatalogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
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

        return view('store.products.index', [
            'products' => $this->catalogService->browse($search, $selectedCategory, $sort),
            'selectedCategory' => $selectedCategory,
            'search' => $search,
            'sort' => $sort,
        ]);
    }

    public function suggest(Request $request): JsonResponse
    {
        $search = Str::limit(trim((string) $request->query('q', '')), 60, '');

        return response()->json([
            'items' => mb_strlen($search) < 2 ? [] : $this->catalogService->suggest($search),
        ]);
    }

    public function show(Request $request, string $slug): View
    {
        $product = $this->catalogService->findActiveBySlug($slug) ?? abort(404);
        $variants = collect($product['variants']);
        $selected = $variants->firstWhere('id', (int) $request->query('varian'))
            ?? $variants->firstWhere(fn (array $variant): bool => $variant['stock'] > 0)
            ?? $variants->first();

        return view('store.products.show', [
            'product' => $product,
            'variants' => $product['variants'],
            'selected' => $selected,
            'relatedProducts' => $this->catalogService->relatedTo($product),
        ]);
    }
}
