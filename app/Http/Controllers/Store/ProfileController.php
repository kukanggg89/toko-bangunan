<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Http\Requests\Store\StoreAddressRequest;
use App\Http\Requests\Store\UpdatePasswordRequest;
use App\Http\Requests\Store\UpdateProfileRequest;
use App\Services\FulfillmentService;
use App\Services\AddressService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(private AddressService $addressService) {}

    public function edit(Request $request, FulfillmentService $fulfillment): View
    {
        return view('store.account.profile', [
            'user' => $request->user(),
            'addresses' => $this->addressService->optionsFor($request->user()),
            'canAddAddress' => $this->addressService->canAdd($request->user()),
            'storePoint' => $fulfillment->storePoint(),
            'rates' => $fulfillment->rates(),
            'maxDistanceKm' => $fulfillment->maxDistanceKm(),
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $request->user()->update($request->validated());

        return redirect()->route('account.profile.edit')->with('success', 'Profil disimpan.');
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $request->user()->forceFill([
            'password' => $request->validated('password'),
            'remember_token' => null,
            'must_change_password' => false,
        ])->save();
        $request->session()->regenerate();

        return redirect()->route('account.profile.edit')->with('success', 'Kata sandi diganti.');
    }

    public function storeAddress(StoreAddressRequest $request): RedirectResponse
    {
        $error = $this->addressService->addFor($request->user(), $request->validated());

        if ($error !== null) {
            return back()->withInput()->withErrors(['latitude' => $error]);
        }

        return redirect()->route('account.profile.edit')->with('success', 'Alamat disimpan.');
    }

    public function makeDefaultAddress(Request $request, int $id): RedirectResponse
    {
        $this->addressService->makeDefault($request->user(), $id);

        return redirect()->route('account.profile.edit')->with('success', 'Alamat utama diganti.');
    }

    public function destroyAddress(Request $request, int $id): RedirectResponse
    {
        $this->addressService->delete($request->user(), $id);

        return redirect()->route('account.profile.edit')->with('success', 'Alamat dihapus.');
    }
}
