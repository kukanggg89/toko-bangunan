@php
    $minZoneFee = min(array_column($zones, 'fee') ?: [25000]);
    $spotlightMeta = [
        'semen-portland-50kg' => ['short' => 'Semen Portland', 'sub' => '50 kg / sak'],
        'cat-tembok-interior-5kg' => ['short' => 'Cat Interior', 'sub' => 'Matte 5 kg / kaleng'],
    ];
    $spotlights = [];
    foreach ($products as $candidate) {
        if (isset($spotlightMeta[$candidate['slug']])) {
            $spotlights[] = array_merge($candidate, $spotlightMeta[$candidate['slug']]);
        }
    }
    if ($spotlights === []) {
        foreach (array_slice($products, 0, 2) as $candidate) {
            $words = preg_split('/\s+/', trim((string) $candidate['name'])) ?: [];
            $spotlights[] = array_merge($candidate, [
                'short' => implode(' ', array_slice($words, 0, 2)),
                'sub' => 'Per '.$candidate['unit'],
            ]);
        }
    }

    $reasons = [
        [
            'title' => 'Stok terkunci saat checkout',
            'body' => 'Begitu pesanan dibuat, stok langsung dikurangi dan diamankan agar tidak terbeli orang lain selama menunggu transfer.',
        ],
        [
            'title' => 'Armada toko satu kota',
            'body' => 'Material berat seperti semen, besi, dan granit diantar langsung oleh armada toko dengan tarif per zona yang tampil sebelum bayar.',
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
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 sm:pt-8 lg:pt-7 pb-10 sm:pb-12">
        <div class="text-center max-w-4xl mx-auto">
            <h1 data-hero-title class="font-display text-[clamp(2rem,4.1vw,3.55rem)] font-medium leading-[1.08] tracking-tight text-ink">
                Bangun Lebih Kokoh<br class="hidden sm:inline"> dengan Material Pilihan
            </h1>
        </div>

        <div class="hero-bento mt-6 sm:mt-7 lg:mt-6 grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-5">
            <div data-hero-visual class="lg:col-span-9 relative h-[250px] sm:h-[360px] lg:h-full min-h-0">
                <div class="absolute inset-0 overflow-hidden rounded-3xl bg-surface">
                    <x-picture
                        src="/images/hero-house.jpg"
                        alt="Deretan bangunan rumah beton minimalis dalam tahap pembangunan menggunakan material dari {{ $storeSettings['store_name'] }}"
                        width="1280"
                        height="680"
                        fetchpriority="high"
                        class="h-full w-full object-cover object-center"
                    />
                    <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-[#141416]/25 via-transparent to-transparent"></div>
                </div>

                <div class="notch-br">
                    <a href="{{ route('catalog.index') }}" class="btn-press group inline-flex min-h-11 sm:min-h-12 items-center gap-3 rounded-full bg-ink pl-5 sm:pl-6 pr-2 py-1.5 text-sm font-medium text-white hover:bg-[#27272A]">
                        <span>Belanja Sekarang</span>
                        <span class="flex h-8 w-8 sm:h-9 sm:w-9 items-center justify-center rounded-full bg-white text-ink transition-transform duration-200 group-hover:translate-x-0.5 group-hover:-translate-y-0.5">
                            <x-icon name="arrow-up-right" class="w-4 h-4" />
                        </span>
                    </a>
                </div>
            </div>

            <div class="lg:col-span-3 grid grid-cols-2 lg:grid-cols-1 lg:grid-rows-2 gap-4 h-full min-h-0">
                @foreach ($spotlights as $spot)
                    <a
                        href="{{ route('catalog.show', $spot['slug']) }}"
                        data-hero-spot
                        class="product-card group flex flex-col h-full min-h-0 overflow-hidden rounded-3xl bg-canvas shadow-[0_4px_20px_rgba(24,24,27,0.055)] ring-1 ring-ink/[0.05]"
                    >
                        <div class="relative flex-1 min-h-[125px] sm:min-h-[155px] lg:min-h-0 w-full overflow-hidden rounded-3xl bg-surface">
                            <x-picture
                                :src="$spot['image']"
                                :alt="$spot['name']"
                                width="640"
                                height="640"
                                class="product-card-img absolute inset-0 h-full w-full object-cover"
                            />
                        </div>
                        <div class="px-3.5 sm:px-4 py-2.5 sm:py-3 bg-canvas shrink-0">
                            <div class="flex flex-col sm:flex-row sm:items-baseline sm:justify-between gap-0.5 sm:gap-2">
                                <p class="font-display text-sm font-medium text-ink group-hover:text-accent transition-colors whitespace-nowrap">
                                    {{ $spot['short'] }}
                                </p>
                                <p class="font-display text-sm font-semibold text-ink tabular-nums shrink-0">
                                    Rp {{ number_format((int) $spot['price'], 0, ',', '.') }}
                                </p>
                            </div>
                            <p class="mt-0.5 text-xs text-ink-muted">{{ $spot['sub'] }}</p>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>

        <div class="mt-9 sm:mt-11 max-w-4xl mx-auto grid grid-cols-1 sm:grid-cols-3 gap-6 sm:gap-8 text-center">
            <div data-hero-stat>
                <p class="font-display text-3xl sm:text-[2.6rem] font-medium text-ink tabular-nums leading-none">
                    Rp {{ number_format((int) ($minZoneFee / 1000), 0, ',', '.') }}rb
                </p>
                <p class="mt-2 text-sm text-ink-muted">Ongkir armada mulai</p>
            </div>
            <div data-hero-stat>
                <p class="font-display text-3xl sm:text-[2.6rem] font-medium text-ink tabular-nums leading-none">
                    {{ $storeSettings['payment_deadline_hours'] }} Jam
                </p>
                <p class="mt-2 text-sm text-ink-muted">Stok terkunci menunggu bayar</p>
            </div>
            <div data-hero-stat>
                <p class="font-display text-3xl sm:text-[2.6rem] font-medium text-ink tabular-nums leading-none">
                    {{ count($zones) }} Zona
                </p>
                <p class="mt-2 text-sm text-ink-muted">Cakupan antar satu kota</p>
            </div>
        </div>
    </section>

    <section id="katalog-beranda" x-data="homeCatalog(6)" data-reveal-group class="scroll-mt-24 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16">
        <div class="text-center" data-reveal-item="up">
            <h2 class="font-display text-[clamp(1.75rem,3vw,2.5rem)] font-medium tracking-tight text-ink">
                Produk Pilihan
            </h2>

            <div class="mt-6 flex items-center justify-start sm:justify-center gap-2 overflow-x-auto pb-2" role="group" aria-label="Filter kategori produk">
                <button
                    type="button"
                    data-home-filter="all"
                    @click="selectCategory('all')"
                    :aria-pressed="activeCategory === 'all'"
                    :class="activeCategory === 'all' ? 'border-ink bg-ink text-white' : 'border-ink/25 bg-canvas text-ink hover:border-ink'"
                    class="btn-press inline-flex min-h-11 shrink-0 items-center rounded-full border px-5 text-sm font-medium border-ink bg-ink text-white"
                >
                    Semua
                </button>
                @foreach ($categories as $category)
                    <button
                        type="button"
                        data-home-filter="{{ $category['slug'] }}"
                        @click="selectCategory('{{ $category['slug'] }}')"
                        :aria-pressed="activeCategory === '{{ $category['slug'] }}'"
                        :class="activeCategory === '{{ $category['slug'] }}' ? 'border-ink bg-ink text-white' : 'border-ink/25 bg-canvas text-ink hover:border-ink'"
                        class="btn-press inline-flex min-h-11 shrink-0 items-center rounded-full border border-ink/25 bg-canvas px-5 text-sm font-medium text-ink hover:border-ink"
                    >
                        {{ $category['name'] }}
                    </button>
                @endforeach
            </div>
        </div>

        <div class="mt-10 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-x-7 gap-y-10">
            @foreach ($products as $idx => $product)
                <div
                    data-product-category="{{ $product['category']['slug'] ?? '' }}"
                    data-reveal-item="up"
                    class="{{ $idx >= 6 ? 'hidden' : '' }}"
                >
                    <x-product-card :product="$product" />
                </div>
            @endforeach
        </div>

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
            <a href="{{ route('catalog.index') }}" class="btn-press inline-flex min-h-11 items-center gap-2 rounded-full border border-ink/25 bg-canvas px-7 text-sm font-medium text-ink hover:border-ink hover:bg-surface">
                <span>Lihat Semua Katalog</span>
                <x-icon name="arrow-up-right" class="w-4 h-4" />
            </a>
        </div>
    </section>

    <section id="kalkulator-material" data-reveal-group class="scroll-mt-24 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 sm:py-20">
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
                            <button
                                type="button"
                                @click="activeKey = '{{ $key }}'"
                                :aria-pressed="activeKey === '{{ $key }}'"
                                :class="activeKey === '{{ $key }}' ? 'bg-ink border-ink text-white' : 'bg-canvas border-ink/25 text-ink hover:border-ink'"
                                class="btn-press min-h-10 rounded-full border px-4 text-sm font-medium {{ $key === 'granit' ? 'bg-ink border-ink text-white' : 'bg-canvas border-ink/25 text-ink hover:border-ink' }}"
                            >
                                {{ $label }}
                            </button>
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
                            class="mt-3 w-full h-1.5 rounded-full appearance-none bg-line accent-[#18181B]"
                        >
                    </div>

                    <div class="mt-7 rounded-2xl bg-canvas p-5 sm:p-6 shadow-[0_2px_14px_rgba(24,24,27,0.04)]">
                        <p class="text-xs font-medium text-ink-muted" x-text="preset.name">Granit Lantai Abu Matte 60 x 60 cm</p>
                        <div class="mt-2.5 flex items-baseline justify-between gap-3">
                            <p class="font-display text-3xl font-medium text-ink tabular-nums" x-text="formattedQty">16 dus</p>
                            <p class="font-display text-xl font-semibold text-accent tabular-nums" x-text="formattedCost">Rp 2.688.000</p>
                        </div>
                        <p class="mt-3 text-xs text-ink-muted leading-relaxed" x-text="preset.note">
                            1 dus mencakup 1,44 m2 (termasuk cadangan potong 10%).
                        </p>
                        <a :href="preset.slug" href="/produk/granit-lantai-60x60-matte" class="btn-press mt-5 inline-flex min-h-11 items-center gap-2 rounded-full bg-ink px-5 text-sm font-medium text-white hover:bg-[#27272A]">
                            <span>Lihat Produk</span>
                            <x-icon name="arrow-up-right" class="w-4 h-4" />
                        </a>
                    </div>
                </div>
            </div>

            <div class="lg:col-span-6 lg:pt-2" data-reveal-item="right">
                <h2 class="font-display text-[clamp(1.85rem,3vw,2.5rem)] font-medium tracking-tight text-ink">
                    Kenapa {{ $storeSettings['store_name'] }}
                </h2>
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

    <section id="zona-ongkir" data-reveal-group class="scroll-mt-24 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16">
        <div class="mb-7" data-reveal-item="up">
            <h2 class="font-display text-[clamp(1.65rem,2.6vw,2.2rem)] font-medium tracking-tight text-ink">
                Ongkir Armada Satu Kota
            </h2>
        </div>

        <div class="space-y-3">
            @foreach ($zones as $zone)
                <div data-reveal-item="up" class="card-float-hover rounded-2xl px-5 sm:px-8 py-4 sm:py-5 flex items-center justify-between gap-4">
                    <div class="min-w-0">
                        <p class="font-display text-base sm:text-lg font-medium text-ink truncate">{{ $zone['name'] }}</p>
                        <p class="text-xs text-ink-muted">Estimasi {{ $zone['estimated_days'] }} hari kerja</p>
                    </div>
                    <p class="font-display text-xl sm:text-2xl font-medium text-ink tabular-nums shrink-0">
                        Rp {{ number_format((int) $zone['fee'], 0, ',', '.') }}
                    </p>
                </div>
            @endforeach
        </div>
    </section>

    <section data-reveal-group class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-8 pb-6">
        <div data-reveal-item="scale" class="relative min-h-[320px] sm:min-h-[380px] flex items-end">
            <div class="absolute inset-0 overflow-hidden rounded-3xl bg-[#18181B]">
                <x-picture
                    src="/images/banner-concrete.jpg"
                    alt=""
                    width="1280"
                    height="853"
                    loading="lazy"
                    class="h-full w-full object-cover object-center opacity-60"
                />
                <div class="absolute inset-0 bg-gradient-to-r from-[#141416]/90 via-[#141416]/50 to-transparent"></div>
            </div>

            <div class="notch-tr hidden sm:block">
                <a href="{{ route('contact') }}" class="btn-press group inline-flex min-h-11 items-center gap-2.5 rounded-full bg-ink pl-5 pr-2 py-1 text-sm font-medium text-white hover:bg-[#27272A]">
                    <span>Hubungi Toko</span>
                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-white text-ink">
                        <x-icon name="arrow-up-right" class="w-4 h-4" />
                    </span>
                </a>
            </div>

            <div class="relative z-10 p-7 sm:p-12 max-w-xl">
                <h2 class="font-display text-[clamp(1.8rem,3.4vw,2.75rem)] font-medium leading-[1.12] tracking-tight text-white">
                    Material Tepat, Renovasi Lebih Cepat.
                </h2>
                <div class="mt-6">
                    <a href="{{ route('catalog.index') }}" class="btn-press inline-flex min-h-11 items-center justify-center rounded-full bg-white px-7 text-sm font-semibold text-ink hover:bg-surface">
                        Buka Katalog
                    </a>
                </div>
            </div>
        </div>
    </section>
</x-layouts.store>
