@use('App\Enums\OrderStatus')

@php
    $status = $order->status;
    $isPickup = $order->isPickup();
    $statusMoment = match (true) {
        $status === OrderStatus::AwaitingPayment => ['Batas bayar', $order->payment_due_at->format('d M, H:i').' WIB'],
        $isPickup && in_array($status, [OrderStatus::AwaitingConfirmation, OrderStatus::Processing, OrderStatus::ReadyForPickup], true) => ['Tanggal ambil', $order->pickup_date->translatedFormat('l, j M Y')],
        $status === OrderStatus::Shipped && $order->estimated_arrival !== null => ['Estimasi tiba', $order->estimated_arrival->translatedFormat('l, j M Y')],
        $status === OrderStatus::Completed => ['Selesai', $order->latestStatus->created_at->format('d M Y')],
        $status === OrderStatus::Cancelled => ['Dibatalkan', $order->latestStatus->created_at->format('d M Y')],
        default => null,
    };
@endphp

<x-layouts.store :title="'Pesanan '.$order->order_number">
    <x-page>
        <x-subtle-link :href="route('account.orders.index')" icon="arrow-left" class="mb-5">Kembali ke Pesanan Saya</x-subtle-link>

        <x-page-header :title="$order->order_number">
            <x-slot:meta>
                <p class="mt-1 text-sm text-ink-muted tabular-nums">Dibuat {{ $order->created_at->format('d M Y, H:i') }} WIB</p>
            </x-slot:meta>
            @if ($isBuyer)
                <x-order.actions :order="$order" :detailed="true" />
            @endif
        </x-page-header>

        <div class="border-b border-line pb-8">
            <div class="flex flex-wrap items-start justify-between gap-x-6 gap-y-3">
                <div>
                    <x-order.status-badge :status="$status" />
                    <p class="mt-3 font-display text-lg sm:text-xl font-medium text-ink">{{ $status->headline($order->fulfillment_method) }}</p>
                </div>
                @if ($statusMoment)
                    <div class="sm:text-right">
                        <p class="text-sm text-ink-muted">{{ $statusMoment[0] }}</p>
                        <p class="mt-0.5 font-display text-lg font-medium text-ink tabular-nums">{{ $statusMoment[1] }}</p>
                    </div>
                @endif
            </div>

            <x-order.progress :status="$status" :method="$order->fulfillment_method" class="mt-7" />
        </div>

        <div class="mt-12 grid grid-cols-1 lg:grid-cols-2 lg:divide-x lg:divide-line">
            <x-order.status-timeline :order="$order" :isBuyer="$isBuyer" class="lg:pr-12" />
            <x-order.fulfillment-details
                :order="$order"
                :store="$storeSettings"
                :directionsUrl="$directionsUrl"
                class="mt-10 border-t border-line pt-10 lg:mt-0 lg:border-t-0 lg:pt-0 lg:pl-12"
            />
        </div>

        <div class="mt-12 border-t border-line pt-10">
            <h2 class="heading-section flex items-center gap-2.5">
                Barang Dipesan
                <span class="inline-flex h-6 min-w-6 items-center justify-center rounded-full bg-surface px-2 font-sans text-xs font-medium text-ink-muted tabular-nums">{{ $order->items->count() }}</span>
            </h2>
            <x-order.item-list :items="$order->items" class="mt-2" />

            <div class="mt-6 flex justify-end">
                <x-order.totals :order="$order" />
            </div>
        </div>
    </x-page>
</x-layouts.store>
