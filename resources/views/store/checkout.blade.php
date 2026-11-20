@php
    $selectedZoneId = old('shipping_zone_id', $defaultAddress['shipping_zone_id'] ?? '');
    $recipientName = old('recipient_name', $defaultAddress['recipient_name'] ?? ($currentUser['name'] ?? ''));
    $recipientPhone = old('recipient_phone', $defaultAddress['phone'] ?? ($currentUser['phone'] ?? ''));
    $street = old('street', $defaultAddress['street'] ?? '');
    $addressNotes = old('address_notes', $defaultAddress['notes'] ?? '');
    $zoneOptions = array_map(fn (array $z): array => [
        'value' => (string) $z['id'],
        'label' => $z['name'].' · Rp '.number_format((int) $z['fee'], 0, ',', '.'),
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
            <a href="{{ route('cart.index') }}" class="inline-flex min-h-11 items-center gap-1.5 text-sm font-medium text-ink-muted hover:text-ink transition-colors self-start sm:self-auto">
                <x-icon name="arrow-left" class="w-4 h-4" />
                <span>Kembali ke keranjang</span>
            </a>
        </div>

        <form action="{{ route('checkout.store') }}" method="POST" data-prevent-double class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            @csrf
            <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">

            <div class="lg:col-span-7 space-y-6">
                @if ($addresses !== [])
                    <div class="card-float rounded-3xl p-6 sm:p-7">
                        <h2 class="font-display text-lg font-medium text-ink">Alamat Tersimpan</h2>
                        <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-3">
                            @foreach ($addresses as $addr)
                                <label class="flex items-start gap-3 rounded-2xl border border-ink/15 bg-canvas p-4 hover:border-ink/40 has-[:checked]:border-ink has-[:checked]:bg-surface/60 transition-colors">
                                    <input
                                        type="radio"
                                        name="saved_address_id"
                                        value="{{ $addr['id'] }}"
                                        data-recipient="{{ $addr['recipient_name'] }}"
                                        data-phone="{{ $addr['phone'] }}"
                                        data-street="{{ $addr['street'] }}"
                                        data-notes="{{ $addr['notes'] ?? '' }}"
                                        data-zone-id="{{ $addr['shipping_zone_id'] }}"
                                        @checked($loop->first)
                                        class="mt-1 h-4 w-4 accent-[#18181B]"
                                    >
                                    <div class="text-sm">
                                        <p class="font-display font-medium text-ink">{{ $addr['label'] }}</p>
                                        <p class="mt-0.5 text-ink">{{ $addr['recipient_name'] }} · {{ $addr['phone'] }}</p>
                                        <p class="mt-1 text-xs text-ink-muted leading-relaxed">{{ $addr['street'] }}</p>
                                    </div>
                                </label>
                            @endforeach

                            <label class="flex items-center gap-3 rounded-2xl border border-ink/15 bg-canvas p-4 hover:border-ink/40 has-[:checked]:border-ink has-[:checked]:bg-surface/60 transition-colors">
                                <input type="radio" name="saved_address_id" value="new" class="h-4 w-4 accent-[#18181B]">
                                <span class="text-sm font-medium text-ink">Alamat baru</span>
                            </label>
                        </div>
                    </div>
                @endif

                <div class="card-float rounded-3xl p-6 sm:p-7 space-y-5">
                    <h2 class="font-display text-lg font-medium text-ink">Detail Pengiriman</h2>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="recipient_name" class="block text-sm font-medium text-ink mb-1.5">Nama Penerima</label>
                            <input
                                id="recipient_name"
                                type="text"
                                name="recipient_name"
                                value="{{ $recipientName }}"
                                required
                                placeholder="Nama penerima"
                                class="w-full h-11 rounded-xl border {{ $errors->has('recipient_name') ? 'border-[#991B1B]' : 'border-ink/20' }} bg-canvas px-3.5 text-sm text-ink focus:border-ink focus:outline-none"
                            >
                            @error('recipient_name')
                                <p class="mt-1 text-xs font-medium text-[#991B1B]">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="recipient_phone" class="block text-sm font-medium text-ink mb-1.5">Telepon / WhatsApp</label>
                            <input
                                id="recipient_phone"
                                type="tel"
                                name="recipient_phone"
                                value="{{ $recipientPhone }}"
                                required
                                placeholder="08xx-xxxx-xxxx"
                                class="w-full h-11 rounded-xl border {{ $errors->has('recipient_phone') ? 'border-[#991B1B]' : 'border-ink/20' }} bg-canvas px-3.5 text-sm text-ink focus:border-ink focus:outline-none"
                            >
                            @error('recipient_phone')
                                <p class="mt-1 text-xs font-medium text-[#991B1B]">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label for="shipping_zone_id" class="block text-sm font-medium text-ink mb-1.5">Zona Wilayah (Satu Kota)</label>
                        <x-select
                            id="shipping_zone_id"
                            name="shipping_zone_id"
                            :options="$zoneOptions"
                            :selected="$selectedZoneId"
                            placeholder="Pilih zona wilayah pengiriman"
                            selectAttr="data-zone-select"
                            :required="true"
                            :hasError="$errors->has('shipping_zone_id')"
                        />
                        <p data-checkout-eta class="mt-1.5 text-xs text-ink-muted">Pilih zona untuk melihat estimasi kirim.</p>
                        @error('shipping_zone_id')
                            <p class="mt-1 text-xs font-medium text-[#991B1B]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="street" class="block text-sm font-medium text-ink mb-1.5">Alamat Lengkap</label>
                        <textarea
                            id="street"
                            name="street"
                            rows="3"
                            required
                            placeholder="Nama jalan, blok, RT/RW, dan kelurahan"
                            class="w-full rounded-xl border {{ $errors->has('street') ? 'border-[#991B1B]' : 'border-ink/20' }} bg-canvas p-3.5 text-sm text-ink focus:border-ink focus:outline-none"
                        >{{ $street }}</textarea>
                        @error('street')
                            <p class="mt-1 text-xs font-medium text-[#991B1B]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="address_notes" class="block text-sm font-medium text-ink mb-1.5">Patokan (Opsional)</label>
                            <input
                                id="address_notes"
                                type="text"
                                name="address_notes"
                                value="{{ $addressNotes }}"
                                placeholder="Misal: pagar hitam, akses pickup"
                                class="w-full h-11 rounded-xl border border-ink/20 bg-canvas px-3.5 text-sm text-ink focus:border-ink focus:outline-none"
                            >
                        </div>

                        <div>
                            <label for="note" class="block text-sm font-medium text-ink mb-1.5">Catatan (Opsional)</label>
                            <input
                                id="note"
                                type="text"
                                name="note"
                                value="{{ old('note') }}"
                                placeholder="Misal: kirim pagi"
                                class="w-full h-11 rounded-xl border border-ink/20 bg-canvas px-3.5 text-sm text-ink focus:border-ink focus:outline-none"
                            >
                        </div>
                    </div>

                    <label class="flex items-center gap-2.5 pt-1 text-sm text-ink">
                        <input type="checkbox" name="save_address" value="1" class="h-4 w-4 accent-[#18181B]">
                        <span>Simpan alamat untuk pesanan berikutnya</span>
                    </label>
                </div>

                <div class="rounded-3xl bg-surface p-5 flex items-center gap-3.5 text-sm">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-canvas text-accent">
                        <x-icon name="receipt" class="w-5 h-5" />
                    </span>
                    <div>
                        <p class="font-display font-medium text-ink">Transfer {{ $storeSettings['bank_name'] }} · Batas {{ $storeSettings['payment_deadline_hours'] }} jam</p>
                        <p class="text-ink-muted">Nomor rekening dan form unggah bukti muncul setelah pesanan dibuat.</p>
                    </div>
                </div>
            </div>

            <aside class="lg:col-span-5 rounded-3xl bg-surface p-6 sm:p-7 lg:sticky lg:top-24">
                <h2 class="font-display text-xl font-medium text-ink">Ringkasan</h2>

                <ul class="mt-4 divide-y divide-line/80">
                    @foreach ($items as $item)
                        <li class="py-3.5 flex items-center justify-between gap-3 text-sm">
                            <div class="min-w-0">
                                <p class="font-medium text-ink truncate">{{ $item['product']['name'] }}</p>
                                <p class="text-xs text-ink-muted tabular-nums">
                                    {{ $item['quantity'] }} {{ $item['product']['unit'] }} &times; Rp {{ number_format((int) $item['product']['price'], 0, ',', '.') }}
                                </p>
                            </div>
                            <p class="font-medium text-ink tabular-nums shrink-0">
                                Rp {{ number_format((int) $item['subtotal'], 0, ',', '.') }}
                            </p>
                        </li>
                    @endforeach
                </ul>

                <dl class="mt-4 space-y-2.5 border-t border-line pt-4 text-sm">
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-ink-muted">Subtotal</dt>
                        <dd data-checkout-subtotal="{{ $subtotal }}" class="font-medium text-ink tabular-nums">
                            Rp {{ number_format((int) $subtotal, 0, ',', '.') }}
                        </dd>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-ink-muted">Ongkir</dt>
                        <dd data-checkout-shipping class="font-medium text-ink tabular-nums">Pilih zona dulu</dd>
                    </div>
                </dl>

                <div class="mt-4 flex items-baseline justify-between gap-2 border-t border-line pt-4">
                    <span class="font-display text-base font-medium text-ink">Total</span>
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
            </aside>
        </form>
    </section>
</x-layouts.store>
