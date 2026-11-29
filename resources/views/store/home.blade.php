@php
    $heroStats = [
        [$stats['brands'], 'Merek tersedia'],
        [$stats['products'], 'Produk di katalog'],
        [$stats['categories'], 'Kategori produk'],
        [$stats['variants'], 'Pilihan ukuran & warna'],
    ];
    $brands = [
        'Semen Gresik' => 'semen-gresik.svg',
        'Citicon' => 'citicon.webp',
        'Grand Elephant' => 'grand-elephant.webp',
        'Mortar Utama' => 'mortar-utama.webp',
        'Avian' => 'avian.svg',
        'Nippon Paint' => 'nippon-paint.webp',
        'Dulux' => 'dulux.webp',
        'Roman' => 'roman.webp',
        'Niro Granite' => 'niro-granite.svg',
        'Rucika' => 'rucika.webp',
        'Maspion' => 'maspion.svg',
        'Kencana' => 'kencana.webp',
        'TOTO' => 'toto.svg',
        'Penguin' => 'penguin.webp',
    ];
    $reasons = [
        [
            'title' => 'Stok terkunci saat checkout',
            'body' => 'Begitu pesanan dibuat, stok langsung dikurangi dan diamankan agar tidak terbeli orang lain selama menunggu transfer.',
        ],
        [
            'title' => 'Armada toko satu kota',
            'body' => 'Material berat seperti semen, besi, dan granit diantar langsung oleh armada toko dengan ongkir sesuai jarak yang tampil sebelum bayar.',
        ],
        [
            'title' => 'Batas transfer '.$storeSettings['payment_deadline_hours'].' jam',
            'body' => 'Transfer ke rekening resmi toko dan unggah bukti dari halaman pesanan. Lewat batas waktu, pesanan batal otomatis dan stok kembali.',
        ],
        [
            'title' => 'Batal mudah sebelum bayar',
            'body' => 'Berubah pikiran sebelum transfer? Batalkan pesanan langsung dari Detail Pesanan dalam satu klik.',
        ],
    ];
@endphp

<x-layouts.store :title="'Beranda'" htmlClass="is-landing" :metaDescription="'Belanja bahan bangunan dengan stok tercatat dan pengiriman armada toko satu kota dari '.$storeSettings['store_name'].'.'">
    <section class="min-h-[calc(100svh-4.5rem)] sm:min-h-[calc(100svh-5rem)] flex flex-col justify-center max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-16">
        <div class="text-center max-w-4xl mx-auto">
            <h1 data-hero-title class="font-display text-[clamp(2.25rem,4.6vw,4rem)] font-semibold leading-[1.02] tracking-[-0.035em] text-ink">
                Bangunan Lebih Kokoh<br class="hidden sm:inline"> dengan Material Pilihan
            </h1>
        </div>

        <div data-hero-visual class="hero-bento relative mt-7 sm:mt-10">
            <div class="absolute inset-0 overflow-hidden rounded-3xl bg-surface">
                <x-picture
                    src="/images/hero-house.jpg"
                    alt="Deretan rumah beton minimalis yang sedang dibangun"
                    width="1280"
                    height="680"
                    fetchpriority="high"
                    class="h-full w-full object-cover object-center"
                />
                <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-night/25 via-transparent to-transparent"></div>
            </div>

            <div class="notch-br">
                <x-arrow-button :href="route('catalog.index')">Belanja Sekarang</x-arrow-button>
            </div>
        </div>

        <dl class="mt-12 sm:mt-16 grid grid-cols-2 lg:grid-cols-4 gap-y-10 text-center lg:divide-x lg:divide-line">
            @foreach ($heroStats as [$statValue, $statLabel])
                <div data-hero-stat class="flex flex-col-reverse gap-3">
                    <dt class="text-sm text-ink-muted">{{ $statLabel }}</dt>
                    <dd class="font-display text-3xl sm:text-[2.6rem] font-semibold leading-none text-ink tabular-nums">{{ $statValue }}</dd>
                </div>
            @endforeach
        </dl>
    </section>

    <section data-hero-brands aria-labelledby="brand-marquee-title" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 sm:pt-12">
        <h2 id="brand-marquee-title" class="text-center text-sm font-medium text-ink-muted">Menjual merek-merek terpercaya</h2>

        <div class="brand-marquee mt-6 sm:mt-8">
            <ul class="brand-marquee-track">
                @foreach ([false, true] as $isCopy)
                    @foreach ($brands as $brandName => $brandLogo)
                        <li class="brand-marquee-item" @if ($isCopy) aria-hidden="true" @endif>
                            <img src="/images/brands/{{ $brandLogo }}" alt="{{ $isCopy ? '' : $brandName }}" loading="lazy" decoding="async" class="brand-logo">
                        </li>
                    @endforeach
                @endforeach
            </ul>
        </div>
    </section>

    <section id="katalog-beranda" x-data="homeCatalog(8)" data-reveal-group class="after-hero-gap scroll-mt-24 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-12 sm:pb-16">
        <div class="text-center" data-reveal-item="up">
            <h2 class="heading-page">Produk Pilihan</h2>

            <x-chip-row class="mt-6 justify-start sm:justify-center" role="group" aria-label="Filter kategori produk">
                @foreach (['all' => 'Semua'] + array_column($categories, 'name', 'slug') as $slug => $name)
                    <x-chip
                        x-on:click="selectCategory('{{ $slug }}')"
                        x-bind:aria-pressed="activeCategory === '{{ $slug }}'"
                        :aria-pressed="$slug === 'all' ? 'true' : 'false'"
                    >{{ $name }}</x-chip>
                @endforeach
            </x-chip-row>
        </div>

        <x-product-grid class="mt-10">
            @foreach ($products as $idx => $product)
                <div
                    data-product-category="{{ $product['category']['slug'] ?? '' }}"
                    data-reveal-item="up"
                    class="{{ $idx >= 8 ? 'hidden' : '' }}"
                >
                    <x-product-card :product="$product" />
                </div>
            @endforeach
        </x-product-grid>

        <div x-show="visibleCount === 0" x-cloak class="mt-8">
            <x-empty-state
                icon="package"
                title="Belum ada produk di kategori ini"
                description="Pilih kategori lain atau buka katalog lengkap."
                actionLabel="Lihat Semua Produk"
                :actionHref="route('catalog.index')"
            />
        </div>

        <div class="mt-12 text-center" data-reveal-item="up">
            <x-button variant="outline" :href="route('catalog.index')">
                <span>Lihat Semua Katalog</span>
                <x-icon name="arrow-up-right" class="w-4 h-4" />
            </x-button>
        </div>
    </section>

    <section id="kalkulator-material" data-reveal-group class="scroll-mt-24 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-14 items-start">
            <div class="lg:col-span-6" data-reveal-item="left">
                <div x-data="materialCalculator()" class="rounded-3xl bg-surface p-6 sm:p-9">
                    <div class="pb-5 border-b border-line/80">
                        <h2 class="font-display text-2xl sm:text-[1.75rem] font-medium text-ink">
                            Hitung Kebutuhan
                        </h2>
                    </div>

                    <div class="mt-6 flex flex-wrap gap-2">
                        @foreach (['granit' => 'Granit 60x60', 'hebel' => 'Bata Hebel', 'cat' => 'Cat 5 kg', 'semen' => 'Semen 50 kg'] as $key => $label)
                            <x-chip
                                x-on:click="activeKey = '{{ $key }}'"
                                x-bind:aria-pressed="activeKey === '{{ $key }}'"
                                :aria-pressed="$loop->first ? 'true' : 'false'"
                            >{{ $label }}</x-chip>
                        @endforeach
                    </div>

                    <div class="mt-7">
                        <div class="flex items-baseline justify-between gap-4">
                            <label for="calc-area-range" class="text-sm text-ink-muted">Luas bidang</label>
                            <span class="font-display text-2xl font-medium text-ink tabular-nums" x-text="`${area} m²`">20 m²</span>
                        </div>
                        <input
                            id="calc-area-range"
                            x-model.number="area"
                            type="range"
                            min="5"
                            max="150"
                            step="1"
                            value="20"
                            class="range-input mt-1 w-full"
                        >
                    </div>

                    <div class="mt-7 rounded-2xl bg-canvas p-5 sm:p-6 shadow-float">
                        <p class="text-xs font-medium text-ink-muted" x-text="preset.name">Granit Lantai Abu Matte 60 x 60 cm</p>
                        <div class="mt-2.5 flex items-baseline justify-between gap-3">
                            <p class="font-display text-3xl font-medium text-ink tabular-nums" x-text="formattedQty">16 dus</p>
                            <p class="font-display text-xl font-semibold text-accent tabular-nums" x-text="formattedCost">Rp 2.688.000</p>
                        </div>
                        <p class="mt-3 text-xs text-ink-muted leading-relaxed" x-text="preset.note">
                            1 dus untuk 1,44 m². Sudah ditambah 10% untuk potongan.
                        </p>
                        <x-button href="/produk/granit-lantai-60x60-matte" x-bind:href="preset.slug" class="mt-5">
                            <span>Lihat Produk</span>
                            <x-icon name="arrow-up-right" class="w-4 h-4" />
                        </x-button>
                    </div>
                </div>
            </div>

            <div class="lg:col-span-6 lg:pt-2" data-reveal-item="right">
                <h2 class="heading-page">Kenapa {{ $storeSettings['store_name'] }}</h2>
                <p class="mt-3 text-sm sm:text-[15px] leading-relaxed text-ink-muted max-w-md">
                    Proses pesan sampai pengiriman armada satu kota dibuat jelas sejak awal.
                </p>

                <div x-data="faqAccordion(null)" class="mt-8 border-y border-line divide-y divide-line">
                    @foreach ($reasons as $idx => $item)
                        <div>
                            <button
                                type="button"
                                data-faq-btn
                                @click="toggle({{ $idx }})"
                                :aria-expanded="isOpen({{ $idx }})"
                                aria-controls="reason-panel-{{ $idx }}"
                                class="flex w-full items-center justify-between gap-4 py-6 sm:py-7 text-left font-display text-lg sm:text-[1.2rem] font-medium text-ink hover:text-accent transition-colors"
                            >
                                <span>{{ $item['title'] }}</span>
                                <x-icon name="plus" class="w-4 h-4 shrink-0 text-ink transition-transform duration-200" x-bind:class="isOpen({{ $idx }}) ? 'rotate-45' : ''" />
                            </button>
                            <div id="reason-panel-{{ $idx }}" class="faq-panel" :class="isOpen({{ $idx }}) ? 'is-open' : ''">
                                <div class="faq-panel-inner">
                                    <p class="pb-7 text-sm sm:text-[15px] leading-relaxed text-ink-muted max-w-lg">
                                        {{ $item['body'] }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    <section data-reveal-group class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-12 sm:pt-16 pb-4 sm:pb-12">
        <div data-reveal-item="scale" class="relative min-h-[320px] sm:min-h-[380px] flex items-end">
            <div class="absolute inset-0 overflow-hidden rounded-3xl bg-ink">
                <x-picture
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
                <x-arrow-button :href="route('contact')">Hubungi Toko</x-arrow-button>
            </div>

            <div class="relative z-10 p-7 sm:p-12 max-w-xl">
                <h2 class="font-display text-[clamp(1.8rem,3.4vw,2.75rem)] font-medium leading-[1.12] tracking-tight text-white">
                    Material Tepat, Renovasi Lebih Cepat.
                </h2>
                <x-button variant="light" :href="route('catalog.index')" class="mt-6">Buka Katalog</x-button>
            </div>
        </div>
    </section>
</x-layouts.store>
