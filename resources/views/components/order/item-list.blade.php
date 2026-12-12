@props(['items'])

<ul {{ $attributes->merge(['class' => 'divide-y divide-line border-b border-line']) }}>
    @foreach ($items as $item)
        <li class="py-4 flex items-center gap-4">
            @if ($item->imageUrl())
                <x-media.thumbnail :src="$item->imageUrl()" :alt="$item->product_name" :pixels="96" loading="lazy" class="h-16 w-16" />
            @endif
            <div class="flex-1 min-w-0">
                @if ($item->productVariant->product->is_active)
                    <a href="{{ $item->productUrl() }}" class="heading-card hover:text-accent transition-colors">{{ $item->product_name }}</a>
                @else
                    <p class="heading-card">{{ $item->product_name }}</p>
                @endif
                @if ($item->variant_label)
                    <p class="mt-0.5 text-sm text-ink-muted">{{ $item->variant_label }}</p>
                @endif
                <p class="mt-0.5 text-sm text-ink-muted tabular-nums">
                    {{ $item->quantity }} {{ $item->unit_name }} &times; @rupiah($item->price)
                </p>
            </div>
            <p class="font-display text-base font-semibold text-ink tabular-nums shrink-0">@rupiah($item->subtotal)</p>
        </li>
    @endforeach
</ul>
