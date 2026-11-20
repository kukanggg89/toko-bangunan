<x-layouts.store :title="'Keranjang Belanja'">
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12">
        <div class="pb-7 flex flex-col sm:flex-row sm:items-end justify-between gap-3">
            <h1 class="font-display text-[clamp(1.85rem,3vw,2.6rem)] font-medium tracking-tight text-ink">
                Keranjang
            </h1>
            <a href="{{ route('catalog.index') }}" class="inline-flex min-h-11 items-center gap-1.5 text-sm font-medium text-ink-muted hover:text-ink transition-colors self-start sm:self-auto">
                <x-icon name="arrow-left" class="w-4 h-4" />
                <span>Lanjut belanja</span>
            </a>
        </div>

        @if ($items !== [])
            <x-checkout-steps :current="1" class="mb-8" />
        @endif

        @if ($items === [])
            <div class="mt-4">
                <x-empty-state
                    icon="bag"
                    title="Keranjang masih kosong"
                    description="Pilih semen, bata ringan, besi, atau bahan lain dari katalog."
                    actionLabel="Lihat Katalog"
                    :actionHref="route('catalog.index')"
                />
            </div>
        @else
            @if ($hasStockIssue)
                <div role="alert" class="mb-6 flex items-start gap-3 rounded-2xl bg-[#FEE2E2] p-4 text-sm text-[#991B1B]">
                    <x-icon name="alert" class="w-5 h-5 shrink-0 mt-0.5" />
                    <p class="font-medium">Sebagian jumlah melebihi stok terbaru. Sesuaikan sebelum checkout.</p>
                </div>
            @endif

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-start">
                <div class="lg:col-span-8 card-float overflow-hidden rounded-3xl px-4 sm:px-6 divide-y divide-line">
                    @foreach ($items as $item)
                        @php($product = $item['product'])
                        <div data-cart-row class="{{ $item['exceeds'] ? '-mx-4 sm:-mx-6 px-4 sm:px-6 bg-[#FEF2F2]' : '' }} flex gap-4 sm:gap-5 py-4 sm:py-5">
                            <a href="{{ route('catalog.show', $product['slug']) }}" class="h-20 w-20 sm:h-28 sm:w-28 shrink-0 overflow-hidden rounded-2xl bg-surface">
                                <x-picture
                                    :src="$product['image']"
                                    :alt="$product['name']"
                                    width="160"
                                    height="160"
                                    class="h-full w-full object-cover"
                                />
                            </a>

                            <div class="flex min-w-0 flex-1 flex-col">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <a href="{{ route('catalog.show', $product['slug']) }}" class="font-display text-base font-medium text-ink hover:text-accent transition-colors">
                                            {{ \App\Support\ProductCatalog::title($product) }}
                                        </a>
                                        @if (\App\Support\ProductCatalog::variantLabel($product) !== '')
                                            <p class="mt-0.5 text-sm text-ink-muted">{{ \App\Support\ProductCatalog::variantLabel($product) }}</p>
                                        @endif
                                        <p class="mt-0.5 text-sm text-ink-muted tabular-nums">
                                            Rp {{ number_format((int) $product['price'], 0, ',', '.') }} / {{ $product['unit'] }}
                                        </p>
                                        @if ($item['exceeds'])
                                            <p class="mt-1.5 text-xs font-medium text-[#991B1B]">
                                                Stok tersisa {{ $item['available'] }} {{ $product['unit'] }}.
                                            </p>
                                        @endif
                                    </div>

                                    <form action="{{ route('cart.destroy', $item['id']) }}" method="POST" class="-mr-2.5 -mt-2.5 shrink-0">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" aria-label="Hapus {{ $product['name'] }} dari keranjang" class="inline-flex h-11 w-11 items-center justify-center rounded-full text-ink-muted hover:text-[#991B1B] hover:bg-[#FEE2E2]/70 transition-colors">
                                            <x-icon name="trash" class="w-[18px] h-[18px]" />
                                        </button>
                                    </form>
                                </div>

                                <div class="mt-auto flex flex-wrap items-center justify-between gap-x-3 gap-y-2 pt-3">
                                    <p data-line-subtotal class="font-display text-lg font-semibold text-ink tabular-nums">
                                        Rp {{ number_format((int) $item['subtotal'], 0, ',', '.') }}
                                    </p>

                                    <form action="{{ route('cart.update', $item['id']) }}" method="POST" data-cart-auto-form>
                                        @csrf
                                        @method('PATCH')
                                        <div data-stepper class="inline-flex items-center overflow-hidden rounded-full border border-ink/20 bg-canvas">
                                            <button type="button" data-stepper-dec aria-label="Kurangi jumlah {{ $product['name'] }}" class="inline-flex h-10 w-10 items-center justify-center text-ink hover:bg-surface disabled:opacity-35 transition-colors">
                                                <x-icon name="minus" class="w-4 h-4" />
                                            </button>
                                            <input
                                                type="number"
                                                name="quantity"
                                                min="1"
                                                max="{{ max(1, $item['available']) }}"
                                                value="{{ $item['quantity'] }}"
                                                aria-label="Jumlah {{ $product['name'] }}"
                                                class="h-10 w-12 bg-canvas text-center text-sm font-semibold text-ink tabular-nums focus:outline-none"
                                            >
                                            <button type="button" data-stepper-inc aria-label="Tambah jumlah {{ $product['name'] }}" class="inline-flex h-10 w-10 items-center justify-center text-ink hover:bg-surface disabled:opacity-35 transition-colors">
                                                <x-icon name="plus" class="w-4 h-4" />
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <aside class="lg:col-span-4 lg:sticky lg:top-24 rounded-[1.875rem] bg-surface p-2 ring-1 ring-line shadow-float">
                    <div class="rounded-[1.375rem] bg-canvas p-5 sm:p-6 shadow-[0_1px_3px_rgba(24,24,27,0.06)]">
                        <h2 class="font-display text-base font-medium text-ink">Ringkasan</h2>

                        <dl class="mt-5 space-y-4 border-b border-line pb-5">
                            <div class="flex items-baseline justify-between gap-2">
                                <dt class="text-[15px] text-ink-muted">Subtotal</dt>
                                <dd data-cart-subtotal class="text-base font-semibold text-ink tabular-nums">Rp {{ number_format((int) $subtotal, 0, ',', '.') }}</dd>
                            </div>
                            <div class="flex items-baseline justify-between gap-2">
                                <dt class="text-[15px] text-ink-muted">Ongkir</dt>
                                <dd class="text-base font-semibold text-ink">Sesuai wilayah</dd>
                            </div>
                        </dl>

                        <div class="mt-5 flex items-baseline justify-between gap-2">
                            <span class="text-base font-medium text-ink">Subtotal</span>
                            <span data-cart-subtotal class="font-display text-2xl font-semibold text-ink tabular-nums">
                                Rp {{ number_format((int) $subtotal, 0, ',', '.') }}
                            </span>
                        </div>

                        <div class="mt-6">
                            @if ($hasStockIssue)
                                <button type="button" disabled class="w-full min-h-11 rounded-full bg-control/50 px-6 py-3 text-sm font-medium text-white">
                                    Sesuaikan Stok Dulu
                                </button>
                            @else
                                <a href="{{ route('checkout.index') }}" class="btn-press flex w-full min-h-11 items-center justify-center gap-2 rounded-full bg-ink px-6 py-3 text-sm font-medium text-white hover:bg-[#27272A]">
                                    <span>Lanjut Checkout</span>
                                    <x-icon name="arrow-right" class="w-4 h-4" />
                                </a>
                            @endif
                        </div>
                    </div>
                </aside>
            </div>
        @endif
    </section>
</x-layouts.store>
