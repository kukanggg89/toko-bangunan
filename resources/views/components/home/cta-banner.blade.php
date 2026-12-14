<section data-reveal-group class="page-gutter max-w-7xl pt-12 sm:pt-16 pb-4 sm:pb-12">
    <div data-reveal-item="scale" class="relative min-h-[320px] sm:min-h-[380px] flex items-end">
        <div class="absolute inset-0 overflow-hidden rounded-3xl bg-ink">
            <x-media.picture
                src="/images/banner-concrete.jpg"
                alt=""
                width="1280"
                height="853"
                loading="lazy"
                class="h-full w-full object-cover object-center opacity-60"
            />
            <div class="absolute inset-0 bg-gradient-to-t sm:bg-gradient-to-r from-night/90 via-night/60 sm:via-night/50 to-night/10 sm:to-transparent"></div>
        </div>

        <div class="notch-tr hidden sm:block">
            <x-button.arrow :href="route('contact')">Hubungi toko</x-button.arrow>
        </div>

        <div class="relative z-10 p-7 sm:p-12 max-w-xl">
            <h2 class="font-display text-[clamp(1.8rem,3.4vw,2.75rem)] font-medium leading-[1.12] tracking-tight text-white">
                Material Tepat, Renovasi Lebih Cepat.
            </h2>
            <x-button variant="light" :href="route('catalog.index')" class="mt-6">Buka katalog</x-button>
        </div>
    </div>
</section>
