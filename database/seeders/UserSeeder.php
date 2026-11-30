<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::forceCreate([
            'name' => 'Pak Hendra',
            'email' => 'admin@mail.com',
            'phone' => '081234567890',
            'password' => 'admin',
            'role' => 'owner',
        ]);

        $buyer = User::forceCreate([
            'name' => 'Rina Kusuma',
            'email' => 'user@mail.com',
            'phone' => '081388214402',
            'password' => 'user',
            'role' => 'buyer',
        ]);

        $buyer->addresses()->create([
            'label' => 'Rumah',
            'recipient_name' => 'Rina Kusuma',
            'recipient_phone' => '081388214402',
            'street' => 'Jl. Cendana Blok B No. 7, Mekar Jaya, Kec. Sukmajaya, Depok',
            'latitude' => -6.398200,
            'longitude' => 106.842100,
            'postal_code' => '16411',
            'note' => 'Pagar abu-abu, depan taman kecil',
            'is_default' => true,
        ]);
    }
}
