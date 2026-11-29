@use('App\Support\Kilometer')
@use('App\Support\Rupiah')

<x-layouts.store :title="'Kontak & Layanan Pengiriman'">
    <x-page>
        <h1 class="heading-page pb-8">Pengiriman & Kontak Toko</h1>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start">
            <div class="lg:col-span-5 space-y-6">
                <x-panel>
                    <div class="space-y-5 text-sm">
                        <h2 class="heading-section">{{ $storeSettings['store_name'] }}</h2>
                        <div class="flex items-start gap-3.5">
                            <x-icon-circle name="map-pin" tone="accent" />
                            <div>
                                <p class="font-medium text-ink">Alamat</p>
                                <p class="mt-0.5 text-ink-muted">{{ $storeSettings['store_address'] }}</p>
                            </div>
                        </div>
                        <div class="flex items-start gap-3.5">
                            <x-icon-circle name="clock" tone="accent" />
                            <div>
                                <p class="font-medium text-ink">Jam Operasional</p>
                                <p class="mt-0.5 text-ink-muted">{{ $storeSettings['opening_hours'] }}</p>
                            </div>
                        </div>
                        <div class="flex items-start gap-3.5">
                            <x-icon-circle name="phone" tone="accent" />
                            <div>
                                <p class="font-medium text-ink">Telepon / WhatsApp</p>
                                <p class="mt-0.5 text-ink-muted tabular-nums">{{ $storeSettings['store_phone'] }}</p>
                            </div>
                        </div>
                    </div>
                </x-panel>

                <x-card class="text-sm">
                    <h2 class="heading-section">Ketentuan Pemesanan</h2>
                    <ul class="mt-4 space-y-2.5 text-ink-muted list-disc pl-5 leading-relaxed">
                        <li>Transfer ke {{ $storeSettings['bank_name'] }} a.n. {{ $storeSettings['bank_account_holder'] }} maksimal {{ $storeSettings['payment_deadline_hours'] }} jam.</li>
                        <li>Pembatalan mandiri tersedia sebelum pembayaran dan stok langsung kembali.</li>
                        <li>Pesanan yang sudah dalam pengiriman tidak dapat dibatalkan.</li>
                    </ul>
                </x-card>
            </div>

            <div class="lg:col-span-7">
                <h2 id="ongkir" class="scroll-mt-28 heading-subpage">
                    Ongkos Kirim per Jarak
                </h2>
                @if ($rates === [])
                    <p class="mt-1.5 text-sm text-ink-muted">Pengiriman belum tersedia. Barang bisa diambil langsung di toko.</p>
                @else
                    <p class="mt-1.5 mb-5 text-sm text-ink-muted">Diantar armada toko. Jarak dihitung lurus dari toko ke titik alamat, berapa pun jumlah belanjaannya.</p>

                    <ul class="divide-y divide-line border-y border-line">
                        @foreach ($rates as $rate)
                            @php($from = $loop->first ? null : $rates[$loop->index - 1]['max_km'])
                            <li class="py-4 sm:py-5 flex items-center justify-between gap-4">
                                <div class="min-w-0">
                                    <p class="font-display text-base sm:text-lg font-medium text-ink tabular-nums">
                                        {{ $from === null ? 'Sampai '.Kilometer::format($rate['max_km']).' km' : Kilometer::format($from).' sampai '.Kilometer::format($rate['max_km']).' km' }}
                                    </p>
                                    <p class="text-xs text-ink-muted">Estimasi {{ $rate['days'] }} hari setelah pembayaran dikonfirmasi</p>
                                </div>
                                <p class="font-display text-xl sm:text-2xl font-medium text-ink tabular-nums shrink-0">
                                    {{ $rate['fee'] === 0 ? 'Gratis' : Rupiah::format($rate['fee']) }}
                                </p>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </x-page>
</x-layouts.store>
