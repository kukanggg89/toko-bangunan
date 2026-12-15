<?php

namespace App\Services;

use App\Models\Address;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AddressService
{
    public const MAX_PER_USER = 10;

    public function __construct(
        private FulfillmentService $fulfillment,
        private AddressGeocoder $geocoder,
    ) {}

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

    public function addFor(User $user, array $input): ?string
    {
        $latitude = (float) $input['latitude'];
        $longitude = (float) $input['longitude'];

        if ($this->fulfillment->quote($latitude, $longitude) === null) {
            return 'Titik ini di luar jangkauan kirim. Pilih titik lain.';
        }

        if ($this->verifiedCoordinates($input['street'], $latitude, $longitude) === null) {
            return 'Alamat tidak dapat diverifikasi. Periksa kembali alamat dan titik di peta.';
        }

        return DB::transaction(function () use ($user, $input): ?string {
            User::whereKey($user->id)->lockForUpdate()->first();

            if (! $this->canAdd($user)) {
                return 'Alamat tersimpan sudah '.self::MAX_PER_USER.'. Hapus salah satu dulu.';
            }

            $this->makeFor($user, $input)->save();

            return null;
        });
    }

    public function makeDefault(User $user, int $addressId): void
    {
        DB::transaction(function () use ($user, $addressId): void {
            $address = $user->addresses()->lockForUpdate()->findOrFail($addressId);

            $user->addresses()->whereKeyNot($address->id)->where('is_default', true)->update(['is_default' => false]);
            $address->update(['is_default' => true]);
        });
    }

    public function delete(User $user, int $addressId): void
    {
        DB::transaction(function () use ($user, $addressId): void {
            $address = $user->addresses()->lockForUpdate()->findOrFail($addressId);
            $address->delete();

            if ($address->is_default) {
                $user->addresses()->latest('id')->first()?->update(['is_default' => true]);
            }
        });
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

    public function verifiedCoordinates(string $street, float $latitude, float $longitude): ?array
    {
        $geocoded = $this->geocoder->geocode($street, $this->fulfillment->storePoint());

        if ($geocoded !== null) {
            $mismatch = $this->fulfillment->distanceKm($geocoded['lat'], $geocoded['lng'], $latitude, $longitude);

            if ($mismatch <= (float) config('services.geocoding.max_mismatch_km', 3)) {
                return ['lat' => $latitude, 'lng' => $longitude];
            }
        }

        $reversed = $this->geocoder->reverseGeocode($latitude, $longitude);

        if ($reversed !== null && $this->matchesReverseAddress($street, $reversed)) {
            return ['lat' => $latitude, 'lng' => $longitude];
        }

        return null;
    }

    private function matchesReverseAddress(string $street, array $parts): bool
    {
        $text = $this->normalizeAddress($street);
        $city = $this->normalizeAddress((string) ($parts['city'] ?? ''));

        foreach (['road', 'suburb', 'village', 'neighbourhood', 'city_district'] as $key) {
            $place = $this->normalizeAddress((string) ($parts[$key] ?? ''));

            if ($place === '' || ($city !== '' && $place === $city)) {
                continue;
            }

            if ($this->mentionsPlace($text, $place)) {
                return true;
            }
        }

        $postcode = (string) ($parts['postcode'] ?? '');

        return $postcode !== '' && str_contains($text, $postcode);
    }

    private function mentionsPlace(string $normalizedStreet, string $place): bool
    {
        $words = array_values(array_filter(
            explode(' ', $this->normalizeAddress($place)),
            fn (string $word): bool => mb_strlen($word) >= 4
                && ! in_array($word, ['jalan', 'raya', 'blok', 'nomor', 'rumah', 'gang', 'kecamatan', 'kelurahan'], true),
        ));

        if ($words === []) {
            return false;
        }

        if (count($words) === 1 && in_array($words[0], ['taman', 'indah'], true)) {
            return false;
        }

        foreach ($words as $word) {
            if (! str_contains($normalizedStreet, $word)) {
                return false;
            }
        }

        return true;
    }

    private function normalizeAddress(string $address): string
    {
        $address = mb_strtolower($address);
        $address = str_replace(['jl.', 'jl '], 'jalan ', $address);
        $address = (string) preg_replace('/[^a-z0-9 ]/', ' ', $address);
        $address = (string) preg_replace('/\s+/', ' ', $address);

        return trim($address);
    }

    private function toOption(Address $address): array
    {
        return [
            'id' => $address->id,
            'is_default' => $address->is_default,
            'label' => $address->label,
            'recipient_name' => $address->recipient_name,
            'recipient_phone' => $address->recipient_phone,
            'street' => $address->street,
            'note' => $address->note,
            'quote' => $this->fulfillment->quote((float) $address->latitude, (float) $address->longitude),
        ];
    }
}
