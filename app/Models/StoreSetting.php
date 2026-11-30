<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'value'])]
class StoreSetting extends Model
{
    public static function values(): array
    {
        return once(fn (): array => static::pluck('value', 'name')->all());
    }
}
