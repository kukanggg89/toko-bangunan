@use('App\Support\ProductCatalog')
@use('App\Support\Rupiah')

@php
    $selectedZoneId = old('shipping_zone_id', $defaultAddress['shipping_zone_id'] ?? '');
    $recipientName = old('recipient_name', $defaultAddress['recipient_name'] ?? ($currentUser['name'] ?? ''));
    $recipientPhone = old('recipient_phone', $defaultAddress['phone'] ?? ($currentUser['phone'] ?? ''));
    $street = old('street', $defaultAddress['street'] ?? '');
    $addressNotes = old('address_notes', $defaultAddress['notes'] ?? '');
    $selectedAddressId = old('saved_address_id', $addresses[0]['id'] ?? 'new');
    $showAddressFields = $addresses === [] || (string) $selectedAddressId === 'new' || $errors->hasAny(['recipient_name', 'recipient_phone', 'shipping_zone_id', 'street']);
    $zoneOptions = array_map(fn (array $z): array => [
        'value' => (string) $z['id'],
        'label' => $z['name'],
        'title' => $z['name'],
        'meta' => Rupiah::format($z['fee']).' · estimasi '.$z['estimated_days'].' hari kerja',
        'fee' => (int) $z['fee'],
        'days' => (int) $z['estimated_days'],
    ], $zones);
@endphp

<x-layouts.store :title="'Checkout Pesanan'">
    <x-page>
        <x-page-header title="Checkout">
            <x-subtle-link :href="$isDirect ? route('catalog.show', $items[0]['product']['slug']) : route('cart.index')" icon="arrow-left">
                {{ $isDirect ? 'Kembali ke produk' : 'Kembali ke keranjang' }}
            </x-subtle-link>
        </x-page-header>

        <x-checkout-steps :current="2" class="mb-8" />

        <form action="{{ route('checkout.store') }}" method="POST" data-prevent-double class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            @csrf
            <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">
            @if ($isDirect)
                <input type="hidden" name="langsung" value="1">
            @endif

            <div class="lg:col-span-7 space-y-6">
                <x-card title="Alamat Pengiriman">
                    @if ($addresses !== [])
                        <div role="radiogroup" aria-label="Pilih alamat" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            @foreach ($addresses as $addr)
                                <label class="group flex items-start gap-4 rounded-2xl border border-line p-4 sm:p-5 hover:border-ink/40 has-[:checked]:border-ink has-[:checked]:bg-surface/60 has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-accent transition-colors">
                                    <x-icon-circle name="map-pin" class="group-has-[:checked]:bg-canvas" />
                                    <span class="min-w-0 flex-1 text-sm">
                                        <span class="block heading-card">{{ $addr['label'] }}</span>
                                        <span class="mt-1 block font-medium text-ink">{{ $addr['recipient_name'] }}</span>
                                        <span class="mt-0.5 block text-ink-muted">{{ $addr['street'] }}</span>
                                        <span class="mt-0.5 block text-ink-muted tabular-nums">{{ $addr['phone'] }}</span>
                                    </span>
                                    <input
                                        type="radio"
                                        name="saved_address_id"
                                        value="{{ $addr['id'] }}"
                                        data-recipient="{{ $addr['recipient_name'] }}"
                                        data-phone="{{ $addr['phone'] }}"
                                        data-street="{{ $addr['street'] }}"
                                        data-notes="{{ $addr['notes'] ?? '' }}"
                                        data-zone-id="{{ $addr['shipping_zone_id'] }}"
                                        @checked((string) $selectedAddressId === (string) $addr['id'])
                                        class="sr-only"
                                    >
                                    <span class="mt-1"><span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full border border-control bg-canvas transition-colors group-has-[:checked]:border-ink" aria-hidden="true"><span class="h-2.5 w-2.5 rounded-full bg-ink opacity-0 transition-opacity group-has-[:checked]:opacity-100"></span></span></span>
                                </label>
                            @endforeach

                            <label class="group relative flex items-center gap-4 sm:flex-col sm:justify-center sm:gap-2.5 rounded-2xl border border-dashed border-ink/25 p-4 sm:p-5 hover:border-ink/50 has-[:checked]:border-solid has-[:checked]:border-ink has-[:checked]:bg-surface/60 has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-accent transition-colors">
                                <x-icon-circle name="plus" class="group-has-[:checked]:bg-canvas" />
                                <span class="flex-1 sm:flex-none text-sm font-medium text-ink">Alamat baru</span>
                                <input type="radio" name="saved_address_id" value="new" @checked($selectedAddressId === 'new') class="sr-only">
                                <span class="sm:absolute sm:right-5 sm:top-6"><span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full border border-control bg-canvas transition-colors group-has-[:checked]:border-ink" aria-hidden="true"><span class="h-2.5 w-2.5 rounded-full bg-ink opacity-0 transition-opacity group-has-[:checked]:opacity-100"></span></span></span>
                            </label>
                        </div>
                    @endif

                    <div data-new-address-fields class="{{ $showAddressFields ? '' : 'hidden' }} {{ $addresses !== [] ? 'mt-5' : '' }} space-y-5">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <x-form.field label="Nama Penerima" for="recipient_name">
                                <x-form.input name="recipient_name" :value="$recipientName" required autocomplete="name" />
                            </x-form.field>

                            <x-form.field label="Telepon / WhatsApp" for="recipient_phone">
                                <x-form.input type="tel" name="recipient_phone" :value="$recipientPhone" required autocomplete="tel" placeholder="08xx-xxxx-xxxx" />
                            </x-form.field>
                        </div>

                        <x-form.field label="Wilayah Pengiriman" for="shipping_zone_id">
                            <x-select
                                id="shipping_zone_id"
                                name="shipping_zone_id"
                                :options="$zoneOptions"
                                :selected="$selectedZoneId"
                                placeholder="Pilih wilayah"
                                selectAttr="data-zone-select"
                                :required="true"
                                :hasError="$errors->has('shipping_zone_id')"
                            />
                        </x-form.field>

                        <x-form.field label="Alamat Lengkap" for="street">
                            <x-form.textarea name="street" :value="$street" rows="3" required autocomplete="street-address" placeholder="Jalan, blok, RT/RW, kelurahan" />
                        </x-form.field>

                        <x-form.field label="Patokan" for="address_notes" :optional="true">
                            <x-form.input name="address_notes" :value="$addressNotes" placeholder="Misal: pagar hitam" />
                        </x-form.field>

                        <x-form.checkbox name="save_address" :checked="old('save_address')">Simpan alamat ini</x-form.checkbox>
                    </div>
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
                        @php($variantLabel = ProductCatalog::variantLabel($item['product']))
                        <li class="flex items-center gap-3 py-3.5">
                            <x-thumbnail :src="$item['product']['image']" :size="112" class="h-14 w-14" />
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium text-ink">{{ ProductCatalog::title($item['product']) }}</p>
                                @if ($variantLabel !== '')
                                    <p class="truncate text-xs text-ink-muted">{{ $variantLabel }}</p>
                                @endif
                                <p class="text-xs text-ink-muted tabular-nums">
                                    {{ $item['quantity'] }} {{ $item['product']['unit'] }} &times; @rupiah($item['product']['price'])
                                </p>
                            </div>
                            <p class="shrink-0 text-sm font-semibold text-ink tabular-nums">@rupiah($item['subtotal'])</p>
                        </li>
                    @endforeach
                </ul>

                <x-form.field label="Catatan untuk toko" for="note" :optional="true" class="border-t border-line py-4">
                    <x-form.input name="note" :value="old('note')" placeholder="Misal: tolong kirim pagi" />
                </x-form.field>

                <dl class="space-y-4 border-y border-line py-5">
                    <x-summary-row label="Subtotal" :data-checkout-subtotal="$subtotal">@rupiah($subtotal)</x-summary-row>
                    <x-summary-row label="Ongkir" data-checkout-shipping>Pilih wilayah dulu</x-summary-row>
                </dl>

                <dl class="mt-5">
                    <x-summary-row label="Total" :total="true" data-checkout-total>@rupiah($subtotal)</x-summary-row>
                </dl>

                <x-button type="submit" size="lg" data-loading-text="Membuat Pesanan..." class="mt-6 w-full">Buat Pesanan</x-button>
            </x-panel>
        </form>
    </x-page>
</x-layouts.store>
