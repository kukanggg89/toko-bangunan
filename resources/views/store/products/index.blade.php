@php
    $sortOptions = [
        ['value' => 'terbaru', 'label' => 'Terbaru'],
        ['value' => 'termurah', 'label' => 'Termurah'],
        ['value' => 'termahal', 'label' => 'Termahal'],
        ['value' => 'akez', 'label' => 'A-Z'],
        ['value' => 'zkea', 'label' => 'Z-A'],
        ['value' => 'stok', 'label' => 'Stok terbanyak'],
    ];
    $catalogUrl = fn (?string $category = null): string => route('catalog.index', array_filter([
        'kategori' => $category,
        'q' => $search,
        'urut' => $sort !== 'terbaru' ? $sort : null,
    ]));
@endphp

<x-layouts.store :title="'Katalog Produk'" :metaDescription="'Cari dan filter katalog bahan bangunan di '.$storeSettings['store_name'].'.'">
    <x-layouts.page>
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-6">
            <h1 class="heading-page">{{ $selectedCategory ? $selectedCategory['name'] : 'Katalog' }}</h1>

            <form action="{{ route('catalog.index') }}" method="GET" class="flex items-center gap-2 sm:gap-2.5 w-full md:w-auto">
                @if ($selectedCategory)
                    <input type="hidden" name="kategori" value="{{ $selectedCategory['slug'] }}">
                @endif

                <x-form.search id="catalog-search" label="Cari nama produk" :value="$search" placeholder="Cari material..." class="flex-1 sm:w-64" />

                <div class="w-40 shrink-0 sm:w-48">
                    <label for="catalog-sort" class="sr-only">Urutkan produk</label>
                    <x-form.select
                        id="catalog-sort"
                        name="urut"
                        :options="$sortOptions"
                        :selected="$sort"
                        placeholder=""
                        variant="pill"
                        :autoSubmit="true"
                    />
                </div>

                <div class="hidden sm:contents">
                    <x-button type="submit">Cari</x-button>
                </div>
            </form>
        </div>

        <x-navigation.chip-row role="navigation" aria-label="Kategori katalog">
            <x-navigation.chip :href="$catalogUrl()" :active="$selectedCategory === null">Semua</x-navigation.chip>
            @foreach ($globalCategories as $category)
                <x-navigation.chip :href="$catalogUrl($category['slug'])" :active="($selectedCategory['slug'] ?? '') === $category['slug']">{{ $category['name'] }}</x-navigation.chip>
            @endforeach

            @if ($search !== '' || $selectedCategory !== null)
                <a href="{{ route('catalog.index') }}" class="inline-flex min-h-11 shrink-0 items-center px-3 text-sm font-medium text-accent hover:underline">Reset</a>
            @endif
        </x-navigation.chip-row>

        @if ($products === [])
            <x-feedback.empty-state
                framed
                class="mt-10"
                icon="search"
                title="Produk tidak ditemukan"
                description="Coba kata kunci lain."
                actionLabel="Tampilkan semua produk"
                :actionHref="route('catalog.index')"
            />
        @else
            <x-product.grid class="mt-9">
                @foreach ($products as $index => $product)
                    <x-product.card :product="$product" :lazy="$index >= 3" />
                @endforeach
            </x-product.grid>
        @endif
    </x-layouts.page>
</x-layouts.store>
