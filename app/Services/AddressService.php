<?php

namespace App\Services;

use App\Models\Address;
use App\Models\User;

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

    /**
     * Verifikasi titik alamat dari client dengan dua lapis pengecekan di
     * server, lalu kembalikan titik yang boleh dipakai menghitung ongkir:
     *
     * 1. Geocode alamat jalan (Photon). Bila hasilnya cukup dekat dengan
     *    titik client, kembalikan titik hasil geocode — ongkir dihitung
     *    dari kebenaran server, bukan dari koordinat client.
     * 2. Bila alamat tidak bisa di-geocode (umum untuk alamat bebas di
     *    Indonesia), reverse-geocode titik client (Nominatim) dan cocokkan
     *    nama jalan / kelurahan / kecamatan / kode pos hasilnya dengan
     *    teks alamat. Bila cocok, kembalikan titik client.
     *
     * Mengembalikan null bila alamat tidak bisa diverifikasi dengan cara
     * apa pun — checkout harus ditolak daripada memakai koordinat yang
     * belum terverifikasi.
     *
     * @return array{lat: float, lng: float}|null
     */
    public function verifiedCoordinates(string $street, float $latitude, float $longitude): ?array
    {
        $geocoded = $this->geocoder->geocode($street, $this->fulfillment->storePoint());

        if ($geocoded !== null) {
            $mismatch = $this->fulfillment->distanceKm($geocoded['lat'], $geocoded['lng'], $latitude, $longitude);

            if ($mismatch <= (float) config('services.geocoding.max_mismatch_km', 3)) {
                return $geocoded;
            }

            return null;
        }

        $reversed = $this->geocoder->reverseGeocode($latitude, $longitude);

        if ($reversed !== null && $this->matchesReverseAddress($street, $reversed)) {
            return ['lat' => $latitude, 'lng' => $longitude];
        }

        return null;
    }

    /**
     * Apakah teks alamat menyebut salah satu bagian spesifik dari hasil
     * reverse-geocode (nama jalan, kelurahan, kecamatan, atau kode pos)?
     * Nama kota/kabupaten sengaja tidak dipakai karena terlalu luas untuk
     * membuktikan titiknya cocok.
     */
    private function matchesReverseAddress(string $street, array $parts): bool
    {
        $text = $this->normalizeAddress($street);
        $city = $this->normalizeAddress((string) ($parts['city'] ?? ''));

        foreach (['road', 'suburb', 'village', 'neighbourhood', 'city_district'] as $key) {
            $place = $this->normalizeAddress((string) ($parts[$key] ?? ''));

            // Abaikan bagian yang nilainya sama dengan nama kota.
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
        $words = array_filter(
            explode(' ', $this->normalizeAddress($place)),
            fn (string $word): bool => mb_strlen($word) >= 4
                && ! in_array($word, ['jalan', 'raya', 'blok', 'nomor', 'rumah', 'gang', 'kecamatan', 'kelurahan'], true),
        );

        foreach ($words as $word) {
            if (str_contains($normalizedStreet, $word)) {
                return true;
            }
        }

        return false;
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
            'label' => $address->label,
            'recipient_name' => $address->recipient_name,
            'recipient_phone' => $address->recipient_phone,
            'street' => $address->street,
            'note' => $address->note,
            'quote' => $this->fulfillment->quote((float) $address->latitude, (float) $address->longitude),
        ];
    }
}
