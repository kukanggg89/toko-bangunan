@props(['order'])

@use('App\Enums\PaymentStatus')
@use('App\Support\Rupiah')

@php
    $shippingText = match (true) {
        $order->isPickup() => 'Tanpa ongkir',
        $order->shipping_fee === 0 => 'Gratis',
        default => Rupiah::format($order->shipping_fee),
    };
    $paymentCount = $order->payments->count();
@endphp

<dl {{ $attributes->merge(['class' => 'w-full sm:max-w-md space-y-2 text-sm']) }}>
    <div class="flex justify-between gap-4">
        <dt class="text-ink-muted">Subtotal</dt>
        <dd class="font-medium text-ink tabular-nums whitespace-nowrap">@rupiah($order->subtotal)</dd>
    </div>
    <div class="flex justify-between gap-4">
        <dt class="text-ink-muted">Ongkos kirim</dt>
        <dd class="font-medium text-ink tabular-nums whitespace-nowrap">{{ $shippingText }}</dd>
    </div>
    <div class="flex items-baseline justify-between gap-4 border-t border-line pt-3">
        <dt class="heading-card">Total</dt>
        <dd class="font-display text-xl font-semibold text-ink tabular-nums whitespace-nowrap">@rupiah($order->total)</dd>
    </div>
    <div class="border-t border-line pt-1">
        @forelse ($order->payments as $payment)
            <div class="flex min-h-10 items-center justify-between gap-4">
                <dt class="text-ink-muted">Bukti transfer{{ $paymentCount > 1 ? ' '.($paymentCount - $loop->index) : '' }}</dt>
                <dd>
                    <a
                        href="{{ route('orders.payment.proof', [$order, $payment]) }}"
                        target="_blank"
                        rel="noopener"
                        class="inline-flex min-h-10 items-center font-medium text-accent hover:underline"
                    >Lihat</a>
                </dd>
            </div>
            @if ($payment->status === PaymentStatus::Rejected)
                <dd class="text-danger">Ditolak: {{ $payment->owner_note }}</dd>
            @endif
        @empty
            <div class="flex min-h-10 items-center justify-between gap-4">
                <dt class="text-ink-muted">Bukti transfer</dt>
                <dd class="text-ink-muted">Belum dikirim</dd>
            </div>
        @endforelse
    </div>
</dl>
