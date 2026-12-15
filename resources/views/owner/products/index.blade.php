<x-layouts.owner title="Produk">
    <x-slot:actions>
        <x-button :href="route('owner.products.create')" size="sm">
            <x-icon name="plus" class="h-4 w-4" />
            <span>Tambah<span class="sr-only sm:not-sr-only"> produk</span></span>
        </x-button>
    </x-slot:actions>

    <div x-data="productList(@js((object) $filters), @js($categories))" class="flex flex-col gap-4">
        <x-table.toolbar search="search" label="Cari produk" placeholder="Cari nama produk atau merek" @keydown.enter.prevent="search = $event.target.value; navigate()" @search="navigate()">
            <x-form.dropdown model="category_id" filter="Kategori" options-expr="categoryOptions" />
            <x-form.dropdown model="status" filter="Status" :options="['' => 'Semua', 'active' => 'Tampil', 'inactive' => 'Tersembunyi']" />
        </x-table.toolbar>

        <x-card.sheet x-ref="list" class="scroll-mt-20 overflow-hidden">
            @if ($products->isNotEmpty())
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
                        @foreach ($products as $product)
                            @php($url = route('owner.products.edit', $product['id']))
                            <tr @click="$event.target.closest('a') || (window.location.href = @js($url))">
                                <td class="pl-5 pr-4">
                                    <div class="flex min-w-0 items-center gap-3">
                                        <x-media.thumbnail :src="$product['image']" size="sm" />
                                        <a href="{{ $url }}" class="truncate font-medium text-accent underline-offset-4 hover:underline" title="{{ $product['name'] }}">{{ $product['name'] }}</a>
                                    </div>
                                </td>
                                <td class="hidden pr-4 text-ink-muted xl:table-cell">{{ $product['category'] }}</td>
                                <td class="pr-4 text-ink-muted tabular-nums">{{ $product['variant_count'] }} varian</td>
                                <td class="pr-4 text-ink-muted tabular-nums">{{ $product['price_min'] === $product['price_max'] ? \App\Support\Rupiah::format($product['price_min']) : \App\Support\Rupiah::format($product['price_min']).' - '.\App\Support\Rupiah::format($product['price_max']) }}</td>
                                <td class="pr-4">
                                    <span class="status-badge" data-tone="{{ $product['is_active'] ? 'done' : 'idle' }}">{{ $product['is_active'] ? 'Tampil' : 'Tersembunyi' }}</span>
                                </td>
                                <td class="pr-5 text-right tabular-nums">
                                    @if ($product['low_count'] > 0)
                                        <span class="mr-2 text-xs font-medium text-danger">{{ $product['low_count'] }} menipis</span>
                                    @endif
                                    <span class="text-ink-muted">{{ $product['total_stock'] }}</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <ul class="md:hidden [&>li:first-of-type]:border-t-0">
                    @foreach ($products as $product)
                        <li class="border-t border-line">
                            <a href="{{ route('owner.products.edit', $product['id']) }}" class="flex items-center gap-3 px-4 py-3">
                                <x-media.thumbnail :src="$product['image']" size="md" />
                                <span class="min-w-0 flex-1">
                                    <span class="flex items-baseline justify-between gap-3">
                                        <span class="truncate text-sm font-medium text-ink">{{ $product['name'] }}</span>
                                        <span @class(['shrink-0 text-xs tabular-nums', 'font-medium text-danger' => $product['low_count'] > 0, 'text-ink-muted' => $product['low_count'] === 0])>Stok {{ $product['total_stock'] }}</span>
                                    </span>
                                    <span class="mt-1 flex items-center justify-between gap-3 text-xs text-ink-muted">
                                        <span class="truncate tabular-nums">{{ $product['price_min'] === $product['price_max'] ? \App\Support\Rupiah::format($product['price_min']) : \App\Support\Rupiah::format($product['price_min']).' - '.\App\Support\Rupiah::format($product['price_max']) }}</span>
                                        <span class="status-badge" data-tone="{{ $product['is_active'] ? 'done' : 'idle' }}">{{ $product['is_active'] ? 'Tampil' : 'Tersembunyi' }}</span>
                                    </span>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @else
                <x-feedback.empty-state icon="package" title="Produk tidak ditemukan" description="Coba kata kunci atau filter lain.">
                    <x-button variant="outline" x-show="hasFilters" x-on:click="clearFilters()" class="mt-5">Hapus semua filter</x-button>
                </x-feedback.empty-state>
            @endif
        </x-card.sheet>

        <x-navigation.pagination :paginator="$products" noun="produk" />
    </div>
</x-layouts.owner>
