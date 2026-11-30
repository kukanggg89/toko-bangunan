@props([
    'src',
    'alt' => '',
    'width' => null,
    'height' => null,
    'fetchpriority' => null,
    'loading' => null,
    'decoding' => 'async',
    'class' => '',
    'pictureClass' => 'contents',
])

@php
    $base = preg_replace('/\.(jpe?g|png|webp|avif)$/i', '', (string) $src);
    $avifSrc = $base.'.avif';
    $webpSrc = $base.'.webp';
    $fallbackSrc = $base === (string) $src ? $base.'.jpg' : (string) $src;
@endphp

@if (blank($src))
    <span role="img" aria-label="{{ $alt }}" class="{{ $class }} flex items-center justify-center bg-surface text-ink/15">
        <x-icon name="package" class="h-1/4 w-1/4" stroke-width="1.25" />
    </span>
@else
<picture class="{{ $pictureClass }}">
    <source srcset="{{ $avifSrc }}" type="image/avif">
    <source srcset="{{ $webpSrc }}" type="image/webp">
    <img
        src="{{ $fallbackSrc }}"
        alt="{{ $alt }}"
        @if($width) width="{{ $width }}" @endif
        @if($height) height="{{ $height }}" @endif
        @if($fetchpriority) fetchpriority="{{ $fetchpriority }}" @endif
        @if($loading) loading="{{ $loading }}" @endif
        @if($decoding) decoding="{{ $decoding }}" @endif
        class="{{ $class }}"
        {{ $attributes }}
    >
</picture>
@endif
