<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Support\OwnerDemoData;
use Carbon\CarbonImmutable;
use Illuminate\View\View;

class StockController extends Controller
{
    public function __invoke(): View
    {
        $now = CarbonImmutable::now();

        return view('owner.stock.index', [
            'variants' => OwnerDemoData::stockLevels($now),
            'movements' => OwnerDemoData::stockMovements($now),
        ]);
    }
}
