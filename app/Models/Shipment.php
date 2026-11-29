<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['order_id', 'driver_name', 'vehicle_note', 'estimated_arrival', 'note'])]
class Shipment extends Model
{
    protected function casts(): array
    {
        return [
            'estimated_arrival' => 'date',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
