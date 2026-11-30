<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name'])]
class Brand extends Model
{
    public const NONE = 'Tanpa Merek';

    public function productVariants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }
}
