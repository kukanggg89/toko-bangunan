<x-layouts.store :title="'Keranjang Belanja'">
    <x-layouts.page>
        <x-layouts.page-header title="Keranjang">
            <x-button.link :href="route('catalog.index')" icon="arrow-left">Lanjut belanja</x-button.link>
        </x-layouts.page-header>

        @if ($items === [])
            <x-feedback.empty-state
                framed
                class="mt-4"
                icon="bag"
                title="Keranjang masih kosong"
                description="Pilih bahan dari katalog."
                actionLabel="Lihat katalog"
                :actionHref="route('catalog.index')"
            />
        @else
            <x-checkout.steps :current="1" class="mb-8" />

            @if ($hasStockIssue)
                <x-feedback.notice class="mb-6">
                    <p class="font-medium">Sebagian jumlah melebihi stok terbaru. Sesuaikan sebelum checkout.</p>
                </x-feedback.notice>
            @endif

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-start">
                <div class="lg:col-span-8 card-float overflow-hidden rounded-3xl px-4 sm:px-6 divide-y divide-line">
                    @foreach ($items as $item)
                        @php($product = $item['product'])
                        <div data-cart-row @class([
                            'flex gap-4 sm:gap-5 py-4 sm:py-5',
                            '-mx-4 sm:-mx-6 px-4 sm:px-6 bg-danger-soft/40' => $item['exceeds'],
                        ])>
                            <x-media.thumbnail :href="$product['url']" :src="$product['image']" :alt="$product['name']" :class="'h-20 w-20 sm:h-28 sm:w-28'.($item['unavailable'] ? ' opacity-50' : '')" />

                            <div class="flex min-w-0 flex-1 flex-col">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <a href="{{ $product['url'] }}" @class(['heading-card hover:text-accent transition-colors', 'text-ink-muted' => $item['unavailable']])>
                                            {{ $product['name'] }}
                                        </a>
                                        @if ($product['label'] !== '')
                                            <p class="mt-0.5 text-sm text-ink-muted">{{ $product['label'] }}</p>
                                        @endif
                                        @if ($item['unavailable'])
                                            <p class="mt-1.5 error-text">Tidak tersedia. Barang ini tidak dihitung dan tidak ikut checkout.</p>
                                        @else
                                            <p class="mt-0.5 text-sm text-ink-muted tabular-nums">@rupiah($product['price']) / {{ $product['unit'] }}</p>
                                        @endif
                                        @if ($item['exceeds'])
                                            <p class="mt-1.5 error-text">Stok tersisa {{ $item['available'] }} {{ $product['unit'] }}.</p>
                                        @endif
                                    </div>

                                    <form action="{{ route('cart.destroy', $item['id']) }}" method="POST" class="-mr-2.5 -mt-2.5 shrink-0">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" aria-label="Hapus {{ $product['name'] }} dari keranjang" class="inline-flex h-11 w-11 items-center justify-center rounded-full text-ink-muted hover:text-danger hover:bg-danger-soft/70 transition-colors">
                                            <x-icon name="trash" class="w-4.5 h-4.5" />
                                        </button>
                                    </form>
                                </div>

                                @unless ($item['unavailable'])
                                    <div class="mt-auto flex flex-wrap items-center justify-between gap-x-3 gap-y-2 pt-3">
                                        <p data-line-subtotal class="font-display text-lg font-semibold text-ink tabular-nums">@rupiah($item['subtotal'])</p>

                                        <form action="{{ route('cart.update', $item['id']) }}" method="POST" data-cart-auto-form>
                                            @csrf
                                            @method('PATCH')
                                            <x-form.quantity :label="'Jumlah '.$product['name']" :value="$item['quantity']" :max="max(1, $item['available'])" />
                                        </form>
                                    </div>
                                @endunless
                            </div>
                        </div>
                    @endforeach
                </div>

                <x-card.panel class="lg:col-span-4 lg:sticky lg:top-24">
                    <h2 class="heading-card">Ringkasan</h2>

                    <dl class="mt-5">
                        <x-checkout.summary-row label="Subtotal" :total="true" data-cart-subtotal>@rupiah($subtotal)</x-checkout.summary-row>
                    </dl>

                    @if ($hasStockIssue)
                        <x-button disabled class="mt-6 w-full">Sesuaikan stok dulu</x-button>
                    @elseif (! $hasSellable)
                        <x-button disabled class="mt-6 w-full">Belum ada barang tersedia</x-button>
                    @else
                        <x-button :href="route('checkout.index')" trailingIcon="arrow-right" class="mt-6 w-full">Lanjut checkout</x-button>
                    @endif
                </x-card.panel>
            </div>
        @endif
    </x-layouts.page>
</x-layouts.store>
