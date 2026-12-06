@props(['links', 'current', 'label', 'target'])

<nav
    aria-label="{{ $label }}"
    x-data="{ current: @js($current) }"
    x-slide-pill
    {{ $attributes->merge(['class' => 'inline-flex shrink-0 rounded-full bg-ink/[0.05] p-0.5']) }}
>
    @foreach ($links as $key => $link)
        <a
            href="{{ $link['href'] }}"
            x-target.replace="{{ $target }}"
            @click="current = @js($key)"
            @if ($key === $current) aria-current="true" @endif
            :aria-current="current === @js($key) ? 'true' : null"
            :class="current === @js($key) ? 'text-accent' : 'text-ink-muted hover:text-ink'"
            @class([
                'inline-flex min-h-10 items-center rounded-full px-3.5 text-xs font-medium whitespace-nowrap transition-[color,scale] duration-150 active:scale-95 lg:min-h-9',
                'text-accent' => $key === $current,
                'text-ink-muted' => $key !== $current,
            ])
        >{{ $link['label'] }}</a>
    @endforeach
</nav>
