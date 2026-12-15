<?php

namespace App\Services;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class CatalogService
{
    public function categories(): array
    {
        return Category::orderBy('id')->get(['id', 'name', 'slug'])->toArray();
    }

    public function findCategoryBySlug(string $slug): ?array
    {
        return Category::where('slug', $slug)->first(['id', 'name', 'slug'])?->toArray();
    }

    public function cards(): array
    {
        return $this->sellable()->orderBy('id')->get()->map($this->toCard(...))->all();
    }

    public function browse(string $search, ?array $category, string $sort): array
    {
        $cards = $this->sellable()
            ->when($category !== null, fn (Builder $query) => $query->where('category_id', $category['id']))
            ->when($search !== '', fn (Builder $query) => $this->search($query, $search))
            ->orderBy('id')
            ->get()
            ->map($this->toCard(...));

        $sorted = match ($sort) {
            'termurah' => $cards->sortBy('min_price'),
            'termahal' => $cards->sortByDesc('max_price'),
            'akez' => $cards->sortBy('name'),
            'zkea' => $cards->sortByDesc('name'),
            'stok' => $cards->sortByDesc('total_stock'),
            default => $cards,
        };

        return $sorted->values()->all();
    }

    public function findActiveBySlug(string $slug): ?array
    {
        $product = $this->sellable()->where('slug', $slug)->first();

        return $product === null ? null : $this->toCard($product) + [
            'variants' => $product->variants->map($this->toVariant(...))->all(),
            'calculable' => $product->variants->contains(fn (ProductVariant $variant): bool => $variant->calculator_basis !== null),
        ];
    }

    public function suggest(string $search, int $limit = 6): array
    {
        return $this->search($this->sellable(), $search)
            ->orderByRaw("name like ? escape '!' desc", [$this->likePattern($search)])
            ->orderBy('name')
            ->limit($limit)
            ->get()
            ->map(fn (Product $product): array => [
                'name' => $product->name,
                'category' => $product->category->name,
                'url' => route('catalog.show', $product->slug),
                'image' => $product->images->first()?->url,
                'price' => $product->variants->first()->price,
                'unit' => $product->variants->first()->unit->name,
            ])
            ->all();
    }

    public function relatedTo(array $product, int $limit = 4): array
    {
        return $this->sellable()
            ->whereKeyNot($product['id'])
            ->orderByRaw('category_id = ? desc', [$product['category_id']])
            ->orderBy('id')
            ->limit($limit)
            ->get()
            ->map($this->toCard(...))
            ->all();
    }

    public function calculatorMaterials(): array
    {
        return $this->sellable()
            ->whereHas('variants', fn (Builder $query) => $query->where('is_active', true)->whereNotNull('calculator_basis'))
            ->orderBy('category_id')
            ->orderBy('id')
            ->get()
            ->map($this->toMaterial(...))
            ->all();
    }

    public function stats(): array
    {
        $products = $this->sellable()->get();
        $variants = $products->flatMap->variants;

        return [
            'brands' => $variants->pluck('brand.name')->reject(fn (string $name): bool => $name === Brand::NONE)->unique()->count(),
            'products' => $products->count(),
            'categories' => $products->pluck('category_id')->unique()->count(),
            'variants' => $variants->count(),
        ];
    }

    private function sellable(): Builder
    {
        $activeVariants = fn ($query) => $query->where('is_active', true);

        return Product::query()
            ->where('is_active', true)
            ->whereHas('variants', $activeVariants)
            ->with([
                'category:id,name,slug',
                'images' => fn ($query) => $query->orderBy('sort_order'),
                'variants' => fn ($query) => $activeVariants($query)
                    ->with(['brand:id,name', 'unit:id,name'])
                    ->withStock()
                    ->orderBy('price')
                    ->orderBy('id'),
            ]);
    }

    private function search(Builder $query, string $search): Builder
    {
        $like = $this->likePattern($search);

        return $query->where(fn (Builder $inner) => $inner
            ->whereRaw("name like ? escape '!'", [$like])
            ->orWhereRaw("description like ? escape '!'", [$like])
            ->orWhereHas('category', fn (Builder $category) => $category->whereRaw("name like ? escape '!'", [$like]))
            ->orWhereHas('variants', fn (Builder $variant) => $variant
                ->where('is_active', true)
                ->where(fn (Builder $match) => $match
                    ->whereRaw("variant_name like ? escape '!'", [$like])
                    ->orWhereHas('brand', fn (Builder $brand) => $brand->whereRaw("name like ? escape '!'", [$like])))));
    }

    private function likePattern(string $search): string
    {
        return '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';
    }

    private function toCard(Product $product): array
    {
        $variants = $product->variants;
        $cheapest = $variants->first();

        return [
            'id' => $product->id,
            'slug' => $product->slug,
            'name' => $product->name,
            'description' => (string) $product->description,
            'image' => $product->images->first()?->url,
            'category_id' => $product->category_id,
            'category' => $product->category->only(['name', 'slug']),
            'unit' => $cheapest->unit->name,
            'price' => $cheapest->price,
            'min_price' => $cheapest->price,
            'max_price' => $variants->max('price'),
            'total_stock' => $this->stockOf($variants),
            'variant_count' => $variants->count(),
        ];
    }

    private function toVariant(ProductVariant $variant): array
    {
        return [
            'id' => $variant->id,
            'brand' => $variant->brandName(),
            'name' => $variant->variant_name,
            'label' => $variant->label(),
            'price' => $variant->price,
            'stock' => $variant->availableStock(),
            'min_stock' => $variant->min_stock,
            'unit' => $variant->unit->name,
            'color' => $variant->color_hex === null ? null : ['hex' => $variant->color_hex, 'code' => $variant->color_code],
        ];
    }

    private function toMaterial(Product $product): array
    {
        $variants = $product->variants->whereNotNull('calculator_basis')->values();

        return [
            'name' => $product->name,
            'category' => $product->category->name,
            'url' => route('catalog.show', $product->slug),
            'slug' => $product->slug,
            'basis' => $variants->first()->calculator_basis,
            'variants' => $variants->map(fn (ProductVariant $variant): array => $this->toVariant($variant) + [
                'capacity' => (float) $variant->capacity_per_unit,
                'waste_percent' => $variant->waste_percent,
            ])->all(),
        ];
    }

    private function stockOf(Collection $variants): int
    {
        return $variants->sum(fn (ProductVariant $variant): int => $variant->availableStock());
    }
}
