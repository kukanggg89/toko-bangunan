@props(['status', 'method'])

@use('App\Enums\OrderStatus')

@php
    $steps = OrderStatus::progressSteps($method);
    $currentIndex = array_search($status, $steps, true);
    $isFinished = $status === OrderStatus::Completed;
@endphp

@if ($currentIndex !== false)
    <ol aria-label="Tahap pesanan" {{ $attributes->merge(['class' => 'grid grid-cols-5']) }}>
        @foreach ($steps as $index => $step)
            @php
                $isDone = $index < $currentIndex || $isFinished;
                $isCurrent = $index === $currentIndex;
            @endphp
            <li @if ($isCurrent) aria-current="step" @endif class="relative flex flex-col items-center gap-2.5 text-center">
                @unless ($loop->first)
                    <span @class(['absolute top-[7px] left-0 right-1/2 h-0.5', 'bg-accent' => $index <= $currentIndex, 'bg-line' => $index > $currentIndex]) aria-hidden="true"></span>
                @endunless
                @unless ($loop->last)
                    <span @class(['absolute top-[7px] left-1/2 right-0 h-0.5', 'bg-accent' => $index < $currentIndex, 'bg-line' => $index >= $currentIndex]) aria-hidden="true"></span>
                @endunless

                <span @class([
                    'relative z-10 flex h-4 w-4 items-center justify-center rounded-full',
                    'bg-accent text-white' => $isDone,
                    'bg-canvas ring-2 ring-accent' => $isCurrent && ! $isDone,
                    'bg-canvas ring-2 ring-line' => ! $isDone && ! $isCurrent,
                ])>
                    @if ($isDone)
                        <x-icon name="check" class="w-2.5 h-2.5" />
                    @elseif ($isCurrent)
                        <span class="h-1.5 w-1.5 rounded-full bg-accent"></span>
                    @endif
                </span>

                <span @class([
                    'text-xs sm:text-sm',
                    'font-medium text-ink' => $isCurrent,
                    'sr-only sm:not-sr-only text-ink-muted' => ! $isCurrent,
                ])>
                    @if ($isDone && ! $isCurrent)<span class="sr-only">Selesai: </span>@endif{{ $step->shortLabel() }}
                </span>
            </li>
        @endforeach
    </ol>
@endif
