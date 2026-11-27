@props(['status'])

@use('App\Enums\OrderStatus')
@use('App\Enums\PaymentStatus')

@php
    $state = OrderStatus::tryFrom((string) $status) ?? PaymentStatus::tryFrom((string) $status);
    $tone = match ($state) {
        OrderStatus::AwaitingPayment, PaymentStatus::Rejected => 'bg-accent-soft text-accent-hover',
        OrderStatus::AwaitingConfirmation, PaymentStatus::Pending => 'bg-warning-soft text-warning',
        OrderStatus::Processing, OrderStatus::Shipped => 'bg-info-soft text-info',
        OrderStatus::Completed, PaymentStatus::Confirmed => 'bg-success-soft text-success',
        default => 'bg-surface text-ink-muted',
    };
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex w-fit items-center rounded-full px-3 py-1 text-xs font-medium whitespace-nowrap '.$tone]) }}>
    {{ $state?->label() ?? ucfirst(str_replace('_', ' ', (string) $status)) }}
</span>
