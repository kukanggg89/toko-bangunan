@props(['href', 'icon' => null, 'trailingIcon' => null])

@php
    $trailingNudge = $trailingIcon === 'arrow-up-right'
        ? 'group-hover:translate-x-0.5 group-hover:-translate-y-0.5 group-focus-visible:translate-x-0.5 group-focus-visible:-translate-y-0.5'
        : 'group-hover:translate-x-1 group-focus-visible:translate-x-1';
@endphp

<a href="{{ $href }}" {{ $attributes->merge(['class' => 'group inline-flex min-h-11 items-center gap-1.5 text-sm font-medium text-ink-muted hover:text-ink transition-colors']) }}>
    @if ($icon)
        <x-icon :name="$icon" class="w-4 h-4" />
    @endif
    <span>{{ $slot }}</span>
    @if ($trailingIcon)
        <x-icon :name="$trailingIcon" class="w-4 h-4 motion-safe:transition-transform motion-safe:duration-200 {{ $trailingNudge }}" />
    @endif
</a>
