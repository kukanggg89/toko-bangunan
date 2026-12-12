@props(['products', 'categories'])

<section id="katalog-beranda" x-data="homeCatalog(8)" data-reveal-group class="after-hero-gap scroll-mt-24 page-gutter max-w-7xl pb-12 sm:pb-16">
    <div class="text-center" data-reveal-item="up">
        <h2 class="heading-page">Produk pilihan</h2>

        <x-navigation.chip-row class="mt-6 justify-start sm:justify-center" role="group" aria-label="Filter kategori produk">
            @foreach (['all' => 'Semua'] + array_column($categories, 'name', 'slug') as $slug => $name)
                <x-navigation.chip
                    x-on:click="selectCategory('{{ $slug }}')"
                    x-bind:aria-pressed="activeCategory === '{{ $slug }}'"
                    :aria-pressed="$slug === 'all' ? 'true' : 'false'"
                >{{ $name }}</x-navigation.chip>
            @endforeach
        </x-navigation.chip-row>
    </div>

    <x-product.grid class="mt-10">
        @foreach ($products as $index => $product)
            <div
                data-product-category="{{ $product['category']['slug'] ?? '' }}"
                data-reveal-item="up"
                class="{{ $index >= 8 ? 'hidden' : '' }}"
            >
                <x-product.card :product="$product" />
            </div>
        @endforeach
    </x-product.grid>

    <div x-show="visibleCount === 0" x-cloak class="mt-8">
        <x-feedback.empty-state
            framed
            icon="package"
            title="Belum ada produk di kategori ini"
            description="Pilih kategori lain atau buka katalog lengkap."
            actionLabel="Lihat semua produk"
            :actionHref="route('catalog.index')"
        />
    </div>

    <div class="mt-12 text-center" data-reveal-item="up">
        <x-button variant="outline" :href="route('catalog.index')" trailingIcon="arrow-up-right">Lihat semua katalog</x-button>
    </div>
</section>
