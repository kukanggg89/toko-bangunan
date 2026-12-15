<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Owner\Concerns\RespondsToOwnerActions;
use App\Services\Owner\OwnerDashboardService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    use RespondsToOwnerActions;

    private const PERIODS = [
        'hari-ini' => ['days' => 1, 'label' => 'Hari ini', 'previous' => 'kemarin', 'chart' => '7d'],
        '7-hari' => ['days' => 7, 'label' => '7 hari', 'previous' => '7 hari sebelumnya', 'chart' => '7d'],
        '30-hari' => ['days' => 30, 'label' => '30 hari', 'previous' => '30 hari sebelumnya', 'chart' => '30d'],
    ];

    public function __invoke(Request $request, OwnerDashboardService $dashboard): View
    {
        $now = CarbonImmutable::now();
        $periodKey = $request->query('periode');
        $periodKey = is_string($periodKey) && array_key_exists($periodKey, self::PERIODS) ? $periodKey : '7-hari';
        $lowStock = $dashboard->lowStock(5);

        return view('owner.dashboard', [
            'now' => $now,
            'ownerName' => $this->owner($request)->name,
            'periods' => self::PERIODS,
            'periodKey' => $periodKey,
            'period' => self::PERIODS[$periodKey],
            'summary' => $dashboard->summary($now, self::PERIODS[$periodKey]['days']),
            'statusCounts' => $dashboard->statusCounts(),
            'lowStock' => $lowStock['items'],
            'lowStockCount' => $lowStock['count'],
            'buyerCount' => $dashboard->buyerCount(),
            'activity' => $dashboard->recentActivity(8),
            'salesSeries' => $dashboard->salesSeries($now),
        ]);
    }
}
