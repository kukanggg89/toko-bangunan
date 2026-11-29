<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['order_number', 'user_id', 'fulfillment_method', 'recipient_name', 'recipient_phone', 'shipping_address', 'shipping_latitude', 'shipping_longitude', 'shipping_distance_km', 'shipping_fee', 'note', 'payment_due_at', 'pickup_date', 'estimated_arrival'])]
class Order extends Model
{
    protected function casts(): array
    {
        return [
            'shipping_latitude' => 'decimal:6',
            'shipping_longitude' => 'decimal:6',
            'shipping_distance_km' => 'decimal:2',
            'payment_due_at' => 'datetime',
            'pickup_date' => 'date',
            'estimated_arrival' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(OrderStatusLog::class);
    }

    public function latestStatus(): HasOne
    {
        return $this->hasOne(OrderStatusLog::class)->latestOfMany();
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function scopeInStatus(Builder $query, OrderStatus $status): Builder
    {
        return $query->whereRelation('latestStatus', 'status', $status->value);
    }

    public function isPickup(): bool
    {
        return $this->fulfillment_method === 'pickup';
    }

    public function isPaymentOverdue(): bool
    {
        return $this->payment_due_at->isPast();
    }

    protected function status(): Attribute
    {
        return Attribute::get(fn (): OrderStatus => $this->latestStatus->status);
    }

    protected function subtotal(): Attribute
    {
        return Attribute::get(fn (): int => $this->items->sum(fn (OrderItem $item): int => $item->subtotal));
    }

    protected function total(): Attribute
    {
        return Attribute::get(fn (): int => $this->subtotal + $this->shipping_fee);
    }
}
