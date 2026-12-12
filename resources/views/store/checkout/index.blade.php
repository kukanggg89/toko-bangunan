@php
    $reachableAddresses = array_values(array_filter($addresses, fn (array $address): bool => $address['quote'] !== null));
    $method = old('fulfillment_method', $isDeliveryOpen ? 'delivery' : 'pickup');
    $addressId = (string) old('saved_address_id', $reachableAddresses[0]['id'] ?? ($canAddAddress ? 'new' : ''));
    $isDelivery = $method === 'delivery';
    $oldLatitude = old('latitude');
    $oldLongitude = old('longitude');
    $config = [
        'method' => $method,
        'addressId' => $addressId,
        'pin' => filled($oldLatitude) && filled($oldLongitude) ? ['lat' => (float) $oldLatitude, 'lng' => (float) $oldLongitude] : null,
        'pinError' => $errors->first('latitude'),
        'store' => $storePoint,
        'rates' => $rates,
        'maxKm' => $maxDistanceKm,
        'subtotal' => $subtotal,
        'addresses' => (object) collect($addresses)->mapWithKeys(fn (array $address): array => [
            $address['id'] => $address['quote'] === null
                ? ['outOfRange' => true]
                : ['distance' => $address['quote']['distance_km'], 'fee' => $address['quote']['fee'], 'days' => $address['quote']['days']],
        ])->all(),
    ];
@endphp

<x-layouts.store :title="'Checkout Pesanan'">
    <x-layouts.page>
        <x-layouts.page-header title="Checkout">
            <x-button.link :href="$isDirect ? $items[0]['url'] : route('cart.index')" icon="arrow-left">
                {{ $isDirect ? 'Kembali ke produk' : 'Kembali ke keranjang' }}
            </x-button.link>
        </x-layouts.page-header>

        <x-checkout.steps :current="2" class="mb-8" />

        <form
            action="{{ route('checkout.store') }}"
            method="POST"
            data-prevent-double
            x-data="checkoutForm(@js($config))"
            x-on:submit="guardSubmit($event)"
            class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start"
        >
            @csrf
            <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">
            @if ($isDirect)
                <input type="hidden" name="langsung" value="1">
            @endif

            <div class="lg:col-span-7 space-y-6 min-w-0">
                <x-checkout.fulfillment-method :isDelivery="$isDelivery" :isDeliveryOpen="$isDeliveryOpen" :maxDistanceKm="$maxDistanceKm" />

                <x-checkout.delivery-address
                    :addresses="$addresses"
                    :addressId="$addressId"
                    :canAddAddress="$canAddAddress"
                    :isDelivery="$isDelivery"
                    :isNewAddress="$isDelivery && $addressId === 'new'"
                    :user="$currentUser"
                />

                <x-checkout.pickup-details
                    :isDelivery="$isDelivery"
                    :pickupDates="$pickupDates"
                    :directionsUrl="$directionsUrl"
                    :store="$storeSettings"
                    :user="$currentUser"
                />

                <x-card title="Pembayaran">
                    <div class="flex items-start gap-4">
                        <x-icon.circle name="receipt" />
                        <div class="min-w-0 text-sm">
                            <p class="heading-card">Transfer {{ $storeSettings['bank_name'] }}</p>
                            <p class="mt-1 text-ink-muted">Bayar dalam {{ $storeSettings['payment_deadline_hours'] }} jam. Nomor rekening tampil setelah pesanan dibuat.</p>
                        </div>
                    </div>
                </x-card>
            </div>

            <x-checkout.order-summary :items="$items" :subtotal="$subtotal" :isDelivery="$isDelivery" class="lg:col-span-5 lg:sticky lg:top-24" />
        </form>
    </x-layouts.page>
</x-layouts.store>
