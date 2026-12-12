@props(['orderNumber', 'label' => 'Batalkan pesanan', 'triggerVariant' => 'danger-outline', 'triggerSize' => 'md'])

<x-dialog.confirm
    :action="route('account.orders.cancel', $orderNumber)"
    :label="$label"
    title="Batalkan pesanan ini?"
    description="Pesanan yang dibatalkan tidak bisa dilanjutkan lagi."
    confirmLabel="Batalkan pesanan"
    :danger="true"
    :triggerVariant="$triggerVariant"
    :triggerSize="$triggerSize"
/>
