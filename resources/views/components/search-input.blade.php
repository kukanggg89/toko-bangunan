@props(['id', 'label', 'value' => '', 'placeholder' => '', 'variant' => 'outline', 'inputRef' => null])

@php
    $variants = [
        'outline' => 'border border-ink/20 bg-canvas focus:border-ink',
        'filled' => 'bg-surface focus:bg-canvas focus:ring-2 focus:ring-ink',
    ];
@endphp

<div {{ $attributes->merge(['class' => 'relative flex-1']) }}>
    <label for="{{ $id }}" class="sr-only">{{ $label }}</label>
    <x-icon name="search" class="w-4 h-4 text-ink-muted absolute left-4 top-3.5 pointer-events-none" />
    <input
        id="{{ $id }}"
        type="search"
        name="q"
        value="{{ $value }}"
        placeholder="{{ $placeholder }}"
        @if ($inputRef) x-ref="{{ $inputRef }}" @endif
        class="w-full h-11 rounded-full pl-10 pr-4 text-sm text-ink placeholder:text-ink-muted focus:outline-none {{ $variants[$variant] }}"
    >
</div>
