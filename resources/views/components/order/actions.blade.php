@props(['order', 'detailed' => false])

@use('App\Enums\OrderStatus')

@switch($order->status)
    @case(OrderStatus::AwaitingPayment)
        <x-button variant="accent" :href="route('orders.payment.create', $order->order_number)">{{ $detailed ? 'Bayar & kirim bukti' : 'Bayar' }}</x-button>
        @if ($detailed)
            <x-order.cancel-button :orderNumber="$order->order_number" />
        @endif
        @break

    @case(OrderStatus::Shipped)
        <x-dialog.confirm
            :action="route('account.orders.receive', $order->order_number)"
            label="Pesanan diterima"
            title="Pesanan sudah sampai?"
            description="Pesanan akan ditandai selesai."
            confirmLabel="Sudah diterima"
        />
        @break

    @case(OrderStatus::ReadyForPickup)
        <x-dialog.confirm
            :action="route('account.orders.receive', $order->order_number)"
            label="Sudah diambil"
            title="Barang sudah diambil?"
            description="Pesanan akan ditandai selesai."
            confirmLabel="Sudah diambil"
        />
        @break

    @case(OrderStatus::Completed)
    @case(OrderStatus::Cancelled)
        <form action="{{ route('account.orders.reorder', $order->order_number) }}" method="POST" data-prevent-double>
            @csrf
            <x-button type="submit" :variant="$detailed ? 'primary' : 'outline'">Pesan ulang</x-button>
        </form>
        @break
@endswitch
