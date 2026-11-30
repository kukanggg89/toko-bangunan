<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['max_distance_km', 'fee', 'estimated_days'])]
class ShippingRate extends Model
{
    protected function casts(): array
    {
        return [
            'max_distance_km' => 'decimal:2',
        ];
    }
}
