<?php

namespace App\Services\Owner;

use App\Exceptions\OwnerActionException;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Unit;
use App\Models\User;
use App\Services\ProductImageService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class OwnerCatalogService
{
    public function __construct(private ProductImageService $imageService) {}

    public function list(array $filters): LengthAwarePaginator
    {
        $products = Product::query()
            ->with([
                'category',
                'images' => fn ($query) => $query->orderBy('sort_order'),
                'variants' => fn ($query) => $query->withStock()->with(['brand', 'unit'])->orderBy('id'),
            ])
            ->when($filters['q'] ?? null, function (Builder $query, string $search): void {
                foreach (OwnerPresenter::likeWords($search) as $like) {
                    $query->where(function (Builder $query) use ($like): void {
                        $query->whereRaw("products.name like ? escape '!'", [$like])
                            ->orWhereHas('variants', fn (Builder $variant) => $variant->whereRaw("variant_name like ? escape '!'", [$like]))
                            ->orWhereHas('variants.brand', fn (Builder $brand) => $brand->whereRaw("name like ? escape '!'", [$like]));
                    });
                }
            })
            ->when($filters['category_id'] ?? null, fn (Builder $query, $categoryId) => $query->where('category_id', (int) $categoryId))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('is_active', $status === 'active'))
            ->orderBy('category_id')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $products->through(function (Product $product): array {
            $prices = $product->variants->pluck('price');

            return [
                'id' => $product->id,
                'name' => $product->name,
                'category' => $product->category->name,
                'is_active' => $product->is_active,
                'image' => OwnerPresenter::webImage($product->images->first()?->url),
                'variant_count' => $product->variants->count(),
                'price_min' => $prices->min(),
                'price_max' => $prices->max(),
                'total_stock' => (int) $product->variants->sum(fn (ProductVariant $variant): int => (int) $variant->stock),
                'low_count' => $product->variants->filter(fn (ProductVariant $variant): bool => $variant->is_active && (int) $variant->stock <= $variant->min_stock)->count(),
            ];
        });

        return $products;
    }

    public function formProduct(int $id): array
    {
        $product = Product::query()
            ->with([
                'category',
                'images' => fn ($query) => $query->orderBy('sort_order'),
                'variants' => fn ($query) => $query->withStock()->with(['brand', 'unit'])->orderBy('id'),
            ])
            ->findOrFail($id);

        return [
            'id' => $product->id,
            'name' => $product->name,
            'slug' => $product->slug,
            'description' => $product->description,
            'category_id' => $product->category_id,
            'category' => $product->category->name,
            'is_active' => $product->is_active,
            'image' => OwnerPresenter::webImage($product->images->first()?->url),
            'images' => $product->images->map(fn (ProductImage $image): array => [
                'id' => $image->id,
                'url' => OwnerPresenter::webImage($image->url),
            ])->all(),
            'variants' => $product->variants->map(fn (ProductVariant $variant): array => [
                'id' => $variant->id,
                'product_id' => $product->id,
                'name' => OwnerPresenter::variantName($variant),
                'brand' => $variant->brandName(),
                'variant_name' => $variant->variant_name,
                'unit' => $variant->unit->name,
                'price' => $variant->price,
                'min_stock' => $variant->min_stock,
                'stock' => (int) $variant->stock,
                'is_active' => $variant->is_active,
                'calculator_basis' => $variant->calculator_basis,
                'capacity_per_unit' => $variant->capacity_per_unit === null ? null : (float) $variant->capacity_per_unit,
                'waste_percent' => (int) $variant->waste_percent,
                'color_code' => $variant->color_code,
                'color_hex' => $variant->color_hex,
            ])->all(),
        ];
    }

    public function formContext(): array
    {
        return [
            'categories' => Category::orderBy('name')->get(['id', 'name'])->map(fn (Category $category): array => ['id' => $category->id, 'name' => $category->name])->all(),
            'units' => Unit::orderBy('name')->pluck('name')->all(),
        ];
    }

    public function save(User $owner, ?int $productId, array $data, array $photos): Product
    {
        $storedPaths = [];
        $removedPaths = [];

        try {
            foreach ($photos as $photo) {
                $storedPaths[] = $this->storePhoto($photo);
            }

            $product = DB::transaction(function () use ($owner, $productId, $data, $storedPaths, &$removedPaths): Product {
                Category::whereKey($data['category_id'])->lockForUpdate()->firstOrFail();

                $product = $productId === null
                    ? new Product(['slug' => $this->uniqueSlug($data['name'])])
                    : Product::whereKey($productId)->lockForUpdate()->firstOrFail();

                $product->fill([
                    'category_id' => (int) $data['category_id'],
                    'name' => trim($data['name']),
                    'description' => $data['description'] ?? null,
                    'is_active' => (bool) $data['is_active'],
                ])->save();

                $this->saveVariants($owner, $product, $data['variants']);
                $removedPaths = $this->saveImages($product, $data, $storedPaths);

                return $product;
            }, 3);
        } catch (OwnerActionException $exception) {
            $this->deleteImageFiles($storedPaths);
            throw $exception;
        } catch (QueryException $exception) {
            $this->deleteImageFiles($storedPaths);
            throw new OwnerActionException('Data produk bentrok dengan data lain. Muat ulang lalu coba lagi.');
        } catch (Throwable $exception) {
            $this->deleteImageFiles($storedPaths);
            throw $exception;
        }

        $this->deleteImageFiles($removedPaths);

        return $product;
    }

    public function setVisibility(int $productId, bool $isActive): Product
    {
        return DB::transaction(function () use ($productId, $isActive): Product {
            $product = Product::whereKey($productId)->lockForUpdate()->firstOrFail();
            $product->update(['is_active' => $isActive]);

            return $product;
        }, 3);
    }

    public function categories(): array
    {
        return Category::query()
            ->withCount('products')
            ->orderBy('name')
            ->get()
            ->map(fn (Category $category): array => [
                'id' => $category->id,
                'name' => $category->name,
                'products' => $category->products_count,
            ])
            ->all();
    }

    public function createCategory(string $name): array
    {
        $category = DB::transaction(fn (): Category => Category::create([
            'name' => $name,
            'slug' => $this->uniqueCategorySlug($name),
        ]), 3);

        return ['id' => $category->id, 'name' => $category->name, 'products' => 0];
    }

    public function renameCategory(int $id, string $name): array
    {
        return DB::transaction(function () use ($id, $name): array {
            $category = Category::whereKey($id)->lockForUpdate()->firstOrFail();
            $category->update(['name' => $name]);

            return ['id' => $category->id, 'name' => $category->name, 'products' => $category->products()->count()];
        }, 3);
    }

    public function deleteCategory(int $id): void
    {
        DB::transaction(function () use ($id): void {
            $category = Category::whereKey($id)->lockForUpdate()->firstOrFail();
            $products = $category->products()->count();
            if ($products > 0) {
                throw new OwnerActionException("{$category->name} masih dipakai {$products} produk. Pindahkan produknya ke kategori lain dulu.");
            }

            $category->delete();
        }, 3);
    }

    private function saveVariants(User $owner, Product $product, array $variants): void
    {
        $existing = $product->variants()->lockForUpdate()->get()->keyBy('id');
        $submittedIds = [];

        foreach ($variants as $variantData) {
            $brand = $this->brand(trim((string) ($variantData['brand'] ?? '')));
            $unit = $this->unit(trim((string) $variantData['unit']));
            $variantName = trim((string) ($variantData['variant_name'] ?? ''));
            $variantId = $variantData['id'] ?? null;

            $variant = null;
            if ($variantId !== null && $variantId !== '') {
                $variant = $existing->get((int) $variantId);
                if ($variant === null) {
                    throw new OwnerActionException('Ada varian yang bukan milik produk ini. Muat ulang lalu coba lagi.');
                }
            } else {
                $variant = $existing->first(fn (ProductVariant $item): bool => $item->brand_id === $brand->id && $item->variant_name === $variantName);
            }

            $collision = $existing->first(fn (ProductVariant $item): bool => $item->brand_id === $brand->id
                && $item->variant_name === $variantName
                && ($variant === null || $item->id !== $variant->id));
            if ($collision !== null) {
                throw new OwnerActionException('Merek dan nama varian ini sudah ada.');
            }

            $isNew = $variant === null;
            $variant ??= new ProductVariant(['product_id' => $product->id]);
            $variant->fill([
                'brand_id' => $brand->id,
                'unit_id' => $unit->id,
                'variant_name' => $variantName,
                'color_code' => $variantData['color_code'] ?? null,
                'color_hex' => isset($variantData['color_hex']) && $variantData['color_hex'] !== null ? strtoupper($variantData['color_hex']) : null,
                'price' => (int) $variantData['price'],
                'min_stock' => (int) $variantData['min_stock'],
                'calculator_basis' => $variantData['calculator_basis'] ?? null,
                'capacity_per_unit' => $variantData['capacity_per_unit'] ?? null,
                'waste_percent' => (int) ($variantData['waste_percent'] ?? 0),
                'is_active' => (bool) $variantData['is_active'],
            ])->save();

            $submittedIds[] = $variant->id;
            $existing->put($variant->id, $variant);

            $initialStock = (int) ($variantData['initial_stock'] ?? 0);
            if (($isNew || ($variantId === null || $variantId === '')) && $initialStock > 0) {
                $variant->stockMovements()->create([
                    'type' => 'stock_in',
                    'quantity' => $initialStock,
                    'created_by' => $owner->id,
                    'note' => 'Stok awal',
                ]);
            }
        }

        $product->variants()
            ->whereNotIn('id', $submittedIds)
            ->update(['is_active' => false]);
    }

    private function saveImages(Product $product, array $data, array $storedPaths): array
    {
        $existing = $product->images()->lockForUpdate()->get()->keyBy('id');
        $keptIds = array_map('intval', $data['image_ids'] ?? []);

        foreach ($keptIds as $imageId) {
            if (! $existing->has($imageId)) {
                throw new OwnerActionException('Ada foto yang bukan milik produk ini. Muat ulang lalu coba lagi.');
            }
        }

        $removed = $existing->except($keptIds);
        $removedPaths = $removed->pluck('path')->all();
        $product->images()->whereIn('id', $removed->keys())->delete();

        $order = $data['image_order'] ?? null;
        $final = [];
        if (is_array($order) && $order !== []) {
            foreach ($order as $token) {
                if (str_starts_with((string) $token, 'new:')) {
                    $index = (int) substr((string) $token, 4);
                    if (isset($storedPaths[$index])) {
                        $final[] = ['path' => $storedPaths[$index]];
                    }
                } elseif (in_array((int) $token, $keptIds, true)) {
                    $final[] = ['id' => (int) $token];
                }
            }
        }
        foreach ($keptIds as $imageId) {
            if (! collect($final)->contains(fn (array $item): bool => ($item['id'] ?? null) === $imageId)) {
                $final[] = ['id' => $imageId];
            }
        }
        foreach ($storedPaths as $path) {
            if (! collect($final)->contains(fn (array $item): bool => ($item['path'] ?? null) === $path)) {
                $final[] = ['path' => $path];
            }
        }

        foreach ($keptIds as $index => $imageId) {
            $product->images()->whereKey($imageId)->update(['sort_order' => 100 + $index]);
        }
        foreach ($final as $index => $item) {
            if (isset($item['id'])) {
                $product->images()->whereKey($item['id'])->update(['sort_order' => $index]);
            } else {
                $product->images()->create(['path' => $item['path'], 'sort_order' => $index]);
            }
        }

        return $removedPaths;
    }

    private function storePhoto(UploadedFile $photo): string
    {
        try {
            return $this->imageService->store($photo->getRealPath(), Str::random(32));
        } catch (RuntimeException) {
            throw new OwnerActionException('Foto tidak bisa dibaca. Pakai JPG, PNG, atau WebP lain.');
        }
    }

    private function deleteImageFiles(array $paths): void
    {
        foreach ($paths as $path) {
            Storage::disk(ProductImageService::DISK)->delete(["{$path}.avif", "{$path}.webp", "{$path}.jpg"]);
        }
    }

    private function brand(string $name): Brand
    {
        $name = $name === '' ? Brand::NONE : $name;

        try {
            return Brand::firstOrCreate(['name' => $name]);
        } catch (QueryException) {
            return Brand::where('name', $name)->firstOrFail();
        }
    }

    private function unit(string $name): Unit
    {
        try {
            return Unit::firstOrCreate(['name' => $name]);
        } catch (QueryException) {
            return Unit::where('name', $name)->firstOrFail();
        }
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'produk';
        $slug = $base;
        $suffix = 2;
        while (Product::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }

    private function uniqueCategorySlug(string $name): string
    {
        $base = Str::slug($name) ?: 'kategori';
        $slug = $base;
        $suffix = 2;
        while (Category::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
