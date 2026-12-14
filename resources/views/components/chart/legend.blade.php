@props(['items', 'stacked' => false])

@php($colors = ['bg-series-1', 'bg-series-2'])

<dl {{ $attributes->class(['text-xs', 'flex justify-between gap-3' => ! $stacked, 'flex flex-col gap-1.5' => $stacked]) }}>
    @foreach ($items as $index => $item)
        <div @class(['flex min-w-0 items-center gap-1.5', 'flex-row-reverse' => ! $stacked && $index === 1])>
            <span aria-hidden="true" class="{{ $colors[$index] }} size-2 shrink-0 rounded-full"></span>
            <dt @class(['truncate text-ink-muted', 'flex-1' => $stacked])>{{ $item['label'] }}</dt>
            <dd class="font-semibold tabular-nums text-ink">{{ $item['display'] ?? $item['value'] }}</dd>
        </div>
    @endforeach
</dl>
