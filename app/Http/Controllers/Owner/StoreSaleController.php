<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Support\OwnerDemoData;
use Carbon\CarbonImmutable;
use Illuminate\View\View;

class StoreSaleController extends Controller
{
    public function index(): View
    {
        return view('owner.store-sales.index', ['sales' => OwnerDemoData::storeSales(CarbonImmutable::now())]);
    }

    public function create(): View
    {
        $now = CarbonImmutable::now();
        $todayCount = collect(OwnerDemoData::storeSales($now))->filter(fn (array $sale) => str_starts_with($sale['created_at'], $now->toDateString()))->count();

        return view('owner.store-sales.create', [
            'variants' => array_map(fn (array $variant) => array_intersect_key($variant, array_flip(['id', 'name', 'unit', 'price', 'stock', 'image'])), OwnerDemoData::sellableVariants()),
            'nextNumber' => 'TB-T-'.$now->format('Ymd').'-'.str_pad((string) ($todayCount + 1), 4, '0', STR_PAD_LEFT),
        ]);
    }

    public function show(string $number): View
    {
        $sale = OwnerDemoData::findStoreSale(CarbonImmutable::now(), $number) ?? abort(404);

        return view('owner.store-sales.show', ['sale' => $sale]);
    }
}
