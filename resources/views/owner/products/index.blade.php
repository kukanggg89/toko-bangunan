<x-layouts.owner title="Produk">
    <x-slot:actions>
        <x-button :href="route('owner.products.create')" size="sm">
            <x-icon name="plus" class="h-4 w-4" />
            <span>Tambah<span class="sr-only sm:not-sr-only"> produk</span></span>
        </x-button>
    </x-slot:actions>

    <div x-data="productList(@js($products), @js(url('/owner/produk')))" class="flex flex-col gap-4">
        <div class="flex flex-col gap-3 md:flex-row md:items-center">
            <x-owner.search model="search" label="Cari produk" placeholder="Cari nama produk atau merek" class="md:w-72" />
            <div class="flex flex-wrap items-center gap-3">
                <x-owner.select model="category" options-expr="categoryOptions" class="w-48" />
                <x-owner.segmented model="status" label="Status" :options="['' => 'Semua', 'active' => 'Tampil', 'inactive' => 'Tersembunyi']" />
            </div>
        </div>

        <x-owner.card x-ref="list" class="scroll-mt-20 overflow-hidden">

            <div x-show="filtered.length > 0">
                <table class="hidden w-full text-sm md:table">
                    <thead class="bg-ink text-white">
                        <tr class="text-left text-xs">
                            <th scope="col" class="py-3 pl-5 pr-4 font-medium">Produk</th>
                            <th scope="col" class="py-3 pr-4 font-medium">Varian</th>
                            <th scope="col" class="py-3 pr-4 font-medium">Harga</th>
                            <th scope="col" class="py-3 pr-5 text-right font-medium">Stok</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="product in paged" :key="product.id">
                            <tr @click="openRow($event, product)" class="cursor-pointer border-t border-line transition-colors hover:bg-surface/50">
                                <td class="py-3 pl-5 pr-4">
                                    <div class="flex items-center gap-3">
                                        <span class="grid h-10 w-10 shrink-0 place-items-center overflow-hidden rounded-lg bg-surface text-ink-muted">
                                            <img x-show="product.image" :src="product.image" alt="" loading="lazy" class="h-full w-full object-cover">
                                            <x-icon name="image" class="h-4 w-4" x-show="!product.image" />
                                        </span>
                                        <div class="min-w-0">
                                            <a :href="editUrl(product)" class="block truncate font-medium transition-colors hover:text-accent" :class="product.is_active ? 'text-ink' : 'text-ink-muted'" x-text="product.name"></a>
                                            <p class="mt-0.5 flex gap-x-3 text-xs text-ink-muted">
                                                <span x-text="product.category"></span>
                                                <span x-show="!product.is_active" class="font-medium">Tersembunyi</span>
                                            </p>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3 pr-4 text-ink-muted tabular-nums" x-text="`${product.variants.length} varian`"></td>
                                <td class="py-3 pr-4 text-ink-muted tabular-nums" x-text="priceRange(product)"></td>
                                <td class="py-3 pr-5 text-right tabular-nums">
                                    <span class="text-ink" x-text="totalStock(product)"></span>
                                    <p x-show="lowCount(product) > 0" class="mt-0.5 text-xs font-medium text-danger" x-text="`${lowCount(product)} menipis`"></p>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>

                <ul class="md:hidden [&>li:first-of-type]:border-t-0">
                    <template x-for="product in paged" :key="product.id">
                        <li class="border-t border-line">
                            <a :href="editUrl(product)" class="flex items-center gap-3 px-4 py-3">
                                <span class="grid h-12 w-12 shrink-0 place-items-center overflow-hidden rounded-lg bg-surface text-ink-muted">
                                    <img x-show="product.image" :src="product.image" alt="" loading="lazy" class="h-full w-full object-cover">
                                    <x-icon name="image" class="h-4 w-4" x-show="!product.image" />
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="flex items-baseline justify-between gap-3">
                                        <span class="truncate text-sm font-medium" :class="product.is_active ? 'text-ink' : 'text-ink-muted'" x-text="product.name"></span>
                                        <span class="shrink-0 text-xs tabular-nums" :class="lowCount(product) > 0 ? 'font-medium text-danger' : 'text-ink-muted'" x-text="`Stok ${totalStock(product)}`"></span>
                                    </span>
                                    <span class="mt-1 flex items-center justify-between gap-3 text-xs text-ink-muted">
                                        <span class="truncate tabular-nums" x-text="priceRange(product)"></span>
                                        <span class="shrink-0" x-text="product.is_active ? `${product.variants.length} varian` : 'Tersembunyi'"></span>
                                    </span>
                                </span>
                            </a>
                        </li>
                    </template>
                </ul>

                <x-owner.pagination />
            </div>

            <div x-show="filtered.length === 0" x-cloak>
                <x-owner.empty icon="package" title="Produk tidak ditemukan" description="Coba kata kunci lain atau ganti filter.">
                    <button type="button" x-show="hasFilters" @click="clearFilters()" class="mt-4 min-h-11 rounded-full px-4 text-sm font-medium text-ink underline-offset-4 hover:underline">Hapus semua filter</button>
                </x-owner.empty>
            </div>
        </x-owner.card>
    </div>
</x-layouts.owner>
