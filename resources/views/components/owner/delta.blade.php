@props(['current', 'previous', 'previousLabel' => null])

@php
    $percent = $previous > 0 ? (int) round(($current - $previous) / $previous * 100) : null;
@endphp

@if ($percent !== null)
    <span
        @if ($previousLabel) x-tooltip data-tooltip="Periode lalu {{ $previousLabel }}" tabindex="0" @endif
        {{ $attributes->class([
            'inline-flex cursor-default items-center gap-0.5 rounded-full px-2 py-0.5 text-xs font-semibold tabular-nums transition-colors duration-300',
            'bg-ink/[0.05] text-ink' => $percent >= 0,
            'bg-accent/10 text-accent' => $percent < 0,
        ]) }}
    >
        <x-icon
            name="arrow-up-right"
            @class(['h-3.5 w-3.5 transition-transform duration-300', 'rotate-90' => $percent < 0, 'hidden' => $percent === 0])
        />
        <span class="sr-only">{{ $percent >= 0 ? 'Naik' : 'Turun' }}</span>
        <flow-number value="{{ abs($percent) }}" preset="percent">{{ abs($percent) }}%</flow-number>
    </span>
@endif
