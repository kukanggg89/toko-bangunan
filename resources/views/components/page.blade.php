@props(['size' => 'wide'])

@php
    $widths = ['wide' => 'max-w-7xl', 'medium' => 'max-w-3xl', 'narrow' => 'max-w-xl'];
@endphp

<section {{ $attributes->merge(['class' => 'page-gutter py-8 sm:py-12 '.$widths[$size]]) }}>
    {{ $slot }}
</section>
