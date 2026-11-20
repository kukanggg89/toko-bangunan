<?php

namespace App\Http\Controllers\Store;

use App\Data\DemoStore;
use App\Http\Controllers\Controller;
use App\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PageController extends Controller
{
    public function __construct(
        private DemoStore $store,
        private AuthService $auth,
    ) {}

    public function contact(): View
    {
        $data = $this->store->read();
        $activeZones = array_values(array_filter(
            $data['shipping_zones'],
            fn (array $zone): bool => ! empty($zone['is_active']),
        ));

        return view('store.contact', [
            'zones' => $activeZones,
        ]);
    }

    public function privacy(): View
    {
        return view('store.privacy');
    }

    public function ownerPlaceholder(): View|RedirectResponse
    {
        $user = $this->auth->currentUser();
        if ($user === null || $user['role'] !== 'owner') {
            return redirect()->route('login')->with('info', 'Masuk menggunakan akun pemilik toko untuk mengakses halaman owner.');
        }

        return view('store.owner-placeholder');
    }
}
