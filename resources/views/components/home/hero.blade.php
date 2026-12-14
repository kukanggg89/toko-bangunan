@props(['stats'])

@php
    $heroStats = [
        [$stats['brands'], 'Merek tersedia'],
        [$stats['products'], 'Produk di katalog'],
        [$stats['categories'], 'Kategori produk'],
        [$stats['variants'], 'Pilihan ukuran & warna'],
    ];
@endphp

<section class="min-h-[calc(100svh-4.5rem)] sm:min-h-[calc(100svh-5rem)] flex flex-col justify-center page-gutter max-w-7xl py-10 sm:py-16">
    <div class="text-center max-w-4xl mx-auto">
        <h1 data-hero-title class="font-display text-[clamp(2.25rem,4.6vw,4rem)] font-semibold leading-[1.02] tracking-[-0.035em] text-ink">
            Bangunan Lebih Kokoh<br class="hidden sm:inline"> dengan Material Pilihan
        </h1>
    </div>

    <div data-hero-visual class="hero-bento relative mt-7 sm:mt-10">
        <div class="absolute inset-0 overflow-hidden rounded-3xl bg-surface">
            <x-media.picture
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
            <x-button.arrow :href="route('catalog.index')">Belanja sekarang</x-button.arrow>
        </div>
    </div>

    <dl class="mt-12 sm:mt-16 grid grid-cols-2 lg:grid-cols-4 gap-y-10 text-center lg:divide-x lg:divide-line">
        @foreach ($heroStats as [$statValue, $statLabel])
            <div data-hero-stat class="flex flex-col-reverse gap-3">
                <dt class="text-sm text-ink-muted">{{ $statLabel }}</dt>
                <dd class="font-display text-3xl sm:text-[2.6rem] font-semibold leading-none text-ink tabular-nums">{{ $statValue }}<span class="text-accent">+</span></dd>
            </div>
        @endforeach
    </dl>
</section>
