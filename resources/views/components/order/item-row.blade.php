@props(['item'])
<li class="flex items-center gap-4 py-3">
    <x-media.thumbnail :src="$item['image'] ?? null" size="md" />
    <div class="min-w-0 flex-1">
        <p class="truncate text-sm font-medium text-ink">{{ $item['name'] }}</p>
        <p class="mt-0.5 text-xs text-ink-muted tabular-nums">{{ $item['quantity'] }} {{ $item['unit'] }} &times; @rupiah($item['price'])</p>
    </div>
    <p class="shrink-0 text-sm font-medium tabular-nums text-ink">@rupiah($item['subtotal'])</p>
</li>
