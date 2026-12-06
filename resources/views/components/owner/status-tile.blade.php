@props(['href', 'label', 'count', 'urgent' => false])

@php($needsAction = $urgent && $count > 0)

<a href="{{ $href }}" {{ $attributes->class([
    'flex min-w-0 flex-col justify-between gap-4 rounded-xl p-3.5 transition-colors duration-200',
    'bg-accent/[0.07] hover:bg-accent/[0.12]' => $needsAction,
    'bg-ink/[0.035] hover:bg-ink/[0.07]' => ! $needsAction,
]) }}>
    <span class="flex items-center gap-2 text-sm text-ink-muted">
        @if ($needsAction)
            <span aria-hidden="true" class="size-1.5 shrink-0 rounded-full bg-accent"></span>
        @endif
        <span class="truncate">{{ $label }}</span>
    </span>
    <flow-number value="{{ $count }}" @class(['text-2xl leading-none font-semibold', 'text-accent' => $needsAction, 'text-ink' => ! $needsAction])>{{ $count }}</flow-number>
</a>
