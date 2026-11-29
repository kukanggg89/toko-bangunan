<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['order_id', 'product_variant_id', 'product_name', 'variant_label', 'unit_name', 'price', 'quantity'])]
class OrderItem extends Model
{
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function productVariant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class);
    }

    public function imagePath(): ?string
    {
        return $this->productVariant->product->images->first()?->path;
    }

    public function productUrl(): string
    {
        return route('catalog.show', ['slug' => $this->productVariant->product->slug, 'varian' => $this->product_variant_id]);
    }

    protected function subtotal(): Attribute
    {
        return Attribute::get(fn (): int => $this->price * $this->quantity);
    }
}
