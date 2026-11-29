@props(['label', 'total' => false])

<div class="flex items-baseline justify-between gap-2">
    <dt class="{{ $total ? 'text-base font-medium text-ink' : 'text-[15px] text-ink-muted' }}">
        {{ $label }}
        @isset($hint)
            <span {{ $hint->attributes->class('mt-0.5 block text-xs text-ink-muted') }}>{{ $hint }}</span>
        @endisset
    </dt>
    <dd {{ $attributes->merge(['class' => ($total ? 'font-display text-2xl' : 'text-base').' font-semibold text-ink tabular-nums']) }}>{{ $slot }}</dd>
</div>
