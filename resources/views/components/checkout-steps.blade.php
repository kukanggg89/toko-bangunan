@props(['current'])

@php
    $steps = ['Keranjang', 'Checkout', 'Pembayaran'];
@endphp

<ol aria-label="Tahap pesanan" {{ $attributes->merge(['class' => 'grid grid-cols-3 gap-2 sm:gap-4']) }}>
    @foreach ($steps as $index => $label)
        @php
            $number = $index + 1;
            $isDone = $number < $current;
            $isCurrent = $number === $current;
        @endphp
        <li
            @if ($isCurrent) aria-current="step" @endif
            class="flex flex-col sm:flex-row items-start sm:items-center gap-2 sm:gap-3 border-b-2 pb-3 {{ $number <= $current ? 'border-ink' : 'border-line' }}"
        >
            <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-sm font-semibold tabular-nums {{ $number <= $current ? 'bg-ink text-white' : 'bg-surface-alt text-ink-muted' }}">
                @if ($isDone)
                    <x-icon name="check" class="w-4 h-4" />
                    <span class="sr-only">Selesai:</span>
                @else
                    {{ $number }}
                @endif
            </span>
            <span class="text-sm {{ $number <= $current ? 'font-medium text-ink' : 'text-ink-muted' }}">{{ $label }}</span>
        </li>
    @endforeach
</ol>
