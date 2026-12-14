<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Services\FulfillmentService;
use Illuminate\View\View;

class PageController extends Controller
{
    public function __construct(private FulfillmentService $fulfillment) {}

    public function contact(): View
    {
        return view('store.pages.contact', [
            'rates' => $this->fulfillment->isDeliveryOpen() ? $this->fulfillment->rates() : [],
            'storePoint' => $this->fulfillment->storePoint(),
            'directionsUrl' => $this->fulfillment->directionsUrl(),
        ]);
    }

    public function privacy(): View
    {
        return view('store.pages.privacy');
    }
}
