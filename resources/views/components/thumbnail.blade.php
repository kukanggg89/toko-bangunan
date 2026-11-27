@props(['src', 'alt' => '', 'href' => null, 'size' => 160, 'loading' => null])

@php
    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->merge(['class' => 'shrink-0 overflow-hidden rounded-2xl bg-surface']) }}>
    <x-picture :src="$src" :alt="$alt" :width="$size" :height="$size" :loading="$loading" class="h-full w-full object-cover" />
</{{ $tag }}>
