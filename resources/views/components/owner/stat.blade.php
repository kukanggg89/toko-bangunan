@props(['label', 'value' => null, 'valueExpr' => null, 'href' => null])

@php($tag = $href ? 'a' : 'div')

<{{ $tag }}
    @if ($href) href="{{ $href }}" @endif
    {{ $attributes->class(['min-w-0 rounded-2xl border border-ink/[0.07] bg-canvas p-5 shadow-card', 'group transition-[box-shadow,transform,border-color] duration-200 hover:-translate-y-0.5 hover:border-ink/10 hover:shadow-card-hover motion-reduce:hover:translate-y-0' => $href]) }}
>
    <span class="flex items-center justify-between gap-2 text-sm text-ink-muted">
        {{ $label }}
        @if ($href)
            <x-icon name="arrow-right" class="h-4 w-4 shrink-0 motion-safe:transition-transform motion-safe:duration-200 group-hover:translate-x-0.5 group-focus-visible:translate-x-0.5" />
        @endif
    </span>
    @if ($valueExpr)
        <span class="mt-3 block truncate text-title leading-none font-semibold tracking-tight tabular-nums text-ink" x-text="{{ $valueExpr }}"></span>
    @else
        <span class="mt-3 block truncate text-title leading-none font-semibold tracking-tight tabular-nums text-ink">{{ $value }}</span>
    @endif
</{{ $tag }}>
