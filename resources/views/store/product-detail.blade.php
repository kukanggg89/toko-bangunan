@php
    $title = \App\Support\ProductCatalog::title($product);
    $variantPayload = array_map(fn (array $v): array => [
        'id' => (int) $v['id'],
        'url' => route('catalog.show', $v['slug']),
        'brand' => $v['brand'] ?? null,
        'variant' => (object) ($v['variant'] ?? []),
        'price' => (int) $v['price'],
        'stock' => (int) $v['stock'],
        'unit' => $v['unit'],
    ], $variants);
    $hasChoices = count($variants) > 1;
    $isOut = (int) $product['stock'] <= 0;
    $breadcrumbs = array_filter([
        'Beranda' => route('home'),
        'Katalog' => route('catalog.index'),
        ($product['category']['name'] ?? '') => isset($product['category']['slug']) ? route('catalog.index', ['kategori' => $product['category']['slug']]) : null,
    ]);
@endphp

<x-layouts.store :title="$product['name']" :metaDescription="$product['description']">
    <x-page>
        <div x-data="productVariants(@js($variantPayload), {{ (int) $product['id'] }})">
            <x-breadcrumb :links="$breadcrumbs" :current="$title" class="mb-6" />

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-14 items-start">
                <div class="lg:col-span-6 lg:sticky lg:top-24">
                    <div class="aspect-square w-full overflow-hidden rounded-3xl bg-surface">
                        <x-picture :src="$product['image']" :alt="$title" width="640" height="640" fetchpriority="high" class="h-full w-full object-cover" />
                    </div>
                </div>

                <div class="lg:col-span-6">
                    @if (! empty($product['category']['name']))
                        <p class="text-sm font-medium text-accent">{{ $product['category']['name'] }}</p>
                    @endif

                    <h1 class="mt-2 font-display text-[clamp(1.85rem,3vw,2.5rem)] font-semibold leading-[1.1] tracking-[-0.02em] text-ink">
                        {{ $title }}
                    </h1>

                    <p class="mt-4 flex flex-wrap items-baseline gap-x-2 gap-y-1">
                        <span class="font-display text-2xl sm:text-3xl font-semibold text-ink tabular-nums" x-text="formattedPrice">@rupiah($product['price'])</span>
                        <span class="text-sm text-ink-muted">/ <span x-text="current.unit">{{ $product['unit'] }}</span></span>
                    </p>

                    <p class="mt-5 text-sm sm:text-[15px] leading-relaxed text-ink-muted">
                        {{ $product['description'] }}
                    </p>

                    <form action="{{ route('cart.store') }}" method="POST" data-ajax-cart-add class="mt-7 border-t border-line pt-6">
                        @csrf
                        <input type="hidden" name="product_id" :value="currentId" value="{{ $product['id'] }}">

                        <div class="grid grid-cols-[5rem_1fr] sm:grid-cols-[6rem_1fr] gap-x-4 gap-y-4 items-center">
                            @if ($hasChoices)
                                <p id="variant-brand" class="text-sm text-ink-muted">Merek</p>
                                <div role="group" aria-labelledby="variant-brand" class="flex flex-wrap gap-2">
                                    <template x-for="brand in brands" :key="brand">
                                        <x-chip x-on:click="pickBrand(brand)" x-bind:aria-pressed="current.brand === brand" x-text="brand" />
                                    </template>
                                </div>

                                <template x-for="key in attributeKeys" :key="key">
                                    <div class="contents">
                                        <p :id="`variant-${key}`" class="text-sm text-ink-muted" x-text="key"></p>
                                        <div role="group" :aria-labelledby="`variant-${key}`" class="flex flex-wrap gap-2">
                                            <template x-for="value in optionsFor(key)" :key="value">
                                                <x-chip
                                                    x-on:click="pick(key, value)"
                                                    x-bind:aria-pressed="current.variant[key] === value"
                                                    x-bind:aria-label="fitsCurrent(key, value) ? null : `${value}, tidak tersedia untuk pilihan ini`"
                                                    x-bind:data-unavailable="fitsCurrent(key, value) ? null : ''"
                                                    class="tabular-nums data-unavailable:border-dashed data-unavailable:bg-surface data-unavailable:text-ink-muted"
                                                    x-text="value"
                                                />
                                            </template>
                                        </div>
                                    </div>
                                </template>
                            @elseif (! empty($product['brand']))
                                <p class="text-sm text-ink-muted">Merek</p>
                                <p class="text-sm font-medium text-ink">{{ $product['brand'] }}</p>
                            @endif

                            <label for="product-qty" class="text-sm text-ink-muted">Jumlah</label>
                            <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
                                <x-quantity-stepper
                                    label="Jumlah"
                                    size="lg"
                                    id="product-qty"
                                    x-ref="quantity"
                                    x-bind:max="Math.max(1, current.stock)"
                                    :max="max(1, (int) $product['stock'])"
                                />
                                <p class="text-sm tabular-nums" :class="current.stock > 0 ? 'text-ink-muted' : 'text-danger font-medium'" aria-live="polite">
                                    <span x-show="current.stock > 0" @if ($isOut) style="display: none" @endif>Stok <span class="font-medium text-ink" x-text="current.stock">{{ $product['stock'] }}</span></span>
                                    <span x-show="current.stock <= 0" @unless ($isOut) style="display: none" @endunless>Stok habis</span>
                                </p>
                            </div>
                        </div>

                        <x-form.error name="quantity" class="mt-2.5" />

                        <div class="mt-6 grid grid-cols-2 gap-3">
                            <x-button
                                type="submit"
                                variant="outline"
                                size="lg"
                                :formaction="route('checkout.direct')"
                                x-bind:disabled="current.stock <= 0"
                                :disabled="$isOut"
                            >
                                Beli Langsung
                            </x-button>
                            <x-button
                                type="submit"
                                size="lg"
                                x-bind:disabled="current.stock <= 0"
                                :disabled="$isOut"
                            >
                                <span x-show="current.stock > 0" @if ($isOut) style="display: none" @endif><span class="sm:hidden">+ Keranjang</span><span class="hidden sm:inline">Tambah ke Keranjang</span></span>
                                <span x-show="current.stock <= 0" @unless ($isOut) style="display: none" @endunless>Stok Habis</span>
                            </x-button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="mt-16 sm:mt-20">
                <h2 class="heading-subpage">Spesifikasi</h2>
                @foreach ($variants as $variant)
                    <dl
                        x-show="currentId === {{ (int) $variant['id'] }}"
                        @if ((int) $variant['id'] !== (int) $product['id']) style="display: none" @endif
                        class="mt-5 grid grid-cols-1 md:grid-cols-2 md:gap-x-14 border-t border-line"
                    >
                        @foreach (array_merge(array_filter(['Merek' => $variant['brand'] ?? null]), $variant['specifications'] ?? [], ['Satuan' => 'Per 1 '.$variant['unit']]) as $specLabel => $specValue)
                            <div class="grid grid-cols-12 gap-4 border-b border-line py-4 text-sm">
                                <dt class="col-span-5 text-ink-muted">{{ $specLabel }}</dt>
                                <dd class="col-span-7 font-medium text-ink">{{ $specValue }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @endforeach
            </div>

            @if ($relatedProducts !== [])
                <div class="mt-16 sm:mt-20">
                    <div class="flex items-center justify-between gap-4">
                        <h2 class="heading-subpage">Material Lainnya</h2>
                        <x-button variant="outline" :href="route('catalog.index')">
                            <span>Lihat semua</span>
                            <x-icon name="arrow-up-right" class="w-3.5 h-3.5" />
                        </x-button>
                    </div>
                    <x-product-grid class="mt-7">
                        @foreach ($relatedProducts as $related)
                            <x-product-card :product="$related" />
                        @endforeach
                    </x-product-grid>
                </div>
            @endif
        </div>
    </x-page>
</x-layouts.store>
