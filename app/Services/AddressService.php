<?php

namespace App\Services;

use App\Models\Address;
use App\Models\User;

class AddressService
{
    public const MAX_PER_USER = 10;

    public function __construct(private FulfillmentService $fulfillment) {}

    public function optionsFor(User $user): array
    {
        return $user->addresses()
            ->orderByDesc('is_default')
            ->latest('id')
            ->get()
            ->map($this->toOption(...))
            ->all();
    }

    public function canAdd(User $user): bool
    {
        return $user->addresses()->count() < self::MAX_PER_USER;
    }

    public function makeFor(User $user, array $input): Address
    {
        $count = $user->addresses()->count();

        return $user->addresses()->make([
            'label' => filled($input['address_label'] ?? null) ? $input['address_label'] : 'Alamat '.($count + 1),
            'recipient_name' => $input['recipient_name'],
            'recipient_phone' => $input['recipient_phone'],
            'street' => $input['street'],
            'latitude' => $input['latitude'],
            'longitude' => $input['longitude'],
            'note' => $input['address_note'] ?? null,
            'is_default' => $count === 0,
        ]);
    }

    private function toOption(Address $address): array
    {
        return [
            'id' => $address->id,
            'label' => $address->label,
            'recipient_name' => $address->recipient_name,
            'recipient_phone' => $address->recipient_phone,
            'street' => $address->street,
            'note' => $address->note,
            'quote' => $this->fulfillment->quote((float) $address->latitude, (float) $address->longitude),
        ];
    }
}
