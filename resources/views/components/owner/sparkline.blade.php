@props(['points', 'label', 'tone' => 'brand'])

@php
    $values = array_column($points, 'value');
    $count = max(count($values) - 1, 1);
    $low = min($values);
    $span = max(max($values) - $low, 1);
    $plotted = array_map(fn (array $point, int $index) => [
        'label' => $point['label'],
        'value' => \App\Support\Rupiah::short($point['value']),
        'x' => round($index / $count * 100, 2),
        'y' => round(30 - ($point['value'] - $low) / $span * 26, 2),
    ], $points, array_keys($points));
    $line = collect($plotted)->map(fn (array $point) => $point['x'].','.$point['y'])->implode(' ');
@endphp

<div
    x-data="sparkline"
    data-points="{{ json_encode($plotted) }}"
    @pointermove="track($event)"
    @pointerleave="active = null"
    {{ $attributes->class(["tone-$tone relative h-10 cursor-crosshair touch-none"]) }}
>
    <svg viewBox="0 0 100 32" preserveAspectRatio="none" role="img" aria-label="{{ $label }}" class="block size-full overflow-visible">
        <polygon points="0,32 {{ $line }} 100,32" class="fill-(--tone)/10" />
        <polyline points="{{ $line }}" fill="none" class="stroke-(--tone)" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" vector-effect="non-scaling-stroke" />
    </svg>
    <template x-if="activePoint">
        <div class="pointer-events-none absolute inset-0">
            <span class="absolute top-0 bottom-0 w-px bg-(--tone)/25" :style="{ left: activePoint.x + '%' }"></span>
            <span class="absolute size-2.5 -translate-x-1/2 -translate-y-1/2 rounded-full border-2 border-canvas bg-(--tone) shadow-sm" :style="{ left: activePoint.x + '%', top: (activePoint.y / 32 * 100) + '%' }"></span>
            <span
                class="absolute -top-9 flex -translate-x-1/2 items-center gap-2 rounded-lg bg-ink px-2 py-1 text-xs whitespace-nowrap text-white shadow-overlay"
                :style="{ left: `clamp(3.5rem, ${activePoint.x}%, calc(100% - 3.5rem))` }"
            >
                <span class="text-white/70" x-text="activePoint.label"></span>
                <span class="font-semibold tabular-nums" x-text="activePoint.value"></span>
            </span>
        </div>
    </template>
</div>
