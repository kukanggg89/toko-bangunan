@props(['addresses', 'addressId', 'canAddAddress', 'isDelivery', 'isNewAddress', 'user'])

@use('App\Services\AddressService')
@use('App\Support\Kilometer')
@use('App\Support\Rupiah')

<x-card title="Alamat Pengiriman" x-show="isDelivery" :style="$isDelivery ? null : 'display: none'">
    <fieldset class="min-w-0" x-bind:disabled="! isDelivery" @disabled(! $isDelivery)>
        <legend class="sr-only">Alamat pengiriman</legend>

        @if ($addresses === [])
            <input type="hidden" name="saved_address_id" value="new">
        @else
            <div role="radiogroup" aria-label="Pilih alamat" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                @foreach ($addresses as $address)
                    @php($quote = $address['quote'])
                    <x-option-card icon="map-pin">
                        <span class="min-w-0 flex-1 text-sm">
                            <span class="block heading-card">{{ $address['label'] }}</span>
                            <span class="mt-1 block font-medium text-ink">{{ $address['recipient_name'] }}</span>
                            <span class="mt-0.5 block text-ink-muted">{{ $address['street'] }}</span>
                            <span class="mt-0.5 block text-ink-muted tabular-nums">{{ $address['recipient_phone'] }}</span>
                            @if ($quote === null)
                                <span class="mt-2 block error-text">Di luar jangkauan kirim</span>
                            @else
                                <span class="mt-2 block text-xs text-ink-muted tabular-nums">
                                    {{ Kilometer::format($quote['distance_km']) }} km · {{ $quote['fee'] === 0 ? 'Gratis ongkir' : 'Ongkir '.Rupiah::format($quote['fee']) }}
                                </span>
                            @endif
                        </span>
                        <input
                            type="radio"
                            name="saved_address_id"
                            value="{{ $address['id'] }}"
                            x-model="addressId"
                            @checked($addressId === (string) $address['id'])
                            @disabled($quote === null)
                            class="sr-only"
                        >
                    </x-option-card>
                @endforeach

                @if ($canAddAddress)
                    <x-option-card icon="plus" align="center" dotClass="sm:absolute sm:right-5 sm:top-6" class="border-dashed border-ink/25 has-[:checked]:border-solid sm:flex-col sm:justify-center sm:gap-2.5 relative">
                        <span class="flex-1 sm:flex-none text-sm font-medium text-ink">Alamat baru</span>
                        <input type="radio" name="saved_address_id" value="new" x-model="addressId" @checked($addressId === 'new') class="sr-only">
                    </x-option-card>
                @endif
            </div>

            @unless ($canAddAddress)
                <p class="mt-3 text-xs text-ink-muted">Sudah {{ AddressService::MAX_PER_USER }} alamat tersimpan. Hapus salah satu di profil untuk menambah alamat baru.</p>
            @endunless
            <x-form.error name="saved_address_id" class="mt-2" />
        @endif

        <x-checkout.new-address-fields :isNewAddress="$isNewAddress" :hasSavedAddresses="$addresses !== []" :user="$user" />
    </fieldset>
</x-card>
