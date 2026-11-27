<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Services\AuthService;
use App\Services\CatalogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PageController extends Controller
{
    public function __construct(
        private CatalogService $catalogService,
        private AuthService $authService,
    ) {}

    public function contact(): View
    {
        return view('store.contact', [
            'zones' => $this->catalogService->activeZones(),
        ]);
    }

    public function privacy(): View
    {
        return view('store.privacy');
    }

    public function ownerPlaceholder(): View|RedirectResponse
    {
        if (! $this->authService->isOwner()) {
            return redirect()->route('login')->with('info', 'Masuk menggunakan akun pemilik toko untuk mengakses halaman owner.');
        }

        return view('store.owner-placeholder');
    }
}
