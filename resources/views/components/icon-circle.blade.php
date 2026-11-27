@props(['name', 'tone' => 'surface', 'size' => 'md'])

@php
    $tones = ['surface' => 'bg-surface text-ink', 'canvas' => 'bg-canvas text-ink', 'accent' => 'bg-surface text-accent'];
    $sizes = ['md' => 'h-10 w-10', 'lg' => 'h-12 w-12'];
@endphp

<span {{ $attributes->merge(['class' => 'flex shrink-0 items-center justify-center rounded-full '.$sizes[$size].' '.$tones[$tone]]) }}>
    <x-icon :name="$name" class="w-5 h-5" />
</span>
