@props(['size' => 'wide'])

@php
    $widths = ['wide' => 'max-w-7xl', 'medium' => 'max-w-3xl', 'narrow' => 'max-w-xl'];
@endphp

<section {{ $attributes->merge(['class' => 'mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12 '.$widths[$size]]) }}>
    {{ $slot }}
</section>
