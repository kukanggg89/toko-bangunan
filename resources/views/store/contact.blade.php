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
                <h2 id="zona" class="scroll-mt-28 heading-subpage">
                    Ongkos Kirim per Wilayah
                </h2>
                <p class="mt-1.5 mb-5 text-sm text-ink-muted">Diantar mobil toko. Satu tarif per wilayah, berapa pun jumlah belanjaannya.</p>

                <div class="space-y-3">
                    @foreach ($zones as $zone)
                        <div class="card-float-hover rounded-2xl px-5 sm:px-7 py-4 sm:py-5 flex items-center justify-between gap-4">
                            <div class="min-w-0">
                                <p class="font-display text-base sm:text-lg font-medium text-ink">{{ $zone['name'] }}</p>
                                <p class="text-xs text-ink-muted">Estimasi {{ $zone['estimated_days'] }} hari kerja</p>
                            </div>
                            <p class="font-display text-xl sm:text-2xl font-medium text-ink tabular-nums shrink-0">
                                @rupiah($zone['fee'])
                            </p>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </x-page>
</x-layouts.store>
