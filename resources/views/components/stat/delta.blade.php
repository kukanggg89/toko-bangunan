@props(['current', 'previous', 'previousLabel' => null])

@php
    $percent = $previous > 0 ? (int) round(($current - $previous) / $previous * 100) : null;
    $tone = match (true) {
        $percent > 0 => 'success',
        $percent < 0 => 'danger',
        default => 'muted',
    };
@endphp

@if ($percent !== null)
    <span
        @if ($previousLabel) x-tooltip data-tooltip="Periode lalu {{ $previousLabel }}" tabindex="0" @endif
        {{ $attributes->class([
            "tone-$tone inline-flex cursor-default items-center gap-0.5 rounded-full bg-(--tone)/10 px-2 py-0.5 text-xs font-semibold tabular-nums text-(--tone-ink) transition-colors duration-300",
        ]) }}
    >
        <x-icon
            name="arrow-up-right"
            @class(['h-3.5 w-3.5 transition-transform duration-300', 'rotate-90' => $percent < 0, 'hidden' => $percent === 0])
        />
        <span class="sr-only">{{ match ($tone) { 'success' => 'Naik', 'danger' => 'Turun', default => 'Tetap' } }}</span>
        <flow-number value="{{ abs($percent) }}" preset="percent">{{ abs($percent) }}%</flow-number>
    </span>
@endif
