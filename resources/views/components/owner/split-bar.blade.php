@props(['segments', 'label', 'unit' => null])

@php
    $colors = ['bg-series-1', 'bg-series-2'];
    $total = max(array_sum(array_column($segments, 'value')), 1);
    $shares = array_map(fn (array $segment) => (int) round($segment['value'] / $total * 100), $segments);
@endphp

<div {{ $attributes }}>
    <div role="img" aria-label="{{ $label }}" class="flex h-2 gap-0.5">
        @foreach ($segments as $index => $segment)
            <span
                x-tooltip
                data-tooltip="{{ $segment['label'] }}: {{ $unit ? $segment['value'].' '.$unit : $shares[$index].'%' }}"
                class="{{ $colors[$index] }} grow-bar rounded-full"
                style="width: {{ round($segment['value'] / $total * 100, 2) }}%"
            ></span>
        @endforeach
    </div>
    <dl class="mt-2.5 flex justify-between gap-3 text-xs">
        @foreach ($segments as $index => $segment)
            <div @class(['flex min-w-0 items-center gap-1.5', 'flex-row-reverse' => $index === 1])>
                <span aria-hidden="true" class="{{ $colors[$index] }} size-2 shrink-0 rounded-full"></span>
                <dt class="truncate text-ink-muted">{{ $segment['label'] }}</dt>
                <dd class="font-semibold tabular-nums text-ink">
                    @if ($unit)
                        <flow-number value="{{ $segment['value'] }}">{{ $segment['value'] }}</flow-number>
                    @else
                        <flow-number value="{{ $shares[$index] }}" preset="percent">{{ $shares[$index] }}%</flow-number>
                    @endif
                </dd>
            </div>
        @endforeach
    </dl>
</div>
