<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\StoreSetting;
use App\Services\FulfillmentService;
use App\Support\OwnerDemoData;
use Carbon\CarbonImmutable;
use Illuminate\Http\Response;
use Illuminate\View\View;

class OwnerOrderController extends Controller
{
    public function index(): View
    {
        return view('owner.orders.index', ['orders' => OwnerDemoData::orders(CarbonImmutable::now())]);
    }

    public function show(FulfillmentService $fulfillment, string $number): View
    {
        $now = CarbonImmutable::now();
        $order = OwnerDemoData::findOrder($now, $number) ?? abort(404);
        $dateOptions = OwnerDemoData::openDates($now, 12);
        $deliveryDays = $order['latitude'] === null ? 1 : ($fulfillment->quote($order['latitude'], $order['longitude'])['days'] ?? 1);
        $arrivalIndex = min($deliveryDays, count($dateOptions) - 1);

        return view('owner.orders.show', [
            'order' => $order,
            'context' => ['dateOptions' => $dateOptions, 'defaultArrival' => $dateOptions[$arrivalIndex]['key']],
        ]);
    }

    public function proof(string $number): Response
    {
        $order = OwnerDemoData::findOrder(CarbonImmutable::now(), $number);
        abort_if($order === null || $order['proof'] === null, 404);

        return response()
            ->view('owner.orders.proof', ['order' => $order, 'settings' => StoreSetting::values()])
            ->header('Content-Type', 'image/svg+xml')
            ->header('Cache-Control', 'private, max-age=3600');
    }
}
