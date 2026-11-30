@props(['orderNumber', 'label' => 'Batalkan Pesanan', 'triggerVariant' => 'danger-outline', 'triggerSize' => 'md'])

<x-confirm-action
    :action="route('account.orders.cancel', $orderNumber)"
    :label="$label"
    title="Batalkan pesanan ini?"
    description="Pesanan yang dibatalkan tidak bisa dilanjutkan lagi."
    confirmLabel="Ya, Batalkan"
    :danger="true"
    :triggerVariant="$triggerVariant"
    :triggerSize="$triggerSize"
/>
