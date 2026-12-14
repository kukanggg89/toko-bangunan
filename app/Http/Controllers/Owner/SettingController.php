<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Owner\Concerns\RespondsToOwnerActions;
use App\Http\Requests\Owner\ChangePasswordRequest;
use App\Http\Requests\Owner\ClosedDaysRequest;
use App\Http\Requests\Owner\PaymentSettingsRequest;
use App\Http\Requests\Owner\ShippingRatesRequest;
use App\Http\Requests\Owner\StoreIdentityRequest;
use App\Http\Requests\Owner\StorePointRequest;
use App\Services\Owner\OwnerSettingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingController extends Controller
{
    use RespondsToOwnerActions;

    public function index(OwnerSettingService $settings): View
    {
        return view('owner.settings', ['settings' => $settings->settings()]);
    }

    public function identity(StoreIdentityRequest $request, OwnerSettingService $settings): JsonResponse|RedirectResponse
    {
        return $this->ownerAction($request, fn () => $settings->saveIdentity($request->validated()), 'Identitas toko disimpan.');
    }

    public function closedDays(ClosedDaysRequest $request, OwnerSettingService $settings): JsonResponse|RedirectResponse
    {
        return $this->ownerAction($request, fn () => $settings->saveClosedDays($request->validated('closed_days', []) ?: []), 'Hari tutup disimpan.');
    }

    public function storePoint(StorePointRequest $request, OwnerSettingService $settings): JsonResponse|RedirectResponse
    {
        $data = $request->validated();

        return $this->ownerAction($request, fn () => $settings->saveStorePoint(
            isset($data['store_latitude']) ? (float) $data['store_latitude'] : null,
            isset($data['store_longitude']) ? (float) $data['store_longitude'] : null,
        ), 'Titik toko disimpan.');
    }

    public function payment(PaymentSettingsRequest $request, OwnerSettingService $settings): JsonResponse|RedirectResponse
    {
        return $this->ownerAction($request, fn () => $settings->savePayment($request->validated()), 'Data pembayaran disimpan.');
    }

    public function shippingRates(ShippingRatesRequest $request, OwnerSettingService $settings): JsonResponse|RedirectResponse
    {
        return $this->ownerAction($request, fn () => $settings->saveShippingRates($request->validated('rates', []) ?: []), 'Tarif ongkir disimpan.');
    }

    public function password(ChangePasswordRequest $request, OwnerSettingService $settings): JsonResponse|RedirectResponse
    {
        return $this->ownerAction($request, function () use ($request, $settings): void {
            $settings->changePassword($this->owner($request), $request->validated('password'));
            $request->session()->regenerate();
        }, 'Password diganti.');
    }
}
