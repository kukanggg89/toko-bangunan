<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Support\OwnerDemoData;
use Carbon\CarbonImmutable;
use Illuminate\View\View;

class BuyerController extends Controller
{
    public function index(): View
    {
        return view('owner.buyers.index', ['buyers' => OwnerDemoData::buyers(CarbonImmutable::now())]);
    }

    public function show(int $id): View
    {
        $now = CarbonImmutable::now();
        $buyer = collect(OwnerDemoData::buyers($now))->firstWhere('id', $id) ?? abort(404);

        return view('owner.buyers.show', [
            'buyer' => $buyer,
            'orders' => collect(OwnerDemoData::orders($now))->where('buyer_email', $buyer['email'])->sortByDesc('created_at')->values()->all(),
        ]);
    }
}
