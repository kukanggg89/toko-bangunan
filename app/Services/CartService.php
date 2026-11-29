<?php

namespace App\Services;

use App\Models\CartItem;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class CartService
{
    public function summaryFor(int $userId): array
    {
        $lines = $this->itemsQuery($userId)->get()->map($this->toLine(...));
        $sellable = $lines->where('unavailable', false);

        return [
            'items' => $lines->all(),
            'subtotal' => $sellable->sum('subtotal'),
            'hasStockIssue' => $sellable->contains('exceeds', true),
            'hasSellable' => $sellable->isNotEmpty(),
        ];
    }

    public function countFor(int $userId): int
    {
        return (int) CartItem::where('user_id', $userId)
            ->whereHas('productVariant', fn (Builder $variant) => $variant->sellable())
            ->sum('quantity');
    }

    public function itemsFor(int $userId): array
    {
        return $this->itemsQuery($userId)
            ->get()
            ->filter(fn (CartItem $item): bool => $item->productVariant->isSellable())
            ->map(fn (CartItem $item): array => ['product_id' => $item->product_variant_id, 'quantity' => $item->quantity])
            ->values()
            ->all();
    }

    public function add(int $userId, int $variantId, int $quantity): array
    {
        $variant = ProductVariant::sellable()->withStock()->with(['product', 'unit'])->find($variantId);
        if ($variant === null) {
            return ['error' => 'Produk tidak ditemukan atau sedang nonaktif.'];
        }

        $stock = $variant->availableStock();
        if ($stock < 1) {
            return ['error' => 'Stok '.$variant->product->name.' sedang habis.'];
        }

        return DB::transaction(function () use ($userId, $variant, $quantity, $stock): array {
            $item = CartItem::where('user_id', $userId)->where('product_variant_id', $variant->id)->lockForUpdate()->first();
            $desired = ($item?->quantity ?? 0) + $quantity;

            if ($desired > $stock) {
                return ['error' => "Jumlah melebihi stok tersedia ({$stock} {$variant->unit->name})."];
            }

            CartItem::updateOrCreate(
                ['user_id' => $userId, 'product_variant_id' => $variant->id],
                ['quantity' => $desired, 'edited_via_share' => false],
            );

            return ['cart_count' => $this->countFor($userId)];
        });
    }

    public function updateQuantity(int $userId, int $cartItemId, int $quantity): array
    {
        $item = $this->itemsQuery($userId)->find($cartItemId);
        if ($item === null) {
            return ['error' => 'Item keranjang tidak ditemukan.'];
        }

        $variant = $item->productVariant;
        if (! $variant->isSellable()) {
            return ['error' => 'Produk sudah tidak tersedia.'];
        }

        if ($quantity > $variant->availableStock()) {
            return ['error' => "Stok hanya tersisa {$variant->availableStock()} {$variant->unit->name}."];
        }

        $item->update(['quantity' => $quantity, 'edited_via_share' => false]);

        return [
            'ok' => true,
            'quantity' => $quantity,
            'line_subtotal' => $variant->price * $quantity,
            'subtotal' => $this->summaryFor($userId)['subtotal'],
            'cart_count' => $this->countFor($userId),
        ];
    }

    public function remove(int $userId, int $cartItemId): ?array
    {
        $item = CartItem::where('user_id', $userId)->find($cartItemId);
        if ($item === null) {
            return null;
        }

        $item->delete();

        return ['variant_id' => $item->product_variant_id, 'quantity' => $item->quantity];
    }

    private function itemsQuery(int $userId): Builder
    {
        return CartItem::where('user_id', $userId)
            ->with(['productVariant' => fn ($query) => $query->withStock()->with([
                'brand:id,name',
                'unit:id,name',
                'product:id,name,slug,is_active',
                'product.images' => fn ($images) => $images->orderBy('sort_order'),
            ])])
            ->orderBy('id');
    }

    private function toLine(CartItem $item): array
    {
        $variant = $item->productVariant;
        $product = $variant->product;
        $sellable = $variant->isSellable();
        $available = $sellable ? $variant->availableStock() : 0;

        return [
            'id' => $item->id,
            'quantity' => $item->quantity,
            'product' => [
                'name' => $product->name,
                'label' => $variant->label(),
                'url' => route('catalog.show', ['slug' => $product->slug, 'varian' => $variant->id]),
                'image' => $product->images->first()?->path,
                'price' => $variant->price,
                'unit' => $variant->unit->name,
            ],
            'available' => $available,
            'unavailable' => ! $sellable,
            'exceeds' => $sellable && $item->quantity > $available,
            'subtotal' => $sellable ? $variant->price * $item->quantity : 0,
        ];
    }
}
