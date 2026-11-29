<?php

namespace App\Services;

use App\Models\ShippingRate;
use App\Models\StoreSetting;
use Illuminate\Support\Carbon;

class FulfillmentService
{
    private const EARTH_RADIUS_KM = 6371;

    private const PICKUP_WINDOW_DAYS = 14;

    public function storePoint(): ?array
    {
        $settings = StoreSetting::values();
        $latitude = $settings['store_latitude'] ?? '';
        $longitude = $settings['store_longitude'] ?? '';

        if ($latitude === '' || $longitude === '') {
            return null;
        }

        return ['lat' => (float) $latitude, 'lng' => (float) $longitude];
    }

    public function directionsUrl(): ?string
    {
        $store = $this->storePoint();

        return $store === null
            ? null
            : 'https://www.google.com/maps/dir/?api=1&destination='.$store['lat'].','.$store['lng'];
    }

    public function rates(): array
    {
        return once(fn (): array => ShippingRate::orderBy('max_distance_km')
            ->get()
            ->map(fn (ShippingRate $rate): array => [
                'max_km' => (float) $rate->max_distance_km,
                'fee' => $rate->fee,
                'days' => $rate->estimated_days,
            ])
            ->all());
    }

    public function maxDistanceKm(): ?float
    {
        return last($this->rates())['max_km'] ?? null;
    }

    public function isDeliveryOpen(): bool
    {
        return $this->storePoint() !== null && $this->rates() !== [];
    }

    public function quote(float $latitude, float $longitude): ?array
    {
        $store = $this->storePoint();
        if ($store === null) {
            return null;
        }

        $distance = round($this->distanceKm($store['lat'], $store['lng'], $latitude, $longitude), 2);

        foreach ($this->rates() as $rate) {
            if ($distance <= $rate['max_km']) {
                return ['distance_km' => $distance, 'fee' => $rate['fee'], 'days' => $rate['days']];
            }
        }

        return null;
    }

    public function pickupDates(): array
    {
        $closedDays = array_map('intval', array_filter(
            explode(',', StoreSetting::values()['closed_days'] ?? ''),
            fn (string $day): bool => trim($day) !== '',
        ));
        $today = Carbon::today();
        $dates = [];

        for ($offset = 1; $offset <= self::PICKUP_WINDOW_DAYS; $offset++) {
            $day = $today->copy()->addDays($offset);
            if (! in_array($day->dayOfWeek, $closedDays, true)) {
                $dates[$day->toDateString()] = $day->translatedFormat('l, j M');
            }
        }

        return $dates;
    }

    private function distanceKm(float $fromLat, float $fromLng, float $toLat, float $toLng): float
    {
        $latDelta = deg2rad($toLat - $fromLat);
        $lngDelta = deg2rad($toLng - $fromLng);
        $a = sin($latDelta / 2) ** 2 + cos(deg2rad($fromLat)) * cos(deg2rad($toLat)) * sin($lngDelta / 2) ** 2;

        return 2 * self::EARTH_RADIUS_KM * asin(sqrt($a));
    }
}
