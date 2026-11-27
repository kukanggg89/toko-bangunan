@props(['label', 'value' => 1, 'max' => null, 'size' => 'md'])

@php
    $box = $size === 'lg' ? 'h-11 w-11' : 'h-10 w-10';
    $height = $size === 'lg' ? 'h-11' : 'h-10';
    $stepButton = 'inline-flex items-center justify-center text-ink hover:bg-surface disabled:opacity-35 transition-colors '.$box;
@endphp

<div data-stepper class="inline-flex items-center overflow-hidden rounded-full border border-ink/20 bg-canvas">
    <button type="button" data-stepper-dec aria-label="Kurangi {{ lcfirst($label) }}" class="{{ $stepButton }}">
        <x-icon name="minus" class="w-4 h-4" />
    </button>
    <input
        type="number"
        name="quantity"
        min="1"
        step="1"
        @if ($max !== null) max="{{ $max }}" @endif
        value="{{ $value }}"
        {{ $attributes->merge(['aria-label' => $label, 'class' => 'w-12 bg-canvas text-center text-sm font-semibold text-ink tabular-nums focus:outline-none '.$height]) }}
    >
    <button type="button" data-stepper-inc aria-label="Tambah {{ lcfirst($label) }}" class="{{ $stepButton }}">
        <x-icon name="plus" class="w-4 h-4" />
    </button>
</div>
