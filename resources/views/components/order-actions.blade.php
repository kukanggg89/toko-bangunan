@props(['order', 'detailed' => false])

@use('App\Enums\OrderStatus')

@php
    $status = OrderStatus::from($order['status']);
    $orderNumber = $order['order_number'];
@endphp

@switch($status)
    @case(OrderStatus::AwaitingPayment)
        <x-button variant="accent" :href="route('orders.payment', $orderNumber)">{{ $detailed ? 'Bayar & Unggah Bukti' : 'Bayar' }}</x-button>
        @if ($detailed)
            <x-cancel-order :orderNumber="$orderNumber" />
        @endif
        @break

    @case(OrderStatus::Shipped)
        <x-confirm-action
            :action="route('account.orders.receive', $orderNumber)"
            label="Pesanan Diterima"
            title="Pesanan sudah sampai?"
            description="Pesanan ini akan ditandai selesai. Pastikan semua barang sudah Anda terima dan cek kondisinya."
            confirmLabel="Ya, Sudah Diterima"
        />
        @break

    @case(OrderStatus::Completed)
        <form action="{{ route('account.orders.reorder', $orderNumber) }}" method="POST">
            @csrf
            <x-button type="submit" :variant="$detailed ? 'primary' : 'outline'">Pesan Ulang</x-button>
        </form>
        @break
@endswitch
