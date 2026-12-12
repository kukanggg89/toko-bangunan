<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Support\OwnerDemoData;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    private const PERIODS = [
        'hari-ini' => ['days' => 1, 'label' => 'Hari ini', 'previous' => 'kemarin', 'chart' => '7d'],
        '7-hari' => ['days' => 7, 'label' => '7 hari', 'previous' => '7 hari sebelumnya', 'chart' => '7d'],
        '30-hari' => ['days' => 30, 'label' => '30 hari', 'previous' => '30 hari sebelumnya', 'chart' => '30d'],
    ];

    public function __invoke(Request $request): View
    {
        $now = CarbonImmutable::now();
        $periodKey = $request->query('periode');
        $periodKey = is_string($periodKey) && array_key_exists($periodKey, self::PERIODS) ? $periodKey : '7-hari';
        $lowStock = OwnerDemoData::lowStock($now);

        return view('owner.dashboard', [
            'now' => $now,
            'ownerName' => OwnerDemoData::OWNER_NAME,
            'periods' => self::PERIODS,
            'periodKey' => $periodKey,
            'period' => self::PERIODS[$periodKey],
            'summary' => OwnerDemoData::periodSummary($now, self::PERIODS[$periodKey]['days']),
            'statusCounts' => OwnerDemoData::statusCounts($now),
            'lowStock' => array_slice($lowStock, 0, 5),
            'lowStockCount' => count($lowStock),
            'buyerCount' => count(OwnerDemoData::buyers($now)),
            'activity' => OwnerDemoData::recentActivity($now, 8),
            'salesSeries' => OwnerDemoData::salesSeries($now),
        ]);
    }
}
