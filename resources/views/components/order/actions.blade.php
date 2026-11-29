@props(['order', 'detailed' => false])

@use('App\Enums\OrderStatus')

@switch($order->status)
    @case(OrderStatus::AwaitingPayment)
        <x-button variant="accent" :href="route('orders.payment.create', $order->order_number)">{{ $detailed ? 'Bayar & Kirim Bukti' : 'Bayar' }}</x-button>
        @if ($detailed)
            <x-order.cancel-button :orderNumber="$order->order_number" />
        @endif
        @break

    @case(OrderStatus::Shipped)
        <x-confirm-action
            :action="route('account.orders.receive', $order->order_number)"
            label="Pesanan Diterima"
            title="Pesanan sudah sampai?"
            description="Pesanan akan ditandai selesai. Pastikan semua barang sudah Anda terima dan cek kondisinya."
            confirmLabel="Ya, Sudah Diterima"
        />
        @break

    @case(OrderStatus::ReadyForPickup)
        <x-confirm-action
            :action="route('account.orders.receive', $order->order_number)"
            label="Sudah Diambil"
            title="Barang sudah diambil?"
            description="Pesanan akan ditandai selesai. Pastikan semua barang sudah Anda bawa dan cek kondisinya."
            confirmLabel="Ya, Sudah Diambil"
        />
        @break

    @case(OrderStatus::Completed)
    @case(OrderStatus::Cancelled)
        <form action="{{ route('account.orders.reorder', $order->order_number) }}" method="POST" data-prevent-double>
            @csrf
            <x-button type="submit" :variant="$detailed ? 'primary' : 'outline'">Pesan Ulang</x-button>
        </form>
        @break
@endswitch
