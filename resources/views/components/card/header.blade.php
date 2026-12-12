@props(['title', 'count' => null, 'countExpr' => null])

<div {{ $attributes->merge(['class' => 'flex min-h-14 flex-wrap items-center justify-between gap-x-3 gap-y-2 px-4 py-2 sm:px-5']) }}>
    <h2 class="flex min-w-0 items-center font-display text-lg font-semibold tracking-tight text-ink">
        <span class="min-w-0 truncate">
            {{ $title }}
            @if ($countExpr)
                <span class="ml-1 font-sans text-sm font-normal text-ink-muted tabular-nums" x-text="{{ $countExpr }}"></span>
            @elseif ($count !== null)
                <span class="ml-1 font-sans text-sm font-normal text-ink-muted tabular-nums">{{ $count }}</span>
            @endif
        </span>
    </h2>
    {{ $slot }}
</div>
