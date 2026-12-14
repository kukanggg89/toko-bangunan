<?php

namespace App\Services\Owner;

use App\Models\ShippingRate;
use App\Models\StoreSetting;
use App\Models\User;
use App\Services\FulfillmentService;
use Illuminate\Support\Facades\DB;

class OwnerSettingService
{
    public function settings(): array
    {
        return StoreSetting::values() + ['shipping_rates' => app(FulfillmentService::class)->rates()];
    }

    public function saveIdentity(array $data): void
    {
        $this->saveValues([
            'store_name' => $data['store_name'],
            'store_phone' => $data['store_phone'],
            'store_address' => $data['store_address'],
            'opening_hours' => $data['opening_hours'] ?? '',
        ]);
    }

    public function saveClosedDays(array $days): void
    {
        $days = array_values(array_unique(array_map('intval', $days)));
        sort($days);
        $this->saveValues(['closed_days' => implode(',', $days)]);
    }

    public function saveStorePoint(?float $latitude, ?float $longitude): void
    {
        $this->saveValues([
            'store_latitude' => $latitude === null ? '' : number_format($latitude, 6, '.', ''),
            'store_longitude' => $longitude === null ? '' : number_format($longitude, 6, '.', ''),
        ]);
    }

    public function savePayment(array $data): void
    {
        $this->saveValues([
            'bank_name' => $data['bank_name'],
            'bank_account_number' => $data['bank_account_number'],
            'bank_account_holder' => $data['bank_account_holder'],
            'payment_deadline_hours' => (string) (int) $data['payment_deadline_hours'],
        ]);
    }

    public function saveShippingRates(array $rates): void
    {
        DB::transaction(function () use ($rates): void {
            ShippingRate::query()->lockForUpdate()->get();
            ShippingRate::query()->delete();

            foreach ($rates as $rate) {
                ShippingRate::create([
                    'max_distance_km' => number_format((float) $rate['max_km'], 2, '.', ''),
                    'fee' => (int) $rate['fee'],
                    'estimated_days' => (int) $rate['days'],
                ]);
            }
        }, 3);
    }

    public function changePassword(User $owner, string $password): void
    {
        DB::transaction(function () use ($owner, $password): void {
            $user = User::whereKey($owner->id)->lockForUpdate()->firstOrFail();
            $user->forceFill([
                'password' => $password,
                'must_change_password' => false,
                'remember_token' => null,
            ])->save();
        }, 3);
    }

    private function saveValues(array $values): void
    {
        DB::transaction(function () use ($values): void {
            foreach ($values as $name => $value) {
                StoreSetting::updateOrCreate(['name' => $name], ['value' => (string) $value]);
            }
        }, 3);
    }
}
