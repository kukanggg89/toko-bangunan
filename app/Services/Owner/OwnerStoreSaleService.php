<?php

namespace App\Services\Owner;

use App\Exceptions\OwnerActionException;
use App\Models\ProductVariant;
use App\Models\StoreSale;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class OwnerStoreSaleService
{
    public function list(array $filters): array
    {
        $sales = $this->baseQuery($filters)
            ->when(($filters['sort'] ?? 'created_at') === 'total',
                fn (Builder $query) => $query->orderBy('items_total', $filters['dir'] ?? 'desc'),
                fn (Builder $query) => $query->orderBy('store_sales.created_at', $filters['dir'] ?? 'desc'))
            ->orderByDesc('store_sales.id')
            ->paginate(15)
            ->withQueryString();

        $sales->through(fn (StoreSale $sale): array => [
            'number' => $sale->sale_number,
            'created_at' => $sale->created_at->toIso8601String(),
            'total' => (int) $sale->items_total,
            'method' => $sale->payment_method,
            'buyer_name' => $sale->customer_name,
            'cancelled' => $sale->cancelled_at !== null,
        ]);

        return ['sales' => $sales, 'totals' => $this->totals($filters)];
    }

    public function detail(string $number): array
    {
        $sale = StoreSale::query()
            ->where('sale_number', $number)
            ->with(['creator', 'items.productVariant.product.images' => fn ($query) => $query->orderBy('sort_order')])
            ->firstOrFail();

        return OwnerPresenter::saleDetail($sale);
    }

    public function sellableVariants(): array
    {
        return ProductVariant::query()
            ->sellable()
            ->withStock()
            ->with(['product.images' => fn ($query) => $query->orderBy('sort_order'), 'brand', 'unit'])
            ->orderBy('product_id')
            ->orderBy('id')
            ->get()
            ->map(fn (ProductVariant $variant): array => [
                'id' => $variant->id,
                'name' => OwnerPresenter::variantName($variant),
                'unit' => $variant->unit->name,
                'price' => $variant->price,
                'stock' => max(0, (int) $variant->stock),
                'image' => OwnerPresenter::webImage($variant->product->images->first()?->url),
            ])
            ->all();
    }

    public function nextNumber(): string
    {
        $prefix = 'TB-T-'.CarbonImmutable::now()->format('Ymd').'-';
        $last = StoreSale::where('sale_number', 'like', $prefix.'%')->orderByDesc('sale_number')->value('sale_number');
        $sequence = $last === null ? 1 : ((int) substr($last, strlen($prefix))) + 1;

        return $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }

    public function create(User $owner, array $data): array
    {
        $lock = Cache::lock('store-sale-number', 10);

        try {
            return $lock->block(5, fn (): array => DB::transaction(fn (): array => $this->recordSale($owner, $data), 3));
        } catch (LockTimeoutException) {
            throw new OwnerActionException('Toko sedang memproses nota lain. Coba lagi sebentar.');
        }
    }

    public function cancel(User $owner, string $number, string $reason): void
    {
        DB::transaction(function () use ($number, $reason): void {
            $sale = StoreSale::where('sale_number', $number)->lockForUpdate()->firstOrFail();
            if ($sale->cancelled_at !== null) {
                throw new OwnerActionException('Nota ini sudah dibatalkan.');
            }

            $sale->update(['cancelled_at' => now(), 'cancel_reason' => $reason]);

            foreach ($sale->items()->selectRaw('product_variant_id, sum(quantity) as quantity')->groupBy('product_variant_id')->get() as $item) {
                $sale->stockMovements()->create([
                    'product_variant_id' => $item->product_variant_id,
                    'type' => 'cancellation',
                    'quantity' => (int) $item->quantity,
                    'note' => $reason,
                ]);
            }
        }, 3);
    }

    private function recordSale(User $owner, array $data): array
    {
        $items = collect($data['items'])->sortBy('variant_id')->values();
        $variants = ProductVariant::query()
            ->sellable()
            ->with(['product', 'brand', 'unit'])
            ->whereIn('id', $items->pluck('variant_id'))
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($items as $item) {
            $variant = $variants->get((int) $item['variant_id']);
            if ($variant === null) {
                throw new OwnerActionException('Ada barang yang tidak dijual lagi. Muat ulang lalu coba lagi.');
            }
            $stock = (int) $variant->stockMovements()->sum('quantity');
            if ((int) $item['quantity'] > $stock) {
                throw new OwnerActionException('Stok '.OwnerPresenter::variantName($variant)." sisa {$stock} {$variant->unit->name}.");
            }
        }

        $sale = StoreSale::create([
            'sale_number' => $this->nextNumber(),
            'payment_method' => $data['payment_method'],
            'customer_name' => $data['customer_name'] ?? null,
            'customer_phone' => $data['customer_phone'] ?? null,
            'note' => $data['note'] ?? null,
            'created_by' => $owner->id,
        ]);

        $total = 0;
        $itemCount = 0;
        foreach ($items as $item) {
            $variant = $variants->get((int) $item['variant_id']);
            $quantity = (int) $item['quantity'];
            $sale->items()->create([
                'product_variant_id' => $variant->id,
                'product_name' => $variant->product->name,
                'variant_label' => $variant->label() ?: null,
                'unit_name' => $variant->unit->name,
                'price' => $variant->price,
                'quantity' => $quantity,
            ]);
            $sale->stockMovements()->create([
                'product_variant_id' => $variant->id,
                'type' => 'store_sale',
                'quantity' => -$quantity,
                'note' => $sale->sale_number,
            ]);
            $total += $variant->price * $quantity;
            $itemCount += $quantity;
        }

        return [
            'number' => $sale->sale_number,
            'total' => $total,
            'method' => $sale->payment_method,
            'items' => $itemCount,
            'next_number' => $this->nextNumber(),
        ];
    }

    private function baseQuery(array $filters): Builder
    {
        return StoreSale::query()
            ->select('store_sales.*')
            ->selectSub(
                DB::table('store_sale_items')->selectRaw('coalesce(sum(price * quantity), 0)')->whereColumn('store_sale_items.store_sale_id', 'store_sales.id'),
                'items_total',
            )
            ->when($filters['q'] ?? null, function (Builder $query, string $search): void {
                $like = OwnerPresenter::like($search);
                $query->where(fn (Builder $query) => $query
                    ->whereRaw("store_sales.sale_number like ? escape '!'", [$like])
                    ->orWhereRaw("store_sales.customer_name like ? escape '!'", [$like])
                    ->orWhereRaw("store_sales.customer_phone like ? escape '!'", [$like]));
            })
            ->when($filters['method'] ?? null, fn (Builder $query, string $method) => $query->where('store_sales.payment_method', $method))
            ->when($filters['from'] ?? null, fn (Builder $query, string $from) => $query->where('store_sales.created_at', '>=', CarbonImmutable::parse($from)->startOfDay()))
            ->when($filters['to'] ?? null, fn (Builder $query, string $to) => $query->where('store_sales.created_at', '<=', CarbonImmutable::parse($to)->endOfDay()));
    }

    private function totals(array $filters): array
    {
        $ids = $this->baseQuery($filters)->pluck('store_sales.id');
        $rows = DB::table('store_sales')
            ->join('store_sale_items', 'store_sale_items.store_sale_id', '=', 'store_sales.id')
            ->whereIn('store_sales.id', $ids)
            ->whereNull('store_sales.cancelled_at')
            ->groupBy('store_sales.payment_method')
            ->selectRaw('store_sales.payment_method, count(distinct store_sales.id) as notes, coalesce(sum(store_sale_items.price * store_sale_items.quantity), 0) as total')
            ->get()
            ->keyBy('payment_method');

        $cash = $rows->get('cash');
        $transfer = $rows->get('transfer');

        return [
            'all' => (int) ($cash->total ?? 0) + (int) ($transfer->total ?? 0),
            'cash' => (int) ($cash->total ?? 0),
            'transfer' => (int) ($transfer->total ?? 0),
            'count' => (int) ($cash->notes ?? 0) + (int) ($transfer->notes ?? 0),
        ];
    }
}
