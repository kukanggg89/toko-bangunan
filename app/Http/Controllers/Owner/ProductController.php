<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Owner\Concerns\RespondsToOwnerActions;
use App\Http\Requests\Owner\ProductIndexRequest;
use App\Http\Requests\Owner\ProductRequest;
use App\Http\Requests\Owner\ProductVisibilityRequest;
use App\Services\Owner\OwnerCatalogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ProductController extends Controller
{
    use RespondsToOwnerActions;

    public function index(ProductIndexRequest $request, OwnerCatalogService $catalog): View
    {
        $filters = $request->validated();

        return view('owner.products.index', [
            'products' => $catalog->list($filters),
            'categories' => $catalog->categories(),
            'filters' => $filters,
        ]);
    }

    public function create(OwnerCatalogService $catalog): View
    {
        return view('owner.products.form', ['product' => null, 'context' => $catalog->formContext()]);
    }

    public function store(ProductRequest $request, OwnerCatalogService $catalog): JsonResponse|RedirectResponse
    {
        return $this->ownerAction($request, function () use ($request, $catalog): array {
            $product = $catalog->save($this->owner($request), null, $request->validated(), $request->file('photos', []) ?: []);

            $request->session()->flash('success', 'Produk ditambahkan.');

            return [
                'message' => 'Produk ditambahkan.',
                'redirect' => route('owner.products.edit', $product->id),
                'product_id' => $product->id,
            ];
        }, 'Produk ditambahkan.');
    }

    public function edit(OwnerCatalogService $catalog, int $id): View
    {
        return view('owner.products.form', ['product' => $catalog->formProduct($id), 'context' => $catalog->formContext()]);
    }

    public function update(ProductRequest $request, OwnerCatalogService $catalog, int $id): JsonResponse|RedirectResponse
    {
        return $this->ownerAction($request, function () use ($request, $catalog, $id): array {
            $product = $catalog->save($this->owner($request), $id, $request->validated(), $request->file('photos', []) ?: []);

            $request->session()->flash('success', 'Perubahan produk disimpan.');

            return [
                'message' => 'Perubahan produk disimpan.',
                'redirect' => route('owner.products.edit', $product->id),
                'product_id' => $product->id,
            ];
        }, 'Perubahan produk disimpan.');
    }

    public function visibility(ProductVisibilityRequest $request, OwnerCatalogService $catalog, int $id): JsonResponse|RedirectResponse
    {
        $isActive = $request->validated('is_active');

        return $this->ownerAction(
            $request,
            fn () => $catalog->setVisibility($id, (bool) $isActive),
            $isActive ? 'Produk ditampilkan di katalog.' : 'Produk disembunyikan dari katalog.',
        );
    }
}
