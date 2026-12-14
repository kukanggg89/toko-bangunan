<x-layouts.owner title="Produk">
    <x-slot:actions>
        <x-button :href="route('owner.products.create')" size="sm">
            <x-icon name="plus" class="h-4 w-4" />
            <span>Tambah<span class="sr-only sm:not-sr-only"> produk</span></span>
        </x-button>
    </x-slot:actions>

    <div x-data="productList(@js($products), @js(url('/owner/produk')))" class="flex flex-col gap-4">
        <x-table.toolbar search="search" label="Cari produk" placeholder="Cari nama produk atau merek">
            <x-form.dropdown model="category" filter="Kategori" options-expr="categoryOptions" />
            <x-form.dropdown model="status" filter="Status" :options="['' => 'Semua', 'active' => 'Tampil', 'inactive' => 'Tersembunyi']" />
        </x-table.toolbar>

        <x-card.sheet x-ref="list" class="scroll-mt-20 overflow-hidden">

            <div x-show="filtered.length > 0">
                <table class="data-table hidden md:table">
                    <x-table.head>
                        <th scope="col" class="pl-5 pr-4">Produk</th>
                        <th scope="col" class="col-text hidden pr-4 xl:table-cell">Kategori</th>
                        <th scope="col" class="col-count pr-4">Varian</th>
                        <th scope="col" class="col-price pr-4">Harga</th>
                        <th scope="col" class="col-status pr-4">Status</th>
                        <th scope="col" class="col-money pr-5 text-right">Stok</th>
                    </x-table.head>
                    <tbody>
                        <template x-for="product in paged" :key="product.id">
                            <tr @click="openRow($event, product)">
                                <td class="pl-5 pr-4">
                                    <div class="flex min-w-0 items-center gap-3">
                                        <x-media.thumbnail src-expr="product.image" size="sm" />
                                        <a :href="editUrl(product)" class="truncate font-medium text-accent underline-offset-4 hover:underline" x-text="product.name" :title="product.name"></a>
                                    </div>
                                </td>
                                <td class="hidden pr-4 text-ink-muted xl:table-cell" x-text="product.category"></td>
                                <td class="pr-4 text-ink-muted tabular-nums" x-text="`${product.variants.length} varian`"></td>
                                <td class="pr-4 text-ink-muted tabular-nums" x-text="priceRange(product)"></td>
                                <td class="pr-4">
                                    <span class="status-badge" :data-tone="product.is_active ? 'done' : 'idle'" x-text="product.is_active ? 'Tampil' : 'Tersembunyi'"></span>
                                </td>
                                <td class="pr-5 text-right tabular-nums">
                                    <span x-show="lowCount(product) > 0" class="mr-2 text-xs font-medium text-danger" x-text="`${lowCount(product)} menipis`"></span>
                                    <span class="text-ink-muted" x-text="totalStock(product)"></span>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>

                <ul class="md:hidden [&>li:first-of-type]:border-t-0">
                    <template x-for="product in paged" :key="product.id">
                        <li class="border-t border-line">
                            <a :href="editUrl(product)" class="flex items-center gap-3 px-4 py-3">
                                <x-media.thumbnail src-expr="product.image" size="md" />
                                <span class="min-w-0 flex-1">
                                    <span class="flex items-baseline justify-between gap-3">
                                        <span class="truncate text-sm font-medium text-ink" x-text="product.name"></span>
                                        <span class="shrink-0 text-xs tabular-nums" :class="lowCount(product) > 0 ? 'font-medium text-danger' : 'text-ink-muted'" x-text="`Stok ${totalStock(product)}`"></span>
                                    </span>
                                    <span class="mt-1 flex items-center justify-between gap-3 text-xs text-ink-muted">
                                        <span class="truncate tabular-nums" x-text="priceRange(product)"></span>
                                        <span class="status-badge" :data-tone="product.is_active ? 'done' : 'idle'" x-text="product.is_active ? 'Tampil' : 'Tersembunyi'"></span>
                                    </span>
                                </span>
                            </a>
                        </li>
                    </template>
                </ul>

            </div>

            <div x-show="filtered.length === 0" x-cloak>
                <x-feedback.empty-state icon="package" title="Produk tidak ditemukan" description="Coba kata kunci atau filter lain.">
                    <x-button variant="soft" x-show="hasFilters" x-on:click="clearFilters()" class="mt-5">Hapus semua filter</x-button>
                </x-feedback.empty-state>
            </div>
        </x-card.sheet>

        <x-navigation.pagination />
    </div>
</x-layouts.owner>
