<?php

namespace Database\Seeders;

use App\Models\ShippingRate;
use App\Models\StoreSetting;
use Illuminate\Database\Seeder;

class StoreSettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            'store_name' => 'TB Sumber Jaya',
            'store_phone' => '0812-3456-7890',
            'store_address' => 'Ruko Tole Iskandar Blok A No. 5, Jl. Raya Tole Iskandar, Mekar Jaya, Kec. Sukmajaya, Depok 16411',
            'store_latitude' => '-6.403760',
            'store_longitude' => '106.835120',
            'opening_hours' => 'Senin - Sabtu, 07.30 - 17.00 WIB',
            'closed_days' => '0',
            'bank_name' => 'Bank BCA',
            'bank_account_number' => '5480 1293 84',
            'bank_account_holder' => 'TB Sumber Jaya',
            'payment_deadline_hours' => '24',
        ];

        foreach ($settings as $name => $value) {
            StoreSetting::create(['name' => $name, 'value' => $value]);
        }

        $rates = [
            [5, 0, 1],
            [10, 20000, 1],
            [15, 35000, 2],
            [20, 50000, 2],
        ];

        foreach ($rates as [$maxDistanceKm, $fee, $estimatedDays]) {
            ShippingRate::create([
                'max_distance_km' => $maxDistanceKm,
                'fee' => $fee,
                'estimated_days' => $estimatedDays,
            ]);
        }
    }
}
