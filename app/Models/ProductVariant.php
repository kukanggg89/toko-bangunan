<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['product_id', 'brand_id', 'unit_id', 'variant_name', 'color_code', 'color_hex', 'price', 'min_stock', 'calculator_basis', 'capacity_per_unit', 'waste_percent', 'is_active'])]
class ProductVariant extends Model
{
    protected function casts(): array
    {
        return [
            'capacity_per_unit' => 'decimal:3',
            'is_active' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function scopeWithStock(Builder $query): Builder
    {
        return $query->withSum('stockMovements as stock', 'quantity');
    }

    public function scopeSellable(Builder $query): Builder
    {
        return $query->where('product_variants.is_active', true)->whereRelation('product', 'is_active', true);
    }

    public function isSellable(): bool
    {
        return $this->is_active && $this->product->is_active;
    }

    public function availableStock(): int
    {
        return max(0, (int) $this->stock);
    }

    public function brandName(): ?string
    {
        return $this->brand->name === Brand::NONE ? null : $this->brand->name;
    }

    public function label(): string
    {
        return implode(' / ', array_filter([$this->brandName(), $this->variant_name]));
    }
}
