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
        ]);
    }

    public function privacy(): View
    {
        return view('store.privacy');
    }

    public function ownerPlaceholder(): View|RedirectResponse
    {
        if (! $this->authService->currentUser()?->isOwner()) {
            return redirect()->route('login')->with('info', 'Masuk menggunakan akun pemilik toko untuk mengakses halaman owner.');
        }

        return view('store.owner-placeholder');
    }
}
