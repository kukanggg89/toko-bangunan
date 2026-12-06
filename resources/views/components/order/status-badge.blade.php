@props(['status', 'short' => false])

@use('App\Enums\OrderStatus')
@use('App\Enums\PaymentStatus')

@php
    $tone = match ($status) {
        OrderStatus::AwaitingPayment, PaymentStatus::Rejected => 'bg-accent-soft text-accent-hover',
        OrderStatus::AwaitingConfirmation, PaymentStatus::Pending => 'bg-warning-soft text-warning',
        OrderStatus::Processing, OrderStatus::Shipped, OrderStatus::ReadyForPickup => 'bg-info-soft text-info',
        OrderStatus::Completed, PaymentStatus::Confirmed => 'bg-success-soft text-success',
        default => 'bg-surface text-ink-muted',
    };
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex w-fit items-center rounded-full px-3 py-1 text-xs font-medium whitespace-nowrap '.$tone]) }}>
    {{ $short ? $status->shortLabel() : $status->label() }}
</span>
