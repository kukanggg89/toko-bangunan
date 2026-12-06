@props([
    'label',
    'value' => null,
    'valueExpr' => null,
    'number' => null,
    'preset' => 'count',
    'current' => null,
    'previous' => null,
    'previousLabel' => null,
    'href' => null,
])

@php($tag = $href ? 'a' : 'div')

<{{ $tag }}
    @if ($href) href="{{ $href }}" @endif
    {{ $attributes->class([
        'flex min-w-0 flex-col gap-3 rounded-2xl border border-ink/[0.07] bg-canvas p-5 shadow-card',
        'group transition-[box-shadow,border-color] duration-200 hover:border-ink/[0.12] hover:shadow-card-hover' => $href,
    ]) }}
>
    <span class="flex items-center justify-between gap-3 text-sm text-ink-muted">
        <span class="truncate">{{ $label }}</span>
        @if ($href)
            <x-icon name="arrow-right" class="h-4 w-4 shrink-0 transition-colors group-hover:text-ink" />
        @endif
    </span>
    <span class="flex flex-wrap items-center gap-x-2.5 gap-y-1.5">
        @if ($valueExpr)
            <span class="truncate text-kpi leading-none font-semibold tracking-tight tabular-nums text-ink" x-text="{{ $valueExpr }}"></span>
        @elseif ($number !== null)
            <flow-number value="{{ $number }}" preset="{{ $preset }}" class="text-kpi leading-none font-semibold tracking-tight text-ink">{{ $value ?? $number }}</flow-number>
        @else
            <span class="truncate text-kpi leading-none font-semibold tracking-tight tabular-nums text-ink">{{ $value }}</span>
        @endif
        @if ($current !== null)
            <x-owner.delta :current="$current" :previous="$previous" :previous-label="$previousLabel" />
        @endif
    </span>
    @if ($slot->isNotEmpty())
        <span class="mt-auto block pt-1">{{ $slot }}</span>
    @endif
</{{ $tag }}>
