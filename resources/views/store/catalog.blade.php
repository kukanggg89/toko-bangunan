@php
    $sortOptions = [
        ['value' => 'terbaru', 'label' => 'Urutan standar'],
        ['value' => 'termurah', 'label' => 'Harga terendah'],
        ['value' => 'termahal', 'label' => 'Harga tertinggi'],
        ['value' => 'stok', 'label' => 'Stok terbanyak'],
    ];
@endphp

<x-layouts.store :title="'Katalog Produk'" :metaDescription="'Cari dan filter katalog bahan bangunan di '.$storeSettings['store_name'].'.'">
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-6">
            <div>
                <h1 class="font-display text-[clamp(1.85rem,3vw,2.6rem)] font-medium tracking-tight text-ink">
                    {{ $selectedCategory ? $selectedCategory['name'] : 'Katalog' }}
                </h1>
                <p class="mt-1 text-sm text-ink-muted tabular-nums">
                    {{ count($products) }} material tersedia
                </p>
            </div>

            <form action="{{ route('catalog.index') }}" method="GET" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 w-full md:w-auto">
                @if ($selectedCategory)
                    <input type="hidden" name="kategori" value="{{ $selectedCategory['slug'] }}">
                @endif
                <div class="relative flex-1 sm:w-64">
                    <label for="catalog-search" class="sr-only">Cari nama produk</label>
                    <x-icon name="search" class="w-4 h-4 text-ink-muted absolute left-4 top-3.5 pointer-events-none" />
                    <input
                        id="catalog-search"
                        type="search"
                        name="q"
                        value="{{ $search }}"
                        placeholder="Cari semen, besi, granit..."
                        class="w-full h-11 rounded-full border border-ink/20 bg-canvas pl-10 pr-4 text-sm text-ink placeholder:text-ink-muted focus:border-ink focus:outline-none"
                    >
                </div>

                <div class="sm:w-48">
                    <label for="catalog-sort" class="sr-only">Urutkan produk</label>
                    <x-select
                        id="catalog-sort"
                        name="urut"
                        :options="$sortOptions"
                        :selected="$sort"
                        placeholder=""
                        variant="pill"
                        :autoSubmit="true"
                    />
                </div>

                <button type="submit" class="btn-press inline-flex min-h-11 items-center justify-center rounded-full bg-ink px-6 text-sm font-medium text-white hover:bg-[#27272A]">
                    Cari
                </button>
            </form>
        </div>

        <div class="flex items-center gap-2 overflow-x-auto pb-2" role="navigation" aria-label="Kategori katalog">
            <a
                href="{{ route('catalog.index', array_filter(['q' => $search, 'urut' => $sort !== 'terbaru' ? $sort : null])) }}"
                class="btn-press inline-flex min-h-11 shrink-0 items-center rounded-full border px-5 text-sm font-medium {{ $selectedCategory === null ? 'bg-ink text-white border-ink' : 'bg-canvas text-ink border-ink/25 hover:border-ink' }}"
            >
                Semua
            </a>
            @foreach ($categories as $category)
                <a
                    href="{{ route('catalog.index', array_filter(['kategori' => $category['slug'], 'q' => $search, 'urut' => $sort !== 'terbaru' ? $sort : null])) }}"
                    class="btn-press inline-flex min-h-11 shrink-0 items-center rounded-full border px-5 text-sm font-medium {{ ($selectedCategory['slug'] ?? '') === $category['slug'] ? 'bg-ink text-white border-ink' : 'bg-canvas text-ink border-ink/25 hover:border-ink' }}"
                >
                    {{ $category['name'] }}
                </a>
            @endforeach

            @if ($search !== '' || $selectedCategory !== null)
                <a href="{{ route('catalog.index') }}" class="inline-flex min-h-11 shrink-0 items-center px-3 text-sm font-medium text-accent hover:underline">
                    Reset
                </a>
            @endif
        </div>

        @if ($products === [])
            <div class="mt-10">
                <x-empty-state
                    icon="search"
                    title="Produk tidak ditemukan"
                    description="Coba kata kunci lain atau lihat semua produk."
                    actionLabel="Tampilkan Semua Produk"
                    :actionHref="route('catalog.index')"
                />
            </div>
        @else
            <div class="mt-9 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-x-7 gap-y-10">
                @foreach ($products as $idx => $product)
                    <x-product-card :product="$product" :lazy="$idx >= 3" />
                @endforeach
            </div>
        @endif
    </section>
</x-layouts.store>
