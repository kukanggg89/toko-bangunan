<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Owner\Concerns\RespondsToOwnerActions;
use App\Http\Requests\Owner\CategoryRequest;
use App\Services\Owner\OwnerCatalogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryController extends Controller
{
    use RespondsToOwnerActions;

    public function index(OwnerCatalogService $catalog): View
    {
        return view('owner.categories.index', ['categories' => $catalog->categories()]);
    }

    public function store(CategoryRequest $request, OwnerCatalogService $catalog): JsonResponse|RedirectResponse
    {
        return $this->ownerAction($request, function () use ($request, $catalog): array {
            $category = $catalog->createCategory($request->validated('name'));

            return ['message' => 'Kategori '.$category['name'].' ditambahkan.', 'category' => $category];
        }, 'Kategori ditambahkan.');
    }

    public function update(CategoryRequest $request, OwnerCatalogService $catalog, int $id): JsonResponse|RedirectResponse
    {
        return $this->ownerAction($request, function () use ($request, $catalog, $id): array {
            $category = $catalog->renameCategory($id, $request->validated('name'));

            return ['message' => 'Nama kategori diubah.', 'category' => $category];
        }, 'Nama kategori diubah.');
    }

    public function destroy(Request $request, OwnerCatalogService $catalog, int $id): JsonResponse|RedirectResponse
    {
        return $this->ownerAction($request, fn () => $catalog->deleteCategory($id), 'Kategori dihapus.');
    }
}
