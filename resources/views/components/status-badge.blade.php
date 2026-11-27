@props(['status'])

@use('App\Enums\OrderStatus')
@use('App\Enums\PaymentStatus')

@php
    $state = OrderStatus::tryFrom((string) $status) ?? PaymentStatus::tryFrom((string) $status);
    $tone = match ($state) {
        OrderStatus::AwaitingPayment, PaymentStatus::Rejected => 'bg-[#FBE9E1] text-[#9A3412]',
        OrderStatus::AwaitingConfirmation, PaymentStatus::Pending => 'bg-[#FEF3C7] text-[#92400E]',
        OrderStatus::Processing, OrderStatus::Shipped => 'bg-[#DBEAFE] text-[#1E40AF]',
        OrderStatus::Completed, PaymentStatus::Confirmed => 'bg-[#DCFCE7] text-[#166534]',
        default => 'bg-surface text-ink-muted',
    };
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex w-fit items-center rounded-full px-3 py-1 text-xs font-medium whitespace-nowrap '.$tone]) }}>
    {{ $state?->label() ?? ucfirst(str_replace('_', ' ', (string) $status)) }}
</span>
