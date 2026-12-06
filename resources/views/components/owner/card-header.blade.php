@props(['title', 'count' => null, 'countExpr' => null])

<div {{ $attributes->merge(['class' => 'flex min-h-14 flex-wrap items-center justify-between gap-x-3 gap-y-2 px-4 py-2 sm:px-5']) }}>
    <h2 class="font-display text-md font-medium text-ink">
        {{ $title }}
        @if ($countExpr)
            <span class="ml-1 font-sans text-sm font-normal text-ink-muted tabular-nums" x-text="{{ $countExpr }}"></span>
        @elseif ($count !== null)
            <span class="ml-1 font-sans text-sm font-normal text-ink-muted tabular-nums">{{ $count }}</span>
        @endif
    </h2>
    {{ $slot }}
</div>
