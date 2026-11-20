@php
    $stock = (int) $product['stock'];
    $minStock = (int) ($product['min_stock'] ?? 0);
    $isOut = $stock <= 0;
    $isLow = ! $isOut && $stock <= $minStock;
    $formattedPrice = 'Rp '.number_format((int) $product['price'], 0, ',', '.');
@endphp

<x-layouts.store :title="$product['name']" :metaDescription="$product['description']">
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-10">
        <nav aria-label="Breadcrumb" class="mb-6 flex flex-wrap items-center gap-2 text-xs sm:text-sm text-ink-muted">
            <a href="{{ route('home') }}" class="hover:text-ink transition-colors">Beranda</a>
            <span aria-hidden="true">/</span>
            <a href="{{ route('catalog.index') }}" class="hover:text-ink transition-colors">Katalog</a>
            @if (! empty($product['category']))
                <span aria-hidden="true">/</span>
                <a href="{{ route('catalog.index', ['kategori' => $product['category']['slug']]) }}" class="hover:text-ink transition-colors">{{ $product['category']['name'] }}</a>
            @endif
            <span aria-hidden="true">/</span>
            <span class="text-ink font-medium truncate max-w-[220px] sm:max-w-none">{{ $product['name'] }}</span>
        </nav>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-14 items-start">
            <div class="lg:col-span-6 lg:sticky lg:top-24">
                <div class="relative aspect-square w-full overflow-hidden rounded-3xl bg-surface">
                    <x-picture
                        :src="$product['image']"
                        :alt="$product['name']"
                        width="640"
                        height="640"
                        fetchpriority="high"
                        class="h-full w-full object-cover"
                    />
                    @if ($isOut)
                        <span class="absolute left-4 top-4 rounded-full bg-[#FEE2E2] px-3.5 py-1.5 text-xs font-medium text-[#991B1B]">
                            Habis
                        </span>
                    @elseif ($isLow)
                        <span class="absolute left-4 top-4 rounded-full bg-[#FFEDD5] px-3.5 py-1.5 text-xs font-medium text-[#9A3412]">
                            Stok Menipis
                        </span>
                    @endif
                </div>
            </div>

            <div class="lg:col-span-6 flex flex-col">
                @if (! empty($product['category']['name']))
                    <p class="text-sm font-medium text-accent">{{ $product['category']['name'] }}</p>
                @endif

                <h1 class="mt-2 font-display text-[clamp(1.85rem,3vw,2.6rem)] font-medium leading-[1.12] tracking-tight text-ink">
                    {{ $product['name'] }}
                </h1>

                <div class="mt-4 flex flex-wrap items-baseline gap-x-2 gap-y-1">
                    <p class="font-display text-2xl sm:text-3xl font-semibold text-ink tabular-nums">
                        {{ $formattedPrice }}
                    </p>
                    <span class="text-sm text-ink-muted">/ {{ $product['unit'] }}</span>
                </div>

                <p class="mt-2 text-sm tabular-nums {{ $isOut ? 'text-[#991B1B] font-medium' : ($isLow ? 'text-[#9A3412] font-medium' : 'text-ink-muted') }}">
                    @if ($isOut)
                        Stok sedang habis
                    @elseif ($isLow)
                        Stok tersisa {{ $stock }} {{ $product['unit'] }}
                    @else
                        Stok tersedia <span class="font-medium text-ink">{{ $stock }} {{ $product['unit'] }}</span>
                    @endif
                </p>

                <p class="mt-5 text-sm sm:text-[15px] leading-relaxed text-ink-muted">
                    {{ $product['description'] }}
                </p>

                <form action="{{ route('cart.store') }}" method="POST" data-ajax-cart-add class="mt-7 rounded-3xl bg-surface p-5 sm:p-6">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product['id'] }}">

                    <div class="flex flex-col sm:flex-row sm:items-end gap-4">
                        <div>
                            <label for="product-qty" class="block text-xs font-medium text-ink-muted mb-2">
                                Jumlah ({{ $product['unit'] }})
                            </label>
                            <div data-stepper class="inline-flex items-center overflow-hidden rounded-full border border-ink/20 bg-canvas">
                                <button
                                    type="button"
                                    data-stepper-dec
                                    aria-label="Kurangi jumlah"
                                    @disabled($isOut)
                                    class="inline-flex h-11 w-11 items-center justify-center text-ink hover:bg-surface disabled:opacity-35 transition-colors"
                                >
                                    <x-icon name="minus" class="w-4 h-4" />
                                </button>
                                <input
                                    id="product-qty"
                                    type="number"
                                    name="quantity"
                                    min="1"
                                    max="{{ max(1, $stock) }}"
                                    step="1"
                                    value="1"
                                    @disabled($isOut)
                                    class="h-11 w-14 bg-canvas text-center text-sm font-semibold text-ink tabular-nums focus:outline-none"
                                >
                                <button
                                    type="button"
                                    data-stepper-inc
                                    aria-label="Tambah jumlah"
                                    @disabled($isOut)
                                    class="inline-flex h-11 w-11 items-center justify-center text-ink hover:bg-surface disabled:opacity-35 transition-colors"
                                >
                                    <x-icon name="plus" class="w-4 h-4" />
                                </button>
                            </div>
                        </div>

                        <button
                            type="submit"
                            @disabled($isOut)
                            class="btn-press flex-1 inline-flex min-h-11 items-center justify-center gap-2 rounded-full bg-ink px-6 py-3 text-sm font-medium text-white hover:bg-[#27272A] disabled:bg-control/50"
                        >
                            <x-icon name="bag" class="w-4 h-4" />
                            <span>{{ $isOut ? 'Stok Habis' : 'Tambah ke Keranjang' }}</span>
                        </button>
                    </div>

                    @error('quantity')
                        <p class="mt-2.5 text-xs font-medium text-[#991B1B]">{{ $message }}</p>
                    @enderror
                </form>

                @if (! empty($product['specifications']))
                    <div class="mt-9">
                        <h2 class="font-display text-lg font-medium text-ink">Spesifikasi</h2>
                        <dl class="mt-4 border-y border-line divide-y divide-line">
                            @foreach ($product['specifications'] as $specLabel => $specValue)
                                <div class="grid grid-cols-1 sm:grid-cols-12 gap-1 sm:gap-4 py-4 text-sm">
                                    <dt class="sm:col-span-5 text-ink-muted">{{ $specLabel }}</dt>
                                    <dd class="sm:col-span-7 font-medium text-ink">{{ $specValue }}</dd>
                                </div>
                            @endforeach
                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-1 sm:gap-4 py-4 text-sm">
                                <dt class="sm:col-span-5 text-ink-muted">Satuan</dt>
                                <dd class="sm:col-span-7 font-medium text-ink">Per 1 {{ $product['unit'] }}</dd>
                            </div>
                        </dl>
                    </div>
                @endif

                <div class="mt-7 card-float rounded-2xl p-5 flex items-center gap-3.5 text-sm">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-surface text-accent">
                        <x-icon name="truck" class="w-5 h-5" />
                    </span>
                    <div>
                        <p class="font-display font-medium text-ink">Armada toko satu kota</p>
                        <p class="text-ink-muted">Ongkir mulai Rp {{ number_format(min(array_column($zones, 'fee') ?: [25000]), 0, ',', '.') }} sesuai zona.</p>
                    </div>
                </div>
            </div>
        </div>

        @if ($relatedProducts !== [])
            <div class="mt-16 pt-12 border-t border-line/70">
                <div class="flex items-center justify-between gap-4">
                    <h2 class="font-display text-2xl font-medium tracking-tight text-ink">Material Lainnya</h2>
                    <a href="{{ route('catalog.index') }}" class="btn-press inline-flex min-h-10 items-center gap-1.5 rounded-full border border-ink/25 bg-canvas px-5 text-sm font-medium text-ink hover:border-ink hover:bg-surface">
                        <span>Lihat semua</span>
                        <x-icon name="arrow-up-right" class="w-3.5 h-3.5" />
                    </a>
                </div>
                <div class="mt-7 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-x-7 gap-y-10">
                    @foreach (array_slice($relatedProducts, 0, 3) as $related)
                        <x-product-card :product="$related" />
                    @endforeach
                </div>
            </div>
        @endif
    </section>
</x-layouts.store>
