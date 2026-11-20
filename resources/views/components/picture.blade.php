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
    $jpgSrc = $base.'.jpg';
@endphp

<picture class="{{ $pictureClass }}">
    <source srcset="{{ $avifSrc }}" type="image/avif">
    <source srcset="{{ $webpSrc }}" type="image/webp">
    <img
        src="{{ $jpgSrc }}"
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
