@props(['id' => 'search', 'label', 'placeholder' => '', 'value' => '', 'name' => 'q', 'model' => null, 'variant' => 'outline', 'inputRef' => null])

@php
    $variants = [
        'outline' => 'h-11 rounded-full border border-ink/20 bg-canvas text-sm text-ink focus:border-ink',
        'filled' => 'h-11 rounded-full bg-surface text-sm text-ink focus:bg-canvas focus:ring-1 focus:ring-ink',
        'toolbar' => 'toolbar-control',
    ];
@endphp

<div {{ $attributes->class(['relative min-w-0']) }}>
    <label for="{{ $id }}" class="sr-only">{{ $label }}</label>
    <x-icon name="search" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-muted" />
    <input
        id="{{ $id }}"
        type="search"
        placeholder="{{ $placeholder }}"
        @if ($model)
            x-model.debounce.150ms="{{ $model }}"
            autocomplete="off"
        @else
            name="{{ $name }}"
            value="{{ $value }}"
        @endif
        @if ($inputRef) x-ref="{{ $inputRef }}" @endif
        class="w-full pl-10 pr-4 placeholder:text-ink-muted focus:outline-none {{ $variants[$variant] }}"
    >
</div>
