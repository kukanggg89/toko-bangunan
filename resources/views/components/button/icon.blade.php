@props(['icon', 'label', 'variant' => 'soft'])

@php
    $variants = [
        'soft' => 'bg-surface text-ink hover:bg-surface-alt',
        'ghost' => 'text-ink-muted hover:bg-surface hover:text-ink transition-colors',
    ];
@endphp

<button type="button" aria-label="{{ $label }}" {{ $attributes->merge(['class' => 'inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full '.$variants[$variant]]) }}>
    <x-icon :name="$icon" class="w-5 h-5" />
</button>
