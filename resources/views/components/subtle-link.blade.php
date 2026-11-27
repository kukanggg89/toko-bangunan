@props(['href', 'icon' => null, 'trailingIcon' => null])

<a href="{{ $href }}" {{ $attributes->merge(['class' => 'inline-flex min-h-11 items-center gap-1.5 text-sm font-medium text-ink-muted hover:text-ink transition-colors']) }}>
    @if ($icon)
        <x-icon :name="$icon" class="w-4 h-4" />
    @endif
    <span>{{ $slot }}</span>
    @if ($trailingIcon)
        <x-icon :name="$trailingIcon" class="w-4 h-4" />
    @endif
</a>
