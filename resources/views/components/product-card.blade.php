@props(['product', 'lazy' => true])

@php
    $stock = (int) $product['stock'];
    $minStock = (int) ($product['min_stock'] ?? 0);
    $isOut = $stock <= 0;
    $isLow = ! $isOut && $stock <= $minStock;
    $formattedPrice = 'Rp '.number_format((int) $product['price'], 0, ',', '.');
@endphp

<article class="product-card group">
    <a href="{{ route('catalog.show', $product['slug']) }}" class="block focus-visible:rounded-3xl">
        <div class="relative aspect-square w-full">
            <div class="h-full w-full overflow-hidden rounded-3xl bg-surface">
                <x-picture
                    :src="$product['image']"
                    :alt="$product['name']"
                    width="640"
                    height="640"
                    :loading="$lazy ? 'lazy' : null"
                    class="product-card-img h-full w-full object-cover"
                />
            </div>

            @if ($isOut)
                <span class="absolute left-3.5 top-3.5 z-10 rounded-full bg-[#FEE2E2] px-3 py-1 text-xs font-medium text-[#991B1B]">
                    Habis
                </span>
            @elseif ($isLow)
                <span class="absolute left-3.5 top-3.5 z-10 rounded-full bg-[#FFEDD5] px-3 py-1 text-xs font-medium text-[#9A3412]">
                    Stok Menipis
                </span>
            @endif

            <div class="notch-br">
                <span class="product-card-arrow flex h-11 w-11 items-center justify-center rounded-full bg-ink text-white">
                    <x-icon name="arrow-up-right" class="w-4 h-4" />
                </span>
            </div>
        </div>

        <div class="pt-3.5 flex items-baseline justify-between gap-3 px-1">
            <h3 class="font-display text-[15px] sm:text-base font-medium leading-snug text-ink group-hover:text-accent transition-colors truncate">
                {{ $product['name'] }}
            </h3>
            <p class="font-display text-[15px] sm:text-base font-semibold text-ink tabular-nums shrink-0">
                {{ $formattedPrice }}<span class="text-xs font-normal text-ink-muted">/{{ $product['unit'] }}</span>
            </p>
        </div>
    </a>
</article>
