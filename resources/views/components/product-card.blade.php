@props(['product', 'lazy' => true])

@php
    $title = $product['name'];
    $isOut = (int) $product['total_stock'] <= 0;
    $minPrice = (int) $product['min_price'];
    $hasRange = (int) $product['max_price'] > $minPrice;
@endphp

<article class="product-card group">
    <a href="{{ route('catalog.show', $product['slug']) }}" class="block focus-visible:rounded-3xl">
        <div class="relative aspect-square w-full">
            <div class="h-full w-full overflow-hidden rounded-3xl bg-surface {{ $isOut ? 'opacity-60' : '' }}">
                <x-picture
                    :src="$product['image']"
                    :alt="$title"
                    width="640"
                    height="640"
                    :loading="$lazy ? 'lazy' : null"
                    class="product-card-img h-full w-full object-cover"
                />
            </div>

            <div class="notch-br product-card-notch" aria-hidden="true">
                <span class="product-card-arrow flex h-9 w-9 sm:h-11 sm:w-11 items-center justify-center rounded-full bg-ink text-white">
                    <x-icon name="arrow-up-right" class="w-4 h-4" />
                </span>
            </div>
        </div>

        <div class="pt-3 sm:pt-3.5 px-1">
            <h3 class="font-display text-sm sm:text-base font-medium leading-snug text-ink group-hover:text-accent transition-colors line-clamp-2">
                {{ $title }}
            </h3>
            <p class="mt-1 font-display text-sm sm:text-base font-semibold text-ink tabular-nums">
                @if ($hasRange)
                    <span class="text-xs font-normal text-ink-muted">Mulai</span>
                @endif
                @rupiah($minPrice)<span class="text-xs font-normal text-ink-muted">/{{ $product['unit'] }}</span>
            </p>
            @if ($isOut)
                <p class="mt-0.5 text-xs font-medium text-danger">Stok habis</p>
            @endif
        </div>
    </a>
</article>
