@props(['order', 'store', 'directionsUrl'])

@use('App\Support\Kilometer')

@php
    $longDate = fn ($date): string => $date->translatedFormat('l, j M Y');
    $details = $order->isPickup()
        ? [
            ['Pengambil', $order->recipient_name, false],
            ['Telepon', $order->recipient_phone, false],
            ['Tanggal ambil', $longDate($order->pickup_date), false],
            ['Jam buka', $store['opening_hours'] ?? null, false],
            ['Lokasi toko', $store['store_address'] ?? null, true],
            ['Catatan pembeli', $order->note, true],
        ]
        : [
            ['Penerima', $order->recipient_name, false],
            ['Telepon', $order->recipient_phone, false],
            ['Alamat', $order->shipping_address, true],
            ['Jarak', Kilometer::format((float) $order->shipping_distance_km).' km dari toko', false],
            ['Estimasi tiba', $order->estimated_arrival ? $longDate($order->estimated_arrival) : null, false],
            ['Catatan pembeli', $order->note, true],
        ];
@endphp

<div {{ $attributes }}>
    <h2 class="heading-section">{{ \App\Enums\FulfillmentMethod::from($order->fulfillment_method)->label() }}</h2>
    <dl class="mt-6 grid grid-cols-2 gap-x-6 gap-y-4 text-sm">
        @foreach ($details as [$label, $value, $isWide])
            @continue(blank($value))
            <div @class(['col-span-2' => $isWide])>
                <dt class="text-xs text-ink-muted">{{ $label }}</dt>
                <dd @class(['mt-0.5 text-ink tabular-nums whitespace-pre-line', 'font-medium' => ! $isWide])>{{ $value }}</dd>
            </div>
        @endforeach
    </dl>
    @if ($directionsUrl)
        <x-button :href="$directionsUrl" variant="outline" size="sm" trailingIcon="arrow-up-right" target="_blank" rel="noopener" class="mt-5">Petunjuk arah</x-button>
    @endif
</div>
