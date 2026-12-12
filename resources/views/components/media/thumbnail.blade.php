@props(['src' => null, 'srcExpr' => null, 'alt' => '', 'href' => null, 'size' => null, 'pixels' => 160, 'loading' => null])

@php
    $tag = $href ? 'a' : 'span';
    $presets = ['sm' => ['h-10 w-10 rounded-lg', 40], 'md' => ['h-12 w-12 rounded-xl', 48]];
    [$box, $pixels] = $presets[$size] ?? ['rounded-2xl', $pixels];
@endphp

<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->class(['grid shrink-0 place-items-center overflow-hidden bg-surface text-ink-muted', $box]) }}>
    @if ($srcExpr)
        <img x-show="{{ $srcExpr }}" :src="{{ $srcExpr }}" alt="{{ $alt }}" loading="lazy" width="{{ $pixels }}" height="{{ $pixels }}" class="h-full w-full object-cover">
        <x-icon name="image" class="h-4 w-4" x-show="!{{ $srcExpr }}" />
    @elseif ($src)
        <x-media.picture :src="$src" :alt="$alt" :width="$pixels" :height="$pixels" :loading="$loading" class="h-full w-full object-cover" />
    @else
        <x-icon name="image" class="h-4 w-4" />
    @endif
</{{ $tag }}>
