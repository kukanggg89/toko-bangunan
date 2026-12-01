<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class AddressGeocoder
{
    /**
     * Geocode alamat jalan memakai Photon (provider yang sama dengan
     * pencarian alamat di halaman checkout) dan kembalikan titik hasil
     * geocode, atau null bila alamat tidak ditemukan / layanan gagal.
     *
     * Alamat bebas di Indonesia sering tidak ditemukan apa adanya (nomor
     * rumah / nama perumahan tidak ada di OpenStreetMap), jadi dicoba
     * bertahap: alamat lengkap, lalu dua bagian terakhir (mis. kecamatan,
     * kota), lalu bagian terakhir saja.
     *
     * Hasilnya di-cache per alamat supaya checkout berulang tidak
     * memanggil layanan geocode setiap kali.
     *
     * @return array{lat: float, lng: float}|null
     */
    public function geocode(string $street, ?array $near = null): ?array
    {
        $street = trim($street);

        if ($street === '') {
            return null;
        }

        $key = 'geocode:photon:'.md5(mb_strtolower($street));

        return Cache::remember($key, now()->addDays(30), function () use ($street, $near): ?array {
            foreach ($this->queries($street) as $query) {
                $point = $this->searchPhoton($query, $near);

                if ($point !== null) {
                    return $point;
                }
            }

            return null;
        });
    }

    /**
     * Reverse-geocode titik memakai Nominatim dan kembalikan bagian-bagian
     * alamat yang spesifik (jalan, kelurahan, kecamatan, kode pos) untuk
     * dicocokkan dengan teks alamat yang ditulis pembeli. Nama kota juga
     * dikembalikan, bukan untuk dicocokkan, melainkan untuk mengecualikan
     * bagian lain yang nilainya sama dengan nama kota (Nominatim kadang
     * mengisi kelurahan dengan nama kota) karena terlalu luas untuk
     * membuktikan kecocokan titik.
     *
     * @return array{road: ?string, suburb: ?string, village: ?string, neighbourhood: ?string, city_district: ?string, city: ?string, postcode: ?string}|null
     */
    public function reverseGeocode(float $latitude, float $longitude): ?array
    {
        $key = 'reverse-geocode:'.round($latitude, 4).','.round($longitude, 4);

        return Cache::remember($key, now()->addDays(30), function () use ($latitude, $longitude): ?array {
            try {
                $response = Http::withHeaders([
                    'User-Agent' => 'TB-Sumber-Jaya/1.0 (verifikasi-alamat-checkout)',
                ])
                    ->timeout((int) config('services.geocoding.timeout', 5))
                    ->get((string) config('services.geocoding.nominatim_url', 'https://nominatim.openstreetmap.org').'/reverse', [
                        'lat' => $latitude,
                        'lon' => $longitude,
                        'format' => 'json',
                        'addressdetails' => 1,
                    ]);
            } catch (Throwable) {
                return null;
            }

            if (! $response->ok()) {
                return null;
            }

            $address = $response->json('address');

            if (! is_array($address)) {
                return null;
            }

            return [
                'road' => $address['road'] ?? null,
                'suburb' => $address['suburb'] ?? null,
                'village' => $address['village'] ?? null,
                'neighbourhood' => $address['neighbourhood'] ?? null,
                'city_district' => $address['city_district'] ?? null,
                'city' => $address['city'] ?? $address['town'] ?? null,
                'postcode' => $address['postcode'] ?? null,
            ];
        });
    }

    /**
     * @return list<string>
     */
    private function queries(string $street): array
    {
        $parts = array_values(array_filter(
            array_map('trim', explode(',', $street)),
            fn (string $part): bool => $part !== '',
        ));

        $queries = [$street];

        if (count($parts) >= 2) {
            $queries[] = implode(', ', array_slice($parts, -2));
        }

        if (count($parts) >= 1) {
            $queries[] = end($parts);
        }

        return array_values(array_unique($queries));
    }

    /**
     * @return array{lat: float, lng: float}|null
     */
    private function searchPhoton(string $query, ?array $near): ?array
    {
        try {
            $response = Http::withHeaders([
                'User-Agent' => 'TB-Sumber-Jaya/1.0 (verifikasi-alamat-checkout)',
            ])
                ->timeout((int) config('services.geocoding.timeout', 5))
                ->get((string) config('services.geocoding.photon_url', 'https://photon.komoot.io/api/'), array_filter([
                    'q' => $query,
                    'limit' => 1,
                    // Photon hanya mendukung default/de/en/fr; 'default'
                    // sama seperti yang dipakai pencarian alamat di frontend.
                    'lang' => 'default',
                    'lat' => $near['lat'] ?? null,
                    'lon' => $near['lng'] ?? null,
                ], fn ($value): bool => $value !== null));
        } catch (Throwable) {
            return null;
        }

        if (! $response->ok()) {
            return null;
        }

        $feature = $response->json('features.0');

        if (! is_array($feature)) {
            return null;
        }

        $coordinates = $feature['geometry']['coordinates'] ?? null;

        if (! is_array($coordinates) || count($coordinates) < 2) {
            return null;
        }

        return ['lat' => (float) $coordinates[1], 'lng' => (float) $coordinates[0]];
    }
}
