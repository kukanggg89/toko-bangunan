<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['order_number', 'user_id', 'fulfillment_method', 'recipient_name', 'recipient_phone', 'shipping_address', 'shipping_latitude', 'shipping_longitude', 'shipping_distance_km', 'shipping_fee', 'note', 'payment_due_at', 'pickup_date'])]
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

    public function shipment(): HasOne
    {
        return $this->hasOne(Shipment::class);
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(OrderStatusLog::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }
}
