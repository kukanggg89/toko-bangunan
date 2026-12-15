<?php

namespace App\Services\Owner;

use App\Exceptions\OwnerActionException;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OwnerStockService
{
    private const STOCK_SQL = '(select coalesce(sum(quantity), 0) from stock_movements where stock_movements.product_variant_id = product_variants.id)';

    public function list(array $filters): array
    {
        $matching = fn ($query) => $this->filterVariants($query, $filters);

        $products = Product::query()
            ->whereHas('variants', $matching)
            ->withMin(['variants as urgency' => $matching], DB::raw(self::STOCK_SQL.' - product_variants.min_stock'))
            ->with([
                'category',
                'images' => fn ($query) => $query->orderBy('sort_order'),
                'variants' => fn ($query) => $matching($query->withStock()->with(['product', 'brand', 'unit'])->orderByRaw(self::STOCK_SQL.' - product_variants.min_stock')->orderBy('id')),
            ])
            ->orderBy('urgency')
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString();

        $variantIds = $products->getCollection()->flatMap(fn (Product $product) => $product->variants->pluck('id'))->all();
        $sold = $this->soldLast30Days($variantIds);
        $rows = $products->through(fn (Product $product): array => [
            'id' => $product->id,
            'name' => $product->name,
            'image' => OwnerPresenter::webImage($product->images->first()?->url),
            'category' => $product->category->name,
            'sellable' => $product->is_active,
            'variants' => $product->variants->map(fn (ProductVariant $variant): array => $this->variantRow($variant, $product, $sold))->all(),
        ]);

        return ['products' => $rows, 'movements' => $this->movements($variantIds)];
    }

    private function filterVariants($query, array $filters)
    {
        return $query
            ->when($filters['q'] ?? null, function (Builder $query, string $search): void {
                foreach (OwnerPresenter::likeWords($search) as $like) {
                    $query->where(function (Builder $query) use ($like): void {
                        $query->whereHas('product', fn (Builder $product) => $product->whereRaw("name like ? escape '!'", [$like]))
                            ->orWhereHas('product.category', fn (Builder $category) => $category->whereRaw("name like ? escape '!'", [$like]))
                            ->orWhereHas('brand', fn (Builder $brand) => $brand->whereRaw("name like ? escape '!'", [$like]))
                            ->orWhereRaw("product_variants.variant_name like ? escape '!'", [$like]);
                    });
                }
            })
            ->when(($filters['filter'] ?? null) === 'low', fn (Builder $query) => $query->whereRaw(self::STOCK_SQL.' <= product_variants.min_stock'))
            ->when(($filters['filter'] ?? null) === 'out', fn (Builder $query) => $query->whereRaw(self::STOCK_SQL.' <= 0'));
    }

    private function variantRow(ProductVariant $variant, Product $product, array $sold): array
    {
        $stock = (int) $variant->stock;
        $perDay = ($sold[$variant->id] ?? 0) / 30;

        return [
            'id' => $variant->id,
            'name' => OwnerPresenter::variantName($variant),
            'label' => Str::after(OwnerPresenter::variantName($variant), $product->name.' '),
            'unit' => $variant->unit->name,
            'stock' => $stock,
            'min_stock' => $variant->min_stock,
            'sellable' => $variant->is_active && $product->is_active,
            'days_left' => $perDay > 0 ? (int) floor(max(0, $stock) / $perDay) : null,
        ];
    }

    public function pickerVariants(): array
    {
        return ProductVariant::query()
            ->withStock()
            ->with(['product.category', 'brand', 'unit'])
            ->orderBy('product_id')
            ->orderBy('id')
            ->get()
            ->map(fn (ProductVariant $variant): array => [
                'id' => $variant->id,
                'name' => OwnerPresenter::variantName($variant),
                'category' => $variant->product->category->name,
                'unit' => $variant->unit->name,
                'stock' => (int) $variant->stock,
            ])
            ->all();
    }

    public function stockIn(User $owner, int $variantId, int $quantity, ?string $note): array
    {
        return DB::transaction(function () use ($owner, $variantId, $quantity, $note): array {
            $variant = ProductVariant::whereKey($variantId)->lockForUpdate()->firstOrFail();
            $movement = $variant->stockMovements()->create([
                'type' => 'stock_in',
                'quantity' => $quantity,
                'created_by' => $owner->id,
                'note' => $note !== null && trim($note) !== '' ? trim($note) : 'Barang masuk',
            ]);

            return $this->result($variant, $movement);
        }, 3);
    }

    public function adjust(User $owner, int $variantId, int $countedQuantity, string $reason): array
    {
        return DB::transaction(function () use ($owner, $variantId, $countedQuantity, $reason): array {
            $variant = ProductVariant::whereKey($variantId)->lockForUpdate()->firstOrFail();
            $current = (int) $variant->stockMovements()->sum('quantity');
            $difference = $countedQuantity - $current;
            if ($difference === 0) {
                throw new OwnerActionException('Jumlahnya sama dengan stok sekarang.');
            }

            $movement = $variant->stockMovements()->create([
                'type' => 'adjustment',
                'quantity' => $difference,
                'created_by' => $owner->id,
                'note' => $reason,
            ]);

            return $this->result($variant, $movement);
        }, 3);
    }

    private function result(ProductVariant $variant, StockMovement $movement): array
    {
        $variant->load(['product', 'brand', 'unit']);

        return [
            'variant_id' => $variant->id,
            'name' => OwnerPresenter::variantName($variant),
            'unit' => $variant->unit->name,
            'stock' => (int) $variant->stockMovements()->sum('quantity'),
            'movement' => [
                'type' => OwnerPresenter::movementLabel($movement->type),
                'quantity' => $movement->quantity,
                'at' => $movement->created_at->toIso8601String(),
                'note' => $movement->note,
            ],
        ];
    }

    private function movements(array $variantIds): array
    {
        if ($variantIds === []) {
            return [];
        }

        $movements = [];
        StockMovement::query()
            ->whereIn('product_variant_id', $variantIds)
            ->latest('id')
            ->get()
            ->groupBy('product_variant_id')
            ->each(function ($items, $variantId) use (&$movements): void {
                $movements[$variantId] = $items->take(12)->map(fn (StockMovement $movement): array => [
                    'type' => OwnerPresenter::movementLabel($movement->type),
                    'quantity' => $movement->quantity,
                    'at' => $movement->created_at->toIso8601String(),
                    'note' => $movement->note,
                ])->all();
            });

        return $movements;
    }

    private function soldLast30Days(array $variantIds): array
    {
        if ($variantIds === []) {
            return [];
        }

        $since = CarbonImmutable::now()->subDays(30);
        $paid = ['processing', 'shipped', 'ready_for_pickup', 'completed'];
        $online = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('order_status_logs as latest_logs', 'latest_logs.id', '=', DB::raw('(select max(id) from order_status_logs where order_status_logs.order_id = orders.id)'))
            ->whereIn('latest_logs.status', $paid)
            ->where('orders.created_at', '>=', $since)
            ->whereIn('order_items.product_variant_id', $variantIds)
            ->groupBy('order_items.product_variant_id')
            ->selectRaw('order_items.product_variant_id, sum(order_items.quantity) as quantity')
            ->pluck('quantity', 'product_variant_id');
        $store = DB::table('store_sale_items')
            ->join('store_sales', 'store_sales.id', '=', 'store_sale_items.store_sale_id')
            ->whereNull('store_sales.cancelled_at')
            ->where('store_sales.created_at', '>=', $since)
            ->whereIn('store_sale_items.product_variant_id', $variantIds)
            ->groupBy('store_sale_items.product_variant_id')
            ->selectRaw('store_sale_items.product_variant_id, sum(store_sale_items.quantity) as quantity')
            ->pluck('quantity', 'product_variant_id');

        $result = [];
        foreach ($variantIds as $id) {
            $result[$id] = (int) ($online[$id] ?? 0) + (int) ($store[$id] ?? 0);
        }

        return $result;
    }
}
