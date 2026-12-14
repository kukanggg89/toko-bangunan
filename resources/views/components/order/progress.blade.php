@props(['order'])

@use('App\Enums\OrderStatus')

@php
    $steps = OrderStatus::progressSteps($order->fulfillment_method);
    $currentIndex = array_search($order->status, $steps, true);
    $icons = [
        OrderStatus::AwaitingPayment->value => 'receipt',
        OrderStatus::AwaitingConfirmation->value => 'shield',
        OrderStatus::Processing->value => 'package',
        OrderStatus::Shipped->value => 'truck',
        OrderStatus::ReadyForPickup->value => 'bag',
        OrderStatus::Completed->value => 'check',
    ];
    $reachedAt = fn (OrderStatus $step) => $order->statusLogs->firstWhere('status', $step)?->created_at;
@endphp

@if ($currentIndex !== false)
    <ol aria-label="Tahap pesanan" {{ $attributes->merge(['class' => 'grid grid-cols-5']) }}>
        @foreach ($steps as $index => $step)
            @php
                $isReached = $index <= $currentIndex;
                $time = $isReached ? $reachedAt($step) : null;
            @endphp
            <li @if ($index === $currentIndex) aria-current="step" @endif class="relative flex flex-col items-center text-center">
                @unless ($loop->first)
                    <span @class(['absolute top-5 sm:top-6 left-0 right-1/2 h-0.5', 'bg-accent' => $isReached, 'bg-line' => ! $isReached]) aria-hidden="true"></span>
                @endunless
                @unless ($loop->last)
                    <span @class(['absolute top-5 sm:top-6 left-1/2 right-0 h-0.5', 'bg-accent' => $index < $currentIndex, 'bg-line' => $index >= $currentIndex]) aria-hidden="true"></span>
                @endunless

                <span @class([
                    'relative z-10 flex h-10 w-10 sm:h-12 sm:w-12 items-center justify-center rounded-full border-2 bg-canvas',
                    'border-accent text-accent' => $isReached,
                    'border-line text-ink-muted/60' => ! $isReached,
                ]) aria-hidden="true">
                    <x-icon :name="$icons[$step->value]" class="h-4.5 w-4.5 sm:h-5 sm:w-5" />
                </span>

                <span @class(['mt-2.5 text-xs sm:text-sm leading-snug', 'font-medium text-ink' => $isReached, 'text-ink-muted' => ! $isReached])>
                    {{ $step->shortLabel() }}
                </span>
                @if ($time)
                    <span class="mt-0.5 text-[0.6875rem] sm:text-xs text-ink-muted tabular-nums">{{ $time->translatedFormat('j M, H.i') }}</span>
                @endif
            </li>
        @endforeach
    </ol>
@endif
