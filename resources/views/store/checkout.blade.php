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
        'meta' => 'Rp '.number_format((int) $z['fee'], 0, ',', '.').' · estimasi '.$z['estimated_days'].' hari kerja',
        'fee' => (int) $z['fee'],
        'days' => (int) $z['estimated_days'],
    ], $zones);
@endphp

<x-layouts.store :title="'Checkout Pesanan'">
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12">
        <div class="pb-7 flex flex-col sm:flex-row sm:items-end justify-between gap-3">
            <h1 class="font-display text-[clamp(1.85rem,3vw,2.6rem)] font-medium tracking-tight text-ink">
                Checkout
            </h1>
            <a href="{{ $isDirect ? route('catalog.show', $items[0]['product']['slug']) : route('cart.index') }}" class="inline-flex min-h-11 items-center gap-1.5 text-sm font-medium text-ink-muted hover:text-ink transition-colors self-start sm:self-auto">
                <x-icon name="arrow-left" class="w-4 h-4" />
                <span>{{ $isDirect ? 'Kembali ke produk' : 'Kembali ke keranjang' }}</span>
            </a>
        </div>

        <x-checkout-steps :current="2" class="mb-8" />

        <form action="{{ route('checkout.store') }}" method="POST" data-prevent-double class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            @csrf
            <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">
            @if ($isDirect)
                <input type="hidden" name="langsung" value="1">
            @endif

            <div class="lg:col-span-7 space-y-6">
                <div class="card-float overflow-hidden rounded-3xl">
                    <h2 class="border-b border-line px-5 sm:px-6 py-4 font-display text-base font-medium text-ink">Alamat Pengiriman</h2>

                    <div class="p-5 sm:p-6">
                        @if ($addresses !== [])
                            <div role="radiogroup" aria-label="Pilih alamat" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                @foreach ($addresses as $addr)
                                    <label class="group flex items-start gap-4 rounded-2xl border border-line p-4 sm:p-5 hover:border-ink/40 has-[:checked]:border-ink has-[:checked]:bg-surface/60 transition-colors">
                                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-surface text-ink group-has-[:checked]:bg-canvas">
                                            <x-icon name="map-pin" class="w-5 h-5" />
                                        </span>
                                        <span class="min-w-0 flex-1 text-sm">
                                            <span class="block font-display text-base font-medium text-ink">{{ $addr['label'] }}</span>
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
                                            class="mt-1 h-4 w-4 shrink-0 accent-[#18181B]"
                                        >
                                    </label>
                                @endforeach

                                <label class="group relative flex items-center gap-4 sm:flex-col sm:justify-center sm:gap-2.5 rounded-2xl border border-dashed border-ink/25 p-4 sm:p-5 hover:border-ink/50 has-[:checked]:border-solid has-[:checked]:border-ink has-[:checked]:bg-surface/60 transition-colors">
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-surface text-ink group-has-[:checked]:bg-canvas">
                                        <x-icon name="plus" class="w-5 h-5" />
                                    </span>
                                    <span class="flex-1 sm:flex-none text-sm font-medium text-ink">Alamat baru</span>
                                    <input type="radio" name="saved_address_id" value="new" @checked($selectedAddressId === 'new') class="h-4 w-4 shrink-0 accent-[#18181B] sm:absolute sm:right-5 sm:top-6">
                                </label>
                            </div>
                        @endif

                        <div data-new-address-fields class="{{ $showAddressFields ? '' : 'hidden' }} {{ $addresses !== [] ? 'mt-5' : '' }} space-y-5">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label for="recipient_name" class="block text-sm text-ink mb-1.5">Nama Penerima</label>
                                    <input
                                        id="recipient_name"
                                        type="text"
                                        name="recipient_name"
                                        value="{{ $recipientName }}"
                                        required
                                        autocomplete="name"
                                        class="w-full h-11 rounded-xl border {{ $errors->has('recipient_name') ? 'border-[#991B1B]' : 'border-ink/20' }} bg-canvas px-3.5 text-sm text-ink focus:border-ink focus:outline-none"
                                    >
                                    @error('recipient_name')
                                        <p class="mt-1 text-xs font-medium text-[#991B1B]">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label for="recipient_phone" class="block text-sm text-ink mb-1.5">Telepon / WhatsApp</label>
                                    <input
                                        id="recipient_phone"
                                        type="tel"
                                        name="recipient_phone"
                                        value="{{ $recipientPhone }}"
                                        required
                                        autocomplete="tel"
                                        placeholder="08xx-xxxx-xxxx"
                                        class="w-full h-11 rounded-xl border {{ $errors->has('recipient_phone') ? 'border-[#991B1B]' : 'border-ink/20' }} bg-canvas px-3.5 text-sm text-ink focus:border-ink focus:outline-none"
                                    >
                                    @error('recipient_phone')
                                        <p class="mt-1 text-xs font-medium text-[#991B1B]">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>

                            <div>
                                <label for="shipping_zone_id" class="block text-sm text-ink mb-1.5">Wilayah Pengiriman</label>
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
                                @error('shipping_zone_id')
                                    <p class="mt-1 text-xs font-medium text-[#991B1B]">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="street" class="block text-sm text-ink mb-1.5">Alamat Lengkap</label>
                                <textarea
                                    id="street"
                                    name="street"
                                    rows="3"
                                    required
                                    autocomplete="street-address"
                                    placeholder="Jalan, blok, RT/RW, kelurahan"
                                    class="w-full rounded-xl border {{ $errors->has('street') ? 'border-[#991B1B]' : 'border-ink/20' }} bg-canvas p-3.5 text-sm text-ink focus:border-ink focus:outline-none"
                                >{{ $street }}</textarea>
                                @error('street')
                                    <p class="mt-1 text-xs font-medium text-[#991B1B]">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="address_notes" class="block text-sm text-ink mb-1.5">Patokan <span class="text-ink-muted">(opsional)</span></label>
                                <input
                                    id="address_notes"
                                    type="text"
                                    name="address_notes"
                                    value="{{ $addressNotes }}"
                                    placeholder="Misal: pagar hitam"
                                    class="w-full h-11 rounded-xl border border-ink/20 bg-canvas px-3.5 text-sm text-ink focus:border-ink focus:outline-none"
                                >
                            </div>

                            <label class="flex min-h-11 items-center gap-2.5 text-sm text-ink">
                                <input type="checkbox" name="save_address" value="1" @checked(old('save_address')) class="h-4 w-4 accent-[#18181B]">
                                <span>Simpan alamat ini</span>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="card-float overflow-hidden rounded-3xl">
                    <h2 class="border-b border-line px-5 sm:px-6 py-4 font-display text-base font-medium text-ink">Pembayaran</h2>
                    <div class="flex items-start gap-4 p-5 sm:p-6">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-surface text-ink">
                            <x-icon name="receipt" class="w-5 h-5" />
                        </span>
                        <div class="min-w-0 text-sm">
                            <p class="font-display text-base font-medium text-ink">Transfer {{ $storeSettings['bank_name'] }}</p>
                            <p class="mt-1 text-ink-muted">Bayar dalam {{ $storeSettings['payment_deadline_hours'] }} jam. Nomor rekening tampil setelah pesanan dibuat.</p>
                        </div>
                    </div>
                </div>
            </div>

            <aside class="lg:col-span-5 lg:sticky lg:top-24 rounded-[1.875rem] bg-surface p-2 ring-1 ring-line shadow-float">
                <div class="rounded-[1.375rem] bg-canvas p-5 sm:p-6 shadow-[0_1px_3px_rgba(24,24,27,0.06)]">
                    <h2 class="font-display text-base font-medium text-ink">Ringkasan</h2>

                    <ul class="mt-4 divide-y divide-line">
                        @foreach ($items as $item)
                            <li class="flex items-center gap-3 py-3.5">
                                <div class="h-14 w-14 shrink-0 overflow-hidden rounded-xl bg-surface">
                                    <x-picture
                                        :src="$item['product']['image']"
                                        alt=""
                                        width="112"
                                        height="112"
                                        class="h-full w-full object-cover"
                                    />
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-medium text-ink">{{ \App\Support\ProductCatalog::title($item['product']) }}</p>
                                    @if (\App\Support\ProductCatalog::variantLabel($item['product']) !== '')
                                        <p class="truncate text-xs text-ink-muted">{{ \App\Support\ProductCatalog::variantLabel($item['product']) }}</p>
                                    @endif
                                    <p class="text-xs text-ink-muted tabular-nums">
                                        {{ $item['quantity'] }} {{ $item['product']['unit'] }} &times; Rp {{ number_format((int) $item['product']['price'], 0, ',', '.') }}
                                    </p>
                                </div>
                                <p class="shrink-0 text-sm font-semibold text-ink tabular-nums">
                                    Rp {{ number_format((int) $item['subtotal'], 0, ',', '.') }}
                                </p>
                            </li>
                        @endforeach
                    </ul>

                    <div class="border-t border-line py-4">
                        <label for="note" class="block text-sm text-ink mb-1.5">Catatan untuk toko <span class="text-ink-muted">(opsional)</span></label>
                        <input
                            id="note"
                            type="text"
                            name="note"
                            value="{{ old('note') }}"
                            placeholder="Misal: tolong kirim pagi"
                            class="w-full h-11 rounded-xl border border-ink/20 bg-canvas px-3.5 text-sm text-ink focus:border-ink focus:outline-none"
                        >
                    </div>

                    <dl class="space-y-4 border-y border-line py-5">
                        <div class="flex items-baseline justify-between gap-2">
                            <dt class="text-[15px] text-ink-muted">Subtotal</dt>
                            <dd data-checkout-subtotal="{{ $subtotal }}" class="text-base font-semibold text-ink tabular-nums">
                                Rp {{ number_format((int) $subtotal, 0, ',', '.') }}
                            </dd>
                        </div>
                        <div class="flex items-baseline justify-between gap-2">
                            <dt class="text-[15px] text-ink-muted">Ongkir</dt>
                            <dd data-checkout-shipping class="text-base font-semibold text-ink tabular-nums">Pilih wilayah dulu</dd>
                        </div>
                    </dl>

                    <div class="mt-5 flex items-baseline justify-between gap-2">
                        <span class="text-base font-medium text-ink">Total</span>
                        <span data-checkout-total class="font-display text-2xl font-semibold text-ink tabular-nums">
                            Rp {{ number_format((int) $subtotal, 0, ',', '.') }}
                        </span>
                    </div>

                    <button
                        type="submit"
                        data-loading-text="Membuat Pesanan..."
                        class="btn-press mt-6 w-full min-h-12 rounded-full bg-ink px-6 py-3.5 text-sm font-medium text-white hover:bg-[#27272A]"
                    >
                        Buat Pesanan
                    </button>
                </div>
            </aside>
        </form>
    </section>
</x-layouts.store>
