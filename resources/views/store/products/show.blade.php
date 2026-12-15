@php
    $title = $product['name'];
    $variantPayload = array_map(fn (array $v): array => [
        'id' => $v['id'],
        'url' => route('catalog.show', ['slug' => $product['slug'], 'varian' => $v['id']]),
        'brand' => $v['brand'] ?? '',
        'variant' => (object) ($v['name'] !== '' ? ['Varian' => $v['name']] : []),
        'price' => $v['price'],
        'stock' => $v['stock'],
        'min_stock' => $v['min_stock'],
        'unit' => $v['unit'],
        'color' => $v['color'],
    ], $variants);
    $brandNames = array_values(array_unique(array_column($variantPayload, 'brand')));
    $showBrandRow = count($brandNames) > 1;
    $hasColors = count(array_filter(array_column($variants, 'color'))) === count($variants);
    $showVariantRow = ! $hasColors && count(array_unique(array_column($variants, 'name'))) > 1;
    $isOut = $selected['stock'] <= 0;
    $isLow = ! $isOut && $selected['stock'] <= $selected['min_stock'];
    $breadcrumbs = [
        'Beranda' => route('home'),
        'Katalog' => route('catalog.index'),
        $product['category']['name'] => route('catalog.index', ['kategori' => $product['category']['slug']]),
    ];
@endphp

<x-layouts.store :title="$title" :metaDescription="$product['description']">
    <x-layouts.page>
        <div x-data="productVariants(@js($variantPayload), {{ $selected['id'] }})">
            <x-navigation.breadcrumb :links="$breadcrumbs" :current="$title" class="mb-6" />

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-14 items-start">
                <div class="lg:col-span-6 lg:sticky lg:top-24">
                    <div class="aspect-square w-full overflow-hidden rounded-3xl bg-surface">
                        <x-media.picture :src="$product['image']" :alt="$title" width="640" height="640" fetchpriority="high" class="h-full w-full object-cover" />
                    </div>
                </div>

                <div class="lg:col-span-6">
                    <p class="text-sm font-medium text-accent">{{ $product['category']['name'] }}</p>

                    <h1 class="mt-2 font-display text-[clamp(1.85rem,3vw,2.5rem)] font-semibold leading-[1.1] tracking-[-0.02em] text-ink">
                        {{ $title }}
                    </h1>

                    <p class="mt-4 flex flex-wrap items-baseline gap-x-2 gap-y-1">
                        <span class="font-display text-2xl sm:text-3xl font-semibold text-ink tabular-nums" x-text="formattedPrice">@rupiah($selected['price'])</span>
                        <span class="text-sm text-ink-muted">/ <span x-text="current.unit">{{ $selected['unit'] }}</span></span>
                    </p>

                    @if ($product['description'] !== '')
                        <p class="mt-5 text-sm sm:text-md leading-relaxed text-ink-muted">
                            {{ $product['description'] }}
                        </p>
                    @endif

                    <form id="product-buy-form" action="{{ route('cart.store') }}" method="POST" data-ajax-cart-add class="mt-7 border-t border-line pt-6">
                        @csrf
                        <input type="hidden" name="variant_id" :value="currentId" value="{{ $selected['id'] }}">

                        <div class="grid grid-cols-[5rem_1fr] sm:grid-cols-[6rem_1fr] gap-x-4 gap-y-4 items-center">
                            @if ($showBrandRow)
                                <p id="variant-brand" class="text-sm text-ink-muted">Merek</p>
                                <div role="group" aria-labelledby="variant-brand" class="flex flex-wrap gap-2">
                                    <template x-for="brand in brands" :key="brand">
                                        <x-navigation.chip x-on:click="pickBrand(brand)" x-bind:aria-pressed="current.brand === brand" x-text="brand || 'Tanpa merek'" />
                                    </template>
                                </div>
                            @elseif ($brandNames[0] !== '')
                                <p class="text-sm text-ink-muted">Merek</p>
                                <p class="text-sm font-medium text-ink">{{ $brandNames[0] }}</p>
                            @endif

                            @if ($hasColors)
                                <p id="variant-color" class="text-sm text-ink-muted">Warna</p>
                                <div class="relative min-w-0" x-on:click.outside="closeColors()" x-on:keydown.escape="closeColors(); $refs.colorTrigger.focus()">
                                    <button
                                        type="button"
                                        x-ref="colorTrigger"
                                        x-on:click="colorsOpen ? closeColors() : openColors()"
                                        aria-haspopup="dialog"
                                        aria-controls="color-panel"
                                        aria-labelledby="variant-color color-current"
                                        x-bind:aria-expanded="colorsOpen"
                                        class="transition-control relative flex h-11 w-full items-center gap-2.5 rounded-xl border border-ink/20 bg-canvas pl-2 pr-10 text-left text-sm font-medium text-ink hover:border-ink hover:bg-surface"
                                    >
                                        <span class="size-7 shrink-0 rounded-md inset-ring inset-ring-ink/10" style="background-color: {{ $selected['color']['hex'] }}" x-bind:style="{ backgroundColor: previewed.color.hex }"></span>
                                        <span id="color-current" class="flex min-w-0 flex-1 items-baseline justify-between gap-3">
                                            <span class="truncate" x-text="previewed.variant.Varian">{{ $selected['name'] }}</span>
                                            <span class="shrink-0 text-xs font-normal text-ink-muted tabular-nums" x-text="previewed.color.code">{{ $selected['color']['code'] }}</span>
                                        </span>
                                        <x-icon name="chevron-down" class="absolute right-3.5 h-4 w-4 text-ink-muted transition-transform duration-150" x-bind:class="colorsOpen ? 'rotate-180' : ''" />
                                    </button>

                                    <div
                                        id="color-panel"
                                        x-show="colorsOpen"
                                        x-cloak
                                        x-transition.opacity.duration.120ms
                                        role="dialog"
                                        aria-label="Pilih warna"
                                        class="absolute -left-24 right-0 z-40 mt-2 rounded-2xl bg-canvas p-3 shadow-overlay sm:left-0"
                                    >
                                        @if (count($variants) > 12)
                                            <div class="relative mb-2">
                                                <label for="color-search" class="sr-only">Cari warna</label>
                                                <x-icon name="search" class="pointer-events-none absolute left-3.5 top-3 h-4 w-4 text-ink-muted" />
                                                <input
                                                    id="color-search"
                                                    type="text"
                                                    x-ref="colorSearch"
                                                    x-model="colorQuery"
                                                    x-on:keydown.enter.prevent
                                                    autocomplete="off"
                                                    placeholder="Cari nama atau kode"
                                                    class="h-10 w-full rounded-xl border border-ink/20 bg-canvas pl-10 pr-3 text-sm text-ink placeholder:text-ink-muted focus:border-ink focus:outline-none"
                                                >
                                            </div>
                                        @endif

                                        <div class="grid max-h-60 grid-cols-[repeat(auto-fill,minmax(2.25rem,1fr))] gap-1.5 overflow-y-auto overscroll-contain p-1" x-on:mouseleave="hovered = null">
                                            <template x-for="variant in shownSwatches" :key="variant.id">
                                                <button
                                                    type="button"
                                                    x-on:click="chooseColor(variant)"
                                                    x-on:mouseenter="hovered = variant"
                                                    x-on:focus="hovered = variant"
                                                    x-bind:aria-pressed="variant.id === currentId"
                                                    x-bind:aria-label="colorLabel(variant)"
                                                    x-bind:style="{ backgroundColor: variant.color.hex }"
                                                    class="aspect-square rounded-lg inset-ring inset-ring-ink/10 transition-[scale] duration-100 hover:scale-110 aria-pressed:ring-2 aria-pressed:ring-ink aria-pressed:ring-offset-2 aria-pressed:ring-offset-canvas motion-reduce:transition-none"
                                                ></button>
                                            </template>
                                        </div>

                                        <p x-show="shownSwatches.length === 0" x-cloak class="px-1 py-2 text-sm text-ink-muted">Warna tidak ketemu.</p>
                                        <p class="mt-2 px-1 text-xs text-ink-muted">Warna di layar bisa sedikit beda dari cat asli.</p>
                                    </div>
                                </div>
                            @elseif ($showVariantRow)
                                <p id="variant-name" class="text-sm text-ink-muted">Varian</p>
                                <div role="group" aria-labelledby="variant-name" class="flex flex-wrap gap-2">
                                    <template x-for="value in optionsFor('Varian')" :key="value">
                                        <x-navigation.chip
                                            x-on:click="pick('Varian', value)"
                                            x-bind:aria-pressed="current.variant.Varian === value"
                                            x-bind:aria-label="fitsCurrent('Varian', value) ? null : `${value}, tidak tersedia untuk pilihan ini`"
                                            x-bind:data-unavailable="fitsCurrent('Varian', value) ? null : ''"
                                            class="tabular-nums data-unavailable:border-dashed data-unavailable:bg-surface data-unavailable:text-ink-muted"
                                            x-text="value"
                                        />
                                    </template>
                                </div>
                            @elseif ($selected['name'] !== '')
                                <p class="text-sm text-ink-muted">Varian</p>
                                <p class="text-sm font-medium text-ink">{{ $selected['name'] }}</p>
                            @endif

                            <label for="product-qty" class="text-sm text-ink-muted">Jumlah</label>
                            <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
                                <x-form.quantity
                                    label="Jumlah"
                                    size="lg"
                                    id="product-qty"
                                    x-ref="quantity"
                                    x-on:input="setQuantity($event.target.value)"
                                    x-on:change="setQuantity($event.target.value)"
                                    x-bind:max="Math.max(1, current.stock)"
                                    :max="max(1, $selected['stock'])"
                                />
                                <p class="text-sm tabular-nums" :class="current.stock > 0 ? 'text-ink-muted' : 'text-danger font-medium'" aria-live="polite">
                                    <span x-show="current.stock > 0 && ! isLowStock" @if ($isOut || $isLow) style="display: none" @endif>Stok <span class="font-medium text-ink" x-text="current.stock">{{ $selected['stock'] }}</span></span>
                                    <span x-show="isLowStock" class="inline-flex items-center gap-1 font-medium text-warning" @unless ($isLow) style="display: none" @endunless><x-icon name="alert" class="w-4 h-4" />Sisa <span x-text="current.stock">{{ $selected['stock'] }}</span></span>
                                    <span x-show="current.stock <= 0" @unless ($isOut) style="display: none" @endunless>Stok habis</span>
                                </p>
                            </div>
                        </div>

                        <x-form.error name="quantity" class="mt-2.5" />

                        <div class="mt-6 flex items-baseline justify-between gap-4 border-t border-line pt-5">
                            <p class="text-sm text-ink-muted">Subtotal</p>
                            <p class="font-display text-xl font-semibold text-ink tabular-nums" aria-live="polite" x-text="formattedSubtotal">@rupiah($selected['price'])</p>
                        </div>

                        <div x-ref="buyActions" class="mt-4 grid grid-cols-2 gap-3">
                            @if ($canShop)
                            <x-button
                                type="submit"
                                variant="outline"
                                size="lg"
                                :formaction="route('checkout.direct')"
                                x-bind:disabled="current.stock <= 0"
                                :disabled="$isOut"
                            >
                                Beli langsung
                            </x-button>
                            <x-button
                                type="submit"
                                size="lg"
                                x-bind:disabled="current.stock <= 0"
                                :disabled="$isOut"
                            >
                                <span x-show="current.stock > 0" @if ($isOut) style="display: none" @endif><span class="sm:hidden">+ Keranjang</span><span class="hidden sm:inline">Tambah ke keranjang</span></span>
                                <span x-show="current.stock <= 0" @unless ($isOut) style="display: none" @endunless>Stok habis</span>
                            </x-button>
                            @endif
                        </div>

                        @if ($product['calculable'])
                            <x-button.link :href="route('calculator', ['bahan' => $product['slug']])" icon="ruler" trailingIcon="arrow-right" class="mt-3">
                                Hitung kebutuhan bahan
                            </x-button.link>
                        @endif
                    </form>

                    @if ($canShop)
                    <div
                        x-show="showStickyBar"
                        x-cloak
                        x-transition:enter="motion-safe:transition motion-safe:duration-200 motion-safe:ease-out"
                        x-transition:enter-start="motion-safe:translate-y-full opacity-0"
                        x-transition:leave="motion-safe:transition motion-safe:duration-150 motion-safe:ease-in"
                        x-transition:leave-end="motion-safe:translate-y-full opacity-0"
                        class="fixed inset-x-0 bottom-0 z-30 border-t border-line bg-canvas pb-[env(safe-area-inset-bottom)] lg:hidden"
                    >
                        <div class="page-gutter flex items-center justify-between gap-4 py-3">
                            <div class="min-w-0">
                                <p class="truncate text-xs text-ink-muted">{{ $title }}</p>
                                <p class="whitespace-nowrap font-display text-lg font-semibold text-ink tabular-nums" x-text="formattedSubtotal">@rupiah($selected['price'])</p>
                            </div>
                            <x-button
                                type="submit"
                                form="product-buy-form"
                                size="lg"
                                class="shrink-0"
                                x-bind:disabled="current.stock <= 0"
                                :disabled="$isOut"
                            >
                                <span x-text="current.stock > 0 ? 'Tambah ke keranjang' : 'Stok habis'">{{ $isOut ? 'Stok habis' : 'Tambah ke keranjang' }}</span>
                            </x-button>
                        </div>
                    </div>
                    @endif
                </div>
            </div>

            @if ($relatedProducts !== [])
                <div class="mt-16 sm:mt-20">
                    <div class="flex items-center justify-between gap-4">
                        <h2 class="heading-subpage">Material lainnya</h2>
                        <x-button variant="outline" :href="route('catalog.index')" trailingIcon="arrow-up-right" class="shrink-0 whitespace-nowrap">Lihat semua</x-button>
                    </div>
                    <x-product.grid class="mt-7">
                        @foreach ($relatedProducts as $related)
                            <x-product.card :product="$related" />
                        @endforeach
                    </x-product.grid>
                </div>
            @endif
        </div>
    </x-layouts.page>
</x-layouts.store>
