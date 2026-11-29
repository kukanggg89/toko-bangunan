@use('App\Support\Kilometer')
@use('App\Support\Rupiah')

@php
    $reachableAddresses = array_values(array_filter($addresses, fn (array $address): bool => $address['quote'] !== null));
    $method = old('fulfillment_method', $deliveryOpen ? 'delivery' : 'pickup');
    $addressId = (string) old('saved_address_id', $reachableAddresses[0]['id'] ?? ($canAddAddress ? 'new' : ''));
    $isDelivery = $method === 'delivery';
    $isNewAddress = $isDelivery && $addressId === 'new';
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
    $dateOptions = collect($pickupDates)->map(fn (string $label, string $date): array => ['value' => $date, 'label' => $label])->values()->all();
    $directionsUrl = $storePoint === null ? null : 'https://www.google.com/maps/dir/?api=1&destination='.$storePoint['lat'].','.$storePoint['lng'];
    $optionCard = 'group flex cursor-pointer items-start gap-4 rounded-2xl border border-line p-4 sm:p-5 hover:border-ink/40 has-[:checked]:border-ink has-[:checked]:bg-surface/60 has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-accent has-[:disabled]:cursor-not-allowed has-[:disabled]:opacity-60 has-[:disabled]:hover:border-line transition-colors';
@endphp

<x-layouts.store :title="'Checkout Pesanan'">
    <x-page>
        <x-page-header title="Checkout">
            <x-subtle-link :href="$isDirect ? $items[0]['url'] : route('cart.index')" icon="arrow-left">
                {{ $isDirect ? 'Kembali ke produk' : 'Kembali ke keranjang' }}
            </x-subtle-link>
        </x-page-header>

        <x-checkout-steps :current="2" class="mb-8" />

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
                <x-card title="Cara Terima Barang">
                    <div role="radiogroup" aria-label="Cara terima barang" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <label class="{{ $optionCard }}">
                            <x-icon-circle name="truck" class="group-has-[:checked]:bg-canvas" />
                            <span class="min-w-0 flex-1 text-sm">
                                <span class="block heading-card">Kirim ke Alamat</span>
                                <span class="mt-1 block text-ink-muted">
                                    {{ $deliveryOpen ? 'Sampai '.Kilometer::format($maxDistanceKm).' km dari toko' : 'Belum tersedia' }}
                                </span>
                            </span>
                            <input type="radio" name="fulfillment_method" value="delivery" x-model="method" @checked($isDelivery) @disabled(! $deliveryOpen) class="sr-only">
                            <x-radio-dot class="mt-1" />
                        </label>

                        <label class="{{ $optionCard }}">
                            <x-icon-circle name="bag" class="group-has-[:checked]:bg-canvas" />
                            <span class="min-w-0 flex-1 text-sm">
                                <span class="block heading-card">Ambil di Toko</span>
                                <span class="mt-1 block text-ink-muted">Tanpa ongkir</span>
                            </span>
                            <input type="radio" name="fulfillment_method" value="pickup" x-model="method" @checked(! $isDelivery) class="sr-only">
                            <x-radio-dot class="mt-1" />
                        </label>
                    </div>
                    <x-form.error name="fulfillment_method" class="mt-2" />
                </x-card>

                <x-card title="Alamat Pengiriman" x-show="isDelivery" :style="$isDelivery ? null : 'display: none'">
                    <fieldset class="min-w-0" x-bind:disabled="! isDelivery" @disabled(! $isDelivery)>
                        <legend class="sr-only">Alamat pengiriman</legend>

                        @if ($addresses === [])
                            <input type="hidden" name="saved_address_id" value="new">
                        @else
                            <div role="radiogroup" aria-label="Pilih alamat" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                @foreach ($addresses as $address)
                                    @php($quote = $address['quote'])
                                    <label class="{{ $optionCard }}">
                                        <x-icon-circle name="map-pin" class="group-has-[:checked]:bg-canvas" />
                                        <span class="min-w-0 flex-1 text-sm">
                                            <span class="block heading-card">{{ $address['label'] }}</span>
                                            <span class="mt-1 block font-medium text-ink">{{ $address['recipient_name'] }}</span>
                                            <span class="mt-0.5 block text-ink-muted">{{ $address['street'] }}</span>
                                            <span class="mt-0.5 block text-ink-muted tabular-nums">{{ $address['recipient_phone'] }}</span>
                                            @if ($quote === null)
                                                <span class="mt-2 block text-xs font-medium text-danger">Di luar jangkauan kirim</span>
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
                                        <x-radio-dot class="mt-1" />
                                    </label>
                                @endforeach

                                @if ($canAddAddress)
                                    <label class="{{ str_replace('items-start', 'items-center', $optionCard) }} border-dashed border-ink/25 has-[:checked]:border-solid sm:flex-col sm:justify-center sm:gap-2.5 relative">
                                        <x-icon-circle name="plus" class="group-has-[:checked]:bg-canvas" />
                                        <span class="flex-1 sm:flex-none text-sm font-medium text-ink">Alamat baru</span>
                                        <input type="radio" name="saved_address_id" value="new" x-model="addressId" @checked($addressId === 'new') class="sr-only">
                                        <x-radio-dot class="sm:absolute sm:right-5 sm:top-6" />
                                    </label>
                                @endif
                            </div>

                            @unless ($canAddAddress)
                                <p class="mt-3 text-xs text-ink-muted">Sudah {{ \App\Services\CheckoutService::MAX_ADDRESSES }} alamat tersimpan. Hapus salah satu di profil untuk menambah alamat baru.</p>
                            @endunless
                            <x-form.error name="saved_address_id" class="mt-2" />
                        @endif

                        <fieldset
                            class="min-w-0 space-y-5 {{ $addresses !== [] ? 'mt-6 border-t border-line pt-6' : '' }}"
                            x-show="isNewAddress"
                            x-bind:disabled="! isNewAddress"
                            @disabled(! $isNewAddress)
                            @style(['display: none' => ! $isNewAddress])
                        >
                            <legend class="sr-only">Alamat baru</legend>

                            <div>
                                <label for="address-search" class="block text-sm font-medium text-ink mb-1.5">Cari lokasi</label>
                                <div class="relative z-10" x-on:click.outside="searchOpen = false">
                                    <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-muted" />
                                    <input
                                        id="address-search"
                                        type="search"
                                        autocomplete="off"
                                        role="combobox"
                                        aria-autocomplete="list"
                                        aria-controls="address-suggestions"
                                        x-bind:aria-expanded="searchOpen"
                                        x-bind:aria-activedescendant="activeSuggestion >= 0 ? `suggestion-${activeSuggestion}` : null"
                                        x-model="query"
                                        x-on:input.debounce.400ms="search()"
                                        x-on:focus="suggestions.length > 0 && (searchOpen = true)"
                                        x-on:keydown.arrow-down.prevent="moveSuggestion(1)"
                                        x-on:keydown.arrow-up.prevent="moveSuggestion(-1)"
                                        x-on:keydown.enter.prevent="pickActiveSuggestion()"
                                        x-on:keydown.escape="searchOpen = false"
                                        placeholder="Nama jalan, perumahan, atau gedung"
                                        class="w-full h-11 rounded-xl border border-ink/20 bg-canvas pl-10 pr-3.5 text-sm text-ink placeholder:text-ink-muted focus:border-ink focus:outline-none"
                                    >
                                    <div
                                        x-show="searchOpen"
                                        x-cloak
                                        x-transition.opacity.duration.120ms
                                        class="absolute left-0 right-0 mt-2 rounded-2xl bg-canvas p-1.5 shadow-[0_14px_36px_rgba(24,24,27,0.14),0_0_0_1px_rgba(24,24,27,0.06)]"
                                    >
                                        <p x-show="searchState === 'loading'" class="px-3 py-2.5 text-sm text-ink-muted">Mencari...</p>
                                        <p x-show="searchState === 'empty'" class="px-3 py-2.5 text-sm text-ink-muted">Lokasi tidak ditemukan. Coba kata lain atau klik langsung di peta.</p>
                                        <p x-show="searchState === 'failed'" class="px-3 py-2.5 text-sm text-ink-muted">Pencarian sedang bermasalah. Klik langsung di peta untuk menandai titik.</p>
                                        <ul id="address-suggestions" role="listbox" aria-label="Saran lokasi" x-show="suggestions.length > 0">
                                            <template x-for="(suggestion, index) in suggestions" :key="suggestion.id">
                                                <li
                                                    role="option"
                                                    x-bind:id="`suggestion-${index}`"
                                                    x-bind:aria-selected="activeSuggestion === index"
                                                    x-on:click="choose(suggestion)"
                                                    x-on:mouseenter="activeSuggestion = index"
                                                    x-bind:class="activeSuggestion === index ? 'bg-surface' : ''"
                                                    class="cursor-pointer rounded-xl px-3 py-2.5 text-sm transition-colors"
                                                >
                                                    <span class="block truncate font-medium text-ink" x-text="suggestion.title"></span>
                                                    <span class="block truncate text-xs text-ink-muted" x-show="suggestion.detail" x-text="suggestion.detail"></span>
                                                </li>
                                            </template>
                                        </ul>
                                    </div>
                                </div>
                            </div>

                            <div>
                                <div x-ref="map" class="pin-map relative isolate z-0 h-64 sm:h-80 overflow-hidden rounded-2xl bg-surface ring-1 ring-line" aria-label="Peta titik alamat"></div>
                                <p class="mt-2 text-xs text-ink-muted tabular-nums" aria-live="polite" x-text="pinText">Klik peta atau geser pin ke titik rumah.</p>
                                <p class="mt-1.5 text-xs font-medium text-danger" x-show="pinError" x-text="pinError" role="alert" @style(['display: none' => ! $errors->has('latitude')])>{{ $errors->first('latitude') }}</p>
                                <input type="hidden" name="latitude" x-bind:value="pin ? pin.lat : ''" value="{{ $oldLatitude }}">
                                <input type="hidden" name="longitude" x-bind:value="pin ? pin.lng : ''" value="{{ $oldLongitude }}">
                            </div>

                            <x-form.field label="Alamat Lengkap" for="street">
                                <x-form.textarea name="street" :value="old('street')" rows="3" required autocomplete="street-address" x-ref="street" placeholder="Jalan, nomor rumah, RT/RW, kelurahan" />
                            </x-form.field>

                            <x-form.field label="Patokan" for="address_note" :optional="true">
                                <x-form.input name="address_note" :value="old('address_note')" placeholder="Misal: pagar hitam, sebelah masjid" />
                            </x-form.field>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <x-form.field label="Nama Penerima" for="recipient_name">
                                    <x-form.input name="recipient_name" :value="old('recipient_name', $currentUser['name'] ?? '')" required autocomplete="name" />
                                </x-form.field>

                                <x-form.field label="Nomor HP Penerima" for="recipient_phone">
                                    <x-form.input type="tel" name="recipient_phone" :value="old('recipient_phone', $currentUser['phone'] ?? '')" required autocomplete="tel" placeholder="08xx-xxxx-xxxx" />
                                </x-form.field>
                            </div>

                            <x-form.field label="Simpan sebagai" for="address_label" :optional="true">
                                <x-form.input name="address_label" :value="old('address_label')" maxlength="50" placeholder="Misal: Rumah, Proyek Cibubur" />
                            </x-form.field>
                        </fieldset>
                    </fieldset>
                </x-card>

                <x-card title="Ambil di Toko" x-show="! isDelivery" :style="$isDelivery ? 'display: none' : null">
                    <fieldset class="min-w-0 space-y-5" x-bind:disabled="isDelivery" @disabled($isDelivery)>
                        <legend class="sr-only">Data pengambilan</legend>

                        <div class="flex items-start gap-4 rounded-2xl bg-surface p-4 sm:p-5">
                            <x-icon-circle name="map-pin" tone="canvas" />
                            <div class="min-w-0 flex-1 text-sm">
                                <p class="heading-card">{{ $storeSettings['store_name'] }}</p>
                                <p class="mt-1 text-ink-muted">{{ $storeSettings['store_address'] }}</p>
                                <p class="mt-1 text-ink-muted">{{ $storeSettings['opening_hours'] }}</p>
                                @if ($directionsUrl)
                                    <x-button :href="$directionsUrl" variant="outline" size="sm" target="_blank" rel="noopener" class="mt-3.5">
                                        Petunjuk Arah
                                        <x-icon name="arrow-up-right" class="w-3.5 h-3.5" />
                                    </x-button>
                                @endif
                            </div>
                        </div>

                        <div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <x-form.field label="Nama Pengambil" for="pickup_name">
                                    <x-form.input name="pickup_name" :value="old('pickup_name', $currentUser['name'] ?? '')" required autocomplete="name" />
                                </x-form.field>

                                <x-form.field label="Nomor HP Pengambil" for="pickup_phone">
                                    <x-form.input type="tel" name="pickup_phone" :value="old('pickup_phone', $currentUser['phone'] ?? '')" required autocomplete="tel" placeholder="08xx-xxxx-xxxx" />
                                </x-form.field>
                            </div>
                            <p class="mt-2 text-xs text-ink-muted">Ganti kalau yang datang orang lain, misal tukang atau sopir.</p>
                        </div>

                        <x-form.field label="Tanggal Ambil" for="pickup_date">
                            <x-select
                                id="pickup_date"
                                name="pickup_date"
                                :options="$dateOptions"
                                :selected="old('pickup_date', '')"
                                placeholder="Pilih tanggal"
                                :required="true"
                                :hasError="$errors->has('pickup_date')"
                            />
                        </x-form.field>
                    </fieldset>
                </x-card>

                <x-card title="Pembayaran">
                    <div class="flex items-start gap-4">
                        <x-icon-circle name="receipt" />
                        <div class="min-w-0 text-sm">
                            <p class="heading-card">Transfer {{ $storeSettings['bank_name'] }}</p>
                            <p class="mt-1 text-ink-muted">Bayar dalam {{ $storeSettings['payment_deadline_hours'] }} jam. Nomor rekening tampil setelah pesanan dibuat.</p>
                        </div>
                    </div>
                </x-card>
            </div>

            <x-panel class="lg:col-span-5 lg:sticky lg:top-24">
                <h2 class="heading-card">Ringkasan</h2>

                <ul class="mt-4 divide-y divide-line">
                    @foreach ($items as $item)
                        <li class="flex items-center gap-3 py-3.5">
                            <x-thumbnail :src="$item['image']" :size="112" class="h-14 w-14" />
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium text-ink">{{ $item['name'] }}</p>
                                @if ($item['label'] !== '')
                                    <p class="truncate text-xs text-ink-muted">{{ $item['label'] }}</p>
                                @endif
                                <p class="text-xs text-ink-muted tabular-nums">
                                    {{ $item['quantity'] }} {{ $item['unit'] }} &times; @rupiah($item['price'])
                                </p>
                            </div>
                            <p class="shrink-0 text-sm font-semibold text-ink tabular-nums">@rupiah($item['subtotal'])</p>
                        </li>
                    @endforeach
                </ul>

                <x-form.field label="Catatan untuk toko" for="note" :optional="true" class="border-t border-line py-4">
                    <x-form.input name="note" :value="old('note')" maxlength="255" placeholder="Misal: tolong kirim pagi" />
                </x-form.field>

                <dl class="space-y-4 border-y border-line py-5">
                    <x-summary-row label="Subtotal">@rupiah($subtotal)</x-summary-row>
                    <x-summary-row label="Ongkir">
                        <x-slot:hint x-show="estimateText" x-text="estimateText" x-cloak></x-slot:hint>
                        <span x-text="shippingText">{{ $isDelivery ? 'Pilih alamat' : 'Gratis' }}</span>
                    </x-summary-row>
                </dl>

                <dl class="mt-5">
                    <x-summary-row label="Total" :total="true"><span x-text="totalText">@rupiah($subtotal)</span></x-summary-row>
                </dl>

                <x-button type="submit" size="lg" data-loading-text="Membuat Pesanan..." class="mt-6 w-full">Buat Pesanan</x-button>
            </x-panel>
        </form>
    </x-page>
</x-layouts.store>
