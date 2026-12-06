<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Support\OwnerDemoData;
use Carbon\CarbonImmutable;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $now = CarbonImmutable::now();

        return view('owner.dashboard', [
            'month' => OwnerDemoData::monthSummary($now),
            'queue' => OwnerDemoData::actionQueue($now),
            'lowStock' => OwnerDemoData::lowStock($now),
            'salesSeries' => OwnerDemoData::salesSeries($now),
        ]);
    }
}
