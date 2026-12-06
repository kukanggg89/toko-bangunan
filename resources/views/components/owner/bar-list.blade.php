@props(['items', 'label', 'tone' => 'neutral'])

@php($max = max(array_column($items, 'value') ?: [1]))

<ol x-auto-animate aria-label="{{ $label }}" {{ $attributes->class(['flex flex-col gap-4']) }}>
    @forelse ($items as $item)
        <li key="{{ $item['label'] }}" class="flex items-center gap-3">
            @isset($item['image'])
                <img src="{{ $item['image'] }}" alt="" class="size-9 shrink-0 rounded-lg bg-surface object-cover" loading="lazy" width="36" height="36">
            @endisset
            <div class="min-w-0 flex-1">
                <div class="flex items-baseline justify-between gap-3 text-sm">
                    <span class="truncate text-ink">{{ $item['label'] }}</span>
                    <flow-number value="{{ $item['value'] }}" preset="rupiah" class="shrink-0 font-medium text-ink">{{ \App\Support\Rupiah::short($item['value']) }}</flow-number>
                </div>
                <x-owner.meter class="mt-2" :value="$item['value']" :max="$max" :tone="$loop->first ? $tone : 'neutral'" label="{{ $item['label'] }}" />
            </div>
        </li>
    @empty
        <li key="empty" class="py-6 text-center text-sm text-ink-muted">Belum ada penjualan.</li>
    @endforelse
</ol>
