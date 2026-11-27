@props(['href' => null, 'variant' => 'primary', 'size' => 'md', 'type' => 'button'])

@php
    $variants = [
        'primary' => 'bg-ink text-white hover:bg-ink-hover disabled:bg-control/50',
        'accent' => 'bg-accent text-white hover:bg-accent-hover',
        'outline' => 'border border-ink/25 bg-canvas text-ink hover:border-ink hover:bg-surface disabled:border-ink/20 disabled:bg-canvas disabled:text-ink-muted',
        'soft' => 'bg-surface text-ink hover:bg-surface-alt',
        'light' => 'bg-white text-ink hover:bg-surface',
        'danger' => 'bg-danger text-white hover:bg-danger-hover',
        'danger-outline' => 'border border-danger/30 bg-canvas text-danger hover:border-danger hover:bg-danger-soft/50',
        'danger-soft' => 'bg-surface text-danger hover:bg-danger-soft/70',
        'danger-text' => 'text-danger hover:underline',
    ];
    $sizes = [
        'sm' => 'min-h-11 px-4 text-xs',
        'md' => 'min-h-11 px-5 text-sm',
        'lg' => 'min-h-12 px-6 text-sm',
        'bare' => 'min-h-11 text-sm',
    ];
    $classes = 'btn-press inline-flex items-center justify-center gap-2 rounded-full font-medium '.$sizes[$size].' '.$variants[$variant];
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</button>
@endif
