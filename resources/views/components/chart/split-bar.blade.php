@props(['segments', 'label', 'unit' => null])

@php
    $colors = ['bg-series-1', 'bg-series-2'];
    $total = max(array_sum(array_column($segments, 'value')), 1);
    $shares = array_map(fn (array $segment) => (int) round($segment['value'] / $total * 100), $segments);
    $legend = array_map(fn (array $segment, int $index) => $unit
        ? ['label' => $segment['label'], 'value' => $segment['value']]
        : ['label' => $segment['label'], 'value' => $shares[$index], 'display' => $shares[$index].'%'],
        $segments, array_keys($segments));
@endphp

<div {{ $attributes }}>
    <div role="img" aria-label="{{ $label }}" class="bar-track flex h-2 gap-0.5">
        @foreach ($segments as $index => $segment)
            <span
                x-tooltip
                data-tooltip="{{ $segment['label'] }}: {{ $unit ? $segment['value'].' '.$unit : $shares[$index].'%' }}"
                class="{{ $colors[$index] }} grow-bar rounded-full"
                style="width: {{ round($segment['value'] / $total * 100, 2) }}%"
            ></span>
        @endforeach
    </div>
    <x-chart.legend class="mt-2.5" :items="$legend" />
</div>
