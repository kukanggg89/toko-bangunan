@props(['links', 'current', 'label', 'target'])

<nav
    aria-label="{{ $label }}"
    x-data="{ current: @js($current) }"
    @ajax:after="$dispatch('segment-change', current)"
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
                'segment-item',
                'text-accent' => $key === $current,
                'text-ink-muted' => $key !== $current,
            ])
        >{{ $link['label'] }}</a>
    @endforeach
</nav>
