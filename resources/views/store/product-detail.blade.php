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
@endphp

<x-layouts.store :title="$product['name']" :metaDescription="$product['description']">
    <section
        x-data="productVariants(@js($variantPayload), {{ (int) $product['id'] }})"
        class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-10"
    >
        <nav aria-label="Breadcrumb" class="mb-6 flex flex-wrap items-center gap-2 text-xs sm:text-sm text-ink-muted">
            <a href="{{ route('home') }}" class="hover:text-ink transition-colors">Beranda</a>
            <span aria-hidden="true">/</span>
            <a href="{{ route('catalog.index') }}" class="hover:text-ink transition-colors">Katalog</a>
            @if (! empty($product['category']))
                <span aria-hidden="true">/</span>
                <a href="{{ route('catalog.index', ['kategori' => $product['category']['slug']]) }}" class="hover:text-ink transition-colors">{{ $product['category']['name'] }}</a>
            @endif
            <span aria-hidden="true">/</span>
            <span class="text-ink font-medium">{{ $title }}</span>
        </nav>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-14 items-start">
            <div class="lg:col-span-6 lg:sticky lg:top-24">
                <div class="aspect-square w-full overflow-hidden rounded-3xl bg-surface">
                    <x-picture
                        :src="$product['image']"
                        :alt="$title"
                        width="640"
                        height="640"
                        fetchpriority="high"
                        class="h-full w-full object-cover"
                    />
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
                    <span class="font-display text-2xl sm:text-3xl font-semibold text-ink tabular-nums" x-text="formattedPrice">Rp {{ number_format((int) $product['price'], 0, ',', '.') }}</span>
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
                                    <button
                                        type="button"
                                        @click="pickBrand(brand)"
                                        :aria-pressed="current.brand === brand"
                                        :class="current.brand === brand ? 'border-ink bg-ink text-white' : 'border-ink/25 bg-canvas text-ink hover:border-ink hover:bg-surface'"
                                        class="btn-press inline-flex min-h-11 items-center rounded-full border px-4 text-sm font-medium"
                                        x-text="brand"
                                    ></button>
                                </template>
                            </div>

                            <template x-for="key in attributeKeys" :key="key">
                                <div class="contents">
                                    <p :id="`variant-${key}`" class="text-sm text-ink-muted" x-text="key"></p>
                                    <div role="group" :aria-labelledby="`variant-${key}`" class="flex flex-wrap gap-2">
                                        <template x-for="value in optionsFor(key)" :key="value">
                                            <button
                                                type="button"
                                                @click="pick(key, value)"
                                                :aria-pressed="current.variant[key] === value"
                                                :aria-label="fitsCurrent(key, value) ? null : `${value}, tidak tersedia untuk pilihan ini`"
                                                :class="current.variant[key] === value
                                                    ? 'border-ink bg-ink text-white'
                                                    : (fitsCurrent(key, value) ? 'border-ink/25 bg-canvas text-ink hover:border-ink hover:bg-surface' : 'border-dashed border-ink/20 bg-surface text-ink-muted hover:border-ink/50')"
                                                class="btn-press inline-flex min-h-11 items-center rounded-full border px-4 text-sm font-medium tabular-nums"
                                                x-text="value"
                                            ></button>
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
                            <div data-stepper class="inline-flex items-center overflow-hidden rounded-full border border-ink/20 bg-canvas">
                                <button type="button" data-stepper-dec aria-label="Kurangi jumlah" class="inline-flex h-11 w-11 items-center justify-center text-ink hover:bg-surface disabled:opacity-35 transition-colors">
                                    <x-icon name="minus" class="w-4 h-4" />
                                </button>
                                <input
                                    id="product-qty"
                                    x-ref="quantity"
                                    type="number"
                                    name="quantity"
                                    min="1"
                                    :max="Math.max(1, current.stock)"
                                    max="{{ max(1, (int) $product['stock']) }}"
                                    step="1"
                                    value="1"
                                    class="h-11 w-12 bg-canvas text-center text-sm font-semibold text-ink tabular-nums focus:outline-none"
                                >
                                <button type="button" data-stepper-inc aria-label="Tambah jumlah" class="inline-flex h-11 w-11 items-center justify-center text-ink hover:bg-surface disabled:opacity-35 transition-colors">
                                    <x-icon name="plus" class="w-4 h-4" />
                                </button>
                            </div>
                            <p class="text-sm tabular-nums" :class="current.stock > 0 ? 'text-ink-muted' : 'text-[#991B1B] font-medium'" aria-live="polite">
                                <span x-show="current.stock > 0" @if ($isOut) style="display: none" @endif>Stok <span class="font-medium text-ink" x-text="current.stock">{{ $product['stock'] }}</span></span>
                                <span x-show="current.stock <= 0" @unless ($isOut) style="display: none" @endunless>Stok habis</span>
                            </p>
                        </div>
                    </div>

                    @error('quantity')
                        <p class="mt-2.5 text-xs font-medium text-[#991B1B]">{{ $message }}</p>
                    @enderror

                    <div class="mt-6 grid grid-cols-2 gap-3">
                        <button
                            type="submit"
                            formaction="{{ route('checkout.direct') }}"
                            :disabled="current.stock <= 0"
                            @disabled($isOut)
                            class="btn-press inline-flex min-h-12 items-center justify-center rounded-full border border-ink bg-canvas px-3 sm:px-5 text-sm font-medium text-ink hover:bg-surface disabled:border-ink/20 disabled:text-ink-muted disabled:bg-canvas"
                        >
                            Beli Langsung
                        </button>
                        <button
                            type="submit"
                            :disabled="current.stock <= 0"
                            @disabled($isOut)
                            class="btn-press inline-flex min-h-12 items-center justify-center rounded-full bg-ink px-3 sm:px-5 text-sm font-medium text-white hover:bg-[#27272A] disabled:bg-control/50"
                        >
                            <span x-show="current.stock > 0" @if ($isOut) style="display: none" @endif><span class="sm:hidden">+ Keranjang</span><span class="hidden sm:inline">Tambah ke Keranjang</span></span>
                            <span x-show="current.stock <= 0" @unless ($isOut) style="display: none" @endunless>Stok Habis</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="mt-16 sm:mt-20">
            <h2 class="font-display text-2xl font-medium tracking-tight text-ink">Spesifikasi</h2>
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
                    <h2 class="font-display text-2xl font-medium tracking-tight text-ink">Material Lainnya</h2>
                    <a href="{{ route('catalog.index') }}" class="btn-press inline-flex min-h-11 items-center gap-1.5 rounded-full border border-ink/25 bg-canvas px-5 text-sm font-medium text-ink hover:border-ink hover:bg-surface">
                        <span>Lihat semua</span>
                        <x-icon name="arrow-up-right" class="w-3.5 h-3.5" />
                    </a>
                </div>
                <div class="mt-7 grid grid-cols-2 lg:grid-cols-4 gap-x-4 gap-y-8 sm:gap-x-7 sm:gap-y-10">
                    @foreach ($relatedProducts as $related)
                        <x-product-card :product="$related" />
                    @endforeach
                </div>
            </div>
        @endif
    </section>
</x-layouts.store>
