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

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                <div class="lg:col-span-8 space-y-4">
                    @foreach ($items as $item)
                        @php($product = $item['product'])
                        <div data-cart-row class="{{ $item['exceeds'] ? 'bg-[#FEF2F2] ring-1 ring-[#991B1B]/40' : 'card-float' }} rounded-3xl p-4 sm:p-5">
                            <div class="flex flex-col sm:flex-row gap-4 sm:items-center">
                                <a href="{{ route('catalog.show', $product['slug']) }}" class="h-24 w-24 shrink-0 overflow-hidden rounded-2xl bg-surface">
                                    <x-picture
                                        :src="$product['image']"
                                        :alt="$product['name']"
                                        width="160"
                                        height="160"
                                        class="h-full w-full object-cover"
                                    />
                                </a>

                                <div class="flex-1 min-w-0">
                                    <a href="{{ route('catalog.show', $product['slug']) }}" class="font-display text-base font-medium text-ink hover:text-accent transition-colors">
                                        {{ $product['name'] }}
                                    </a>
                                    <p class="mt-1 text-sm text-ink-muted tabular-nums">
                                        Rp {{ number_format((int) $product['price'], 0, ',', '.') }} / {{ $product['unit'] }}
                                    </p>
                                    @if ($item['exceeds'])
                                        <p class="mt-1.5 text-xs font-medium text-[#991B1B]">
                                            Stok tersisa {{ $item['available'] }} {{ $product['unit'] }}.
                                        </p>
                                    @endif
                                </div>

                                <div class="flex flex-wrap sm:flex-col items-center sm:items-end justify-between gap-3 pt-2 sm:pt-0">
                                    <p data-line-subtotal class="font-display text-base sm:text-lg font-semibold text-ink tabular-nums">
                                        Rp {{ number_format((int) $item['subtotal'], 0, ',', '.') }}
                                    </p>

                                    <div class="flex items-center gap-2">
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

                                        <form action="{{ route('cart.destroy', $item['id']) }}" method="POST">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" aria-label="Hapus {{ $product['name'] }} dari keranjang" class="inline-flex h-10 w-10 items-center justify-center rounded-full border border-ink/15 bg-canvas text-ink-muted hover:border-[#991B1B]/40 hover:text-[#991B1B] hover:bg-[#FEE2E2]/60 transition-colors">
                                                <x-icon name="trash" class="w-4 h-4" />
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <aside class="lg:col-span-4 rounded-3xl bg-surface p-6 sm:p-7 lg:sticky lg:top-24">
                    <h2 class="font-display text-xl font-medium text-ink">Ringkasan</h2>

                    <dl class="mt-5 space-y-3 text-sm border-b border-line pb-5">
                        <div class="flex items-center justify-between gap-2">
                            <dt class="text-ink-muted">Subtotal</dt>
                            <dd data-cart-subtotal class="font-medium text-ink tabular-nums">Rp {{ number_format((int) $subtotal, 0, ',', '.') }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <dt class="text-ink-muted">Ongkir</dt>
                            <dd class="text-ink-muted">Sesuai zona</dd>
                        </div>
                    </dl>

                    <div class="mt-5 flex items-baseline justify-between gap-2">
                        <span class="text-sm font-medium text-ink">Total sementara</span>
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
                                <x-icon name="arrow-up-right" class="w-4 h-4" />
                            </a>
                        @endif
                    </div>
                </aside>
            </div>
        @endif
    </section>
</x-layouts.store>
