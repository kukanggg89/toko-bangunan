@use('App\Support\Kilometer')
@use('App\Support\Rupiah')

@php
    $storeDetails = [
        ['icon' => 'map-pin', 'label' => 'Alamat', 'value' => $storeSettings['store_address']],
        ['icon' => 'clock', 'label' => 'Jam buka', 'value' => $storeSettings['opening_hours']],
        ['icon' => 'phone', 'label' => 'Telepon / WhatsApp', 'value' => $storeSettings['store_phone']],
    ];
@endphp

<x-layouts.store :title="'Pengiriman & Kontak'">
    <x-layouts.page>
        <h1 class="heading-page pb-8">Pengiriman & Kontak Toko</h1>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-start">
            <x-card.panel class="lg:col-span-5">
                @if ($storePoint)
                    <div
                        x-data="storeMap(@js($storePoint))"
                        class="pin-map relative isolate z-0 h-56 sm:h-64 overflow-hidden rounded-2xl bg-surface ring-1 ring-line"
                        role="img"
                        aria-label="Peta lokasi {{ $storeSettings['store_name'] }}"
                    ></div>
                @endif

                <h2 @class(['heading-section', 'mt-6' => $storePoint])>{{ $storeSettings['store_name'] }}</h2>

                <dl class="mt-5 space-y-4 text-sm">
                    @foreach ($storeDetails as $detail)
                        <div class="flex items-start gap-3.5">
                            <x-icon.circle :name="$detail['icon']" tone="accent" />
                            <div>
                                <dt class="font-medium text-ink">{{ $detail['label'] }}</dt>
                                <dd class="mt-0.5 text-ink-muted tabular-nums">{{ $detail['value'] }}</dd>
                            </div>
                        </div>
                    @endforeach
                </dl>

                @if ($directionsUrl)
                    <x-button :href="$directionsUrl" variant="outline" trailingIcon="arrow-up-right" target="_blank" rel="noopener" class="mt-6 w-full">Petunjuk arah</x-button>
                @endif
            </x-card.panel>

            <div class="lg:col-span-7 space-y-12">
                <section aria-labelledby="ongkir">
                    <h2 id="ongkir" class="scroll-mt-28 heading-subpage">Ongkos kirim per jarak</h2>
                    @if ($rates === [])
                        <p class="mt-1.5 text-sm text-ink-muted">Pengiriman belum tersedia. Barang bisa diambil langsung di toko.</p>
                    @else
                        <p class="mt-1.5 mb-5 text-sm text-ink-muted">Jarak dihitung lurus dari toko ke titik alamat.</p>

                        <ul class="grid grid-cols-2 gap-3">
                            @foreach ($rates as $rate)
                                @php($fromKm = $loop->first ? 0 : $rates[$loop->index - 1]['max_km'])
                                <li class="rounded-2xl bg-surface p-4 sm:p-5">
                                    <p class="text-sm font-medium text-ink tabular-nums">
                                        {{ Kilometer::format($fromKm) }} - {{ Kilometer::format($rate['max_km']) }} km
                                    </p>
                                    <p class="mt-2 font-display text-xl sm:text-2xl font-medium text-ink tabular-nums">
                                        {{ $rate['fee'] === 0 ? 'Gratis' : Rupiah::format($rate['fee']) }}
                                    </p>
                                    <p class="mt-1 text-xs text-ink-muted">Estimasi {{ $rate['days'] }} hari</p>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>

                <section aria-labelledby="ketentuan">
                    <h2 id="ketentuan" class="heading-subpage">Ketentuan pesanan</h2>
                    <ul class="mt-4 space-y-2.5 text-sm text-ink-muted list-disc pl-5 leading-relaxed">
                        <li>Transfer ke {{ $storeSettings['bank_name'] }} a.n. {{ $storeSettings['bank_account_holder'] }} paling lambat {{ $storeSettings['payment_deadline_hours'] }} jam setelah pesan.</li>
                        <li>Pesanan bisa dibatalkan sendiri sebelum dibayar.</li>
                        <li>Pesanan yang sudah dikirim tidak bisa dibatalkan.</li>
                    </ul>
                </section>
            </div>
        </div>
    </x-layouts.page>
</x-layouts.store>
