<x-layouts.store :title="'Kontak & Layanan Pengiriman'">
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12">
        <div class="pb-8 max-w-2xl">
            <h1 class="font-display text-[clamp(1.85rem,3vw,2.6rem)] font-medium tracking-tight text-ink">
                Pengiriman & Kontak Toko
            </h1>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start">
            <div class="lg:col-span-5 space-y-6">
                <div class="rounded-[1.875rem] bg-surface p-2 ring-1 ring-line shadow-float">
                    <div class="rounded-[1.375rem] bg-canvas shadow-[0_1px_3px_rgba(24,24,27,0.06)] p-6 sm:p-7 space-y-5 text-sm">
                        <h2 class="font-display text-lg font-medium text-ink">{{ $storeSettings['store_name'] }}</h2>
                        <div class="flex items-start gap-3.5">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-surface text-accent">
                                <x-icon name="map-pin" class="w-5 h-5" />
                            </span>
                            <div>
                                <p class="font-medium text-ink">Alamat</p>
                                <p class="mt-0.5 text-ink-muted">{{ $storeSettings['store_address'] }}</p>
                            </div>
                        </div>
                        <div class="flex items-start gap-3.5">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-surface text-accent">
                                <x-icon name="clock" class="w-5 h-5" />
                            </span>
                            <div>
                                <p class="font-medium text-ink">Jam Operasional</p>
                                <p class="mt-0.5 text-ink-muted">{{ $storeSettings['opening_hours'] }}</p>
                            </div>
                        </div>
                        <div class="flex items-start gap-3.5">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-surface text-accent">
                                <x-icon name="phone" class="w-5 h-5" />
                            </span>
                            <div>
                                <p class="font-medium text-ink">Telepon / WhatsApp</p>
                                <p class="mt-0.5 text-ink-muted tabular-nums">{{ $storeSettings['store_phone'] }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card-float rounded-3xl p-6 sm:p-7 text-sm">
                    <h2 class="font-display text-lg font-medium text-ink">Ketentuan Pemesanan</h2>
                    <ul class="mt-4 space-y-2.5 text-ink-muted list-disc pl-5 leading-relaxed">
                        <li>Transfer ke {{ $storeSettings['bank_name'] }} a.n. {{ $storeSettings['bank_account_holder'] }} maksimal {{ $storeSettings['payment_deadline_hours'] }} jam.</li>
                        <li>Pembatalan mandiri tersedia sebelum pembayaran dan stok langsung kembali.</li>
                        <li>Pesanan yang sudah dalam pengiriman tidak dapat dibatalkan.</li>
                    </ul>
                </div>
            </div>

            <div class="lg:col-span-7">
                <h2 id="zona" class="scroll-mt-28 font-display text-xl sm:text-2xl font-medium tracking-tight text-ink">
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
                                Rp {{ number_format((int) $zone['fee'], 0, ',', '.') }}
                            </p>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>
</x-layouts.store>
