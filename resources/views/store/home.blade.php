<x-layouts.store :title="'Beranda'" htmlClass="is-landing" :metaDescription="'Belanja bahan bangunan dengan stok tercatat dan pengiriman armada toko satu kota dari '.$storeSettings['store_name'].'.'">
    <x-home.hero :stats="$stats" />

    <x-home.brand-marquee />

    <x-home.featured-products :products="$products" :categories="$globalCategories" />

    <section id="kalkulator-material" data-reveal-group class="scroll-mt-24 page-gutter max-w-7xl py-12 sm:py-16">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-14 items-start">
            <div class="lg:col-span-6" data-reveal-item="left">
                <x-home.material-calculator />
            </div>

            <div class="lg:col-span-6 lg:pt-2" data-reveal-item="right">
                <h2 class="heading-page">Kenapa {{ $storeSettings['store_name'] }}</h2>
                <p class="mt-3 text-sm sm:text-md leading-relaxed text-ink-muted max-w-md">
                    Proses pesan sampai pengiriman armada satu kota dibuat jelas sejak awal.
                </p>

                <x-home.reasons :paymentDeadlineHours="$storeSettings['payment_deadline_hours']" />
            </div>
        </div>
    </section>

    <x-home.cta-banner />
</x-layouts.store>
