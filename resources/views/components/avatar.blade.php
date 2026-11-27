@props(['initials', 'inverse' => false])

<span {{ $attributes->class([
    'flex shrink-0 items-center justify-center rounded-full font-display text-xs font-semibold',
    'bg-white text-ink' => $inverse,
    'bg-ink text-white' => ! $inverse,
]) }}>{{ $initials }}</span>
