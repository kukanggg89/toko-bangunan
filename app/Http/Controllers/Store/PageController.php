<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Services\AuthService;
use App\Services\FulfillmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PageController extends Controller
{
    public function __construct(
        private FulfillmentService $fulfillment,
        private AuthService $authService,
    ) {}

    public function contact(): View
    {
        return view('store.contact', [
            'rates' => $this->fulfillment->isDeliveryOpen() ? $this->fulfillment->rates() : [],
            'storePoint' => $this->fulfillment->storePoint(),
            'directionsUrl' => $this->fulfillment->directionsUrl(),
        ]);
    }

    public function privacy(): View
    {
        return view('store.privacy');
    }

    public function ownerPlaceholder(): View|RedirectResponse
    {
        if (! $this->authService->currentUser()?->isOwner()) {
            return redirect()->route('login')->with('info', 'Masuk dengan akun pemilik toko.');
        }

        return view('store.owner-placeholder');
    }
}
