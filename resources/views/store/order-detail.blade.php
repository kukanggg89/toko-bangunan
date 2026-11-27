@use('App\Enums\OrderStatus')
@use('App\Enums\PaymentStatus')

@php
    $jakarta = fn (?string $time) => $time ? \Carbon\Carbon::parse($time)->timezone('Asia/Jakarta') : null;
    $status = OrderStatus::from($order['status']);
    $created = $jakarta($order['created_at']);
    $due = $jakarta($order['payment_due_at']);

    $headline = match ($status) {
        OrderStatus::AwaitingPayment => 'Selesaikan transfer agar pesanan diproses',
        OrderStatus::AwaitingConfirmation => 'Bukti transfer sedang dicek toko',
        OrderStatus::Processing => 'Barang sedang disiapkan di gudang',
        OrderStatus::Shipped => 'Pesanan sedang diantar armada toko',
        OrderStatus::Completed => 'Pesanan sudah diterima',
        default => 'Pesanan dibatalkan',
    };

    $finishedAt = $jakarta($order['completed_at'] ?? ($shipment['delivered_at'] ?? null)) ?? $jakarta($order['updated_at']);
    $statusMoment = match (true) {
        $status === OrderStatus::AwaitingPayment => ['Batas bayar', $due->format('d M, H:i').' WIB'],
        $status === OrderStatus::Shipped && ! empty($shipment['estimated_arrival']) => ['Estimasi tiba', \Carbon\Carbon::parse($shipment['estimated_arrival'])->format('d M Y')],
        $status === OrderStatus::Completed => ['Diterima', $finishedAt->format('d M Y')],
        $status === OrderStatus::Cancelled => ['Dibatalkan', ($jakarta($order['cancelled_at']) ?? $jakarta($order['updated_at']))->format('d M Y')],
        default => null,
    };

    $shippingDetails = [
        ['Penerima', $order['recipient_name'], false],
        ['Telepon', $order['recipient_phone'], false],
        ['Alamat', $order['shipping_address'], true],
        ['Catatan pembeli', $order['note'] ?? null, true],
        ['Pengantar', $shipment['driver_name'] ?? null, false],
        ['Kendaraan', $shipment['vehicle_note'] ?? null, false],
        ['Catatan pengantar', $shipment['notes'] ?? null, true],
    ];
@endphp

<x-layouts.store :title="'Pesanan '.$order['order_number']">
    <x-page>
        <x-subtle-link :href="route('account.orders.index')" icon="arrow-left" class="mb-5">Kembali ke Pesanan Saya</x-subtle-link>

        <x-page-header :title="$order['order_number']">
            <x-slot:meta>
                <p class="mt-1 text-sm text-ink-muted tabular-nums">Dibuat {{ $created->format('d M Y, H:i') }} WIB</p>
            </x-slot:meta>
            <x-order-actions :order="$order" :detailed="true" />
        </x-page-header>

        <div class="border-b border-line pb-8">
            <div class="flex flex-wrap items-start justify-between gap-x-6 gap-y-3">
                <div>
                    <x-status-badge :status="$status->value" />
                    <p class="mt-3 font-display text-lg sm:text-xl font-medium text-ink">{{ $headline }}</p>
                </div>
                @if ($statusMoment)
                    <div class="sm:text-right">
                        <p class="text-sm text-ink-muted">{{ $statusMoment[0] }}</p>
                        <p class="mt-0.5 font-display text-lg font-medium text-ink tabular-nums">{{ $statusMoment[1] }}</p>
                    </div>
                @endif
            </div>

            <x-order-progress :status="$status" class="mt-7" />
        </div>

        <div class="mt-12 grid grid-cols-1 lg:grid-cols-2 lg:divide-x lg:divide-line">
            <div class="lg:pr-12">
                <h2 class="heading-section">Jejak Status</h2>
                <ol class="mt-6">
                    @foreach ($logs as $log)
                        @php($loggedAt = $jakarta($log['created_at']))
                        <li class="grid grid-cols-[5.5rem_1fr] sm:grid-cols-[7rem_1fr] gap-3 sm:gap-4 text-sm">
                            <p class="tabular-nums {{ $loop->first ? 'font-medium text-ink' : 'text-ink-muted' }}">
                                {{ $loggedAt->format('d M') }}<br>{{ $loggedAt->format('H:i') }} WIB
                            </p>
                            <div class="relative pl-6 {{ $loop->last ? '' : 'pb-6' }}">
                                <span class="absolute left-0 top-1.5 h-2.5 w-2.5 rounded-full {{ $loop->first ? 'bg-accent' : 'bg-control/50' }}" aria-hidden="true"></span>
                                @unless ($loop->last)
                                    <span class="absolute left-[4.5px] top-5 bottom-0.5 w-px bg-line" aria-hidden="true"></span>
                                @endunless
                                <p class="font-medium {{ $loop->first ? 'text-ink' : 'text-ink-muted' }}">{{ OrderStatus::from($log['to_status'])->label() }}</p>
                                @if (! empty($log['note']))
                                    <p class="mt-0.5 text-ink-muted leading-relaxed">{{ $log['note'] }}</p>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>

            <div class="mt-10 border-t border-line pt-10 lg:mt-0 lg:border-t-0 lg:pt-0 lg:pl-12">
                <h2 class="heading-section">Pengiriman</h2>
                <dl class="mt-6 grid grid-cols-2 gap-x-6 gap-y-4 text-sm">
                    @foreach ($shippingDetails as [$detailLabel, $detailValue, $isWide])
                        @continue(empty($detailValue))
                        <div @class(['col-span-2' => $isWide])>
                            <dt class="text-xs text-ink-muted">{{ $detailLabel }}</dt>
                            <dd @class(['mt-0.5 text-ink tabular-nums', 'font-medium' => ! $isWide])>{{ $detailValue }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>
        </div>

        <div class="mt-12 border-t border-line pt-10">
            <h2 class="heading-section flex items-center gap-2.5">
                Barang Dipesan
                <span class="inline-flex h-6 min-w-6 items-center justify-center rounded-full bg-surface px-2 font-sans text-xs font-medium text-ink-muted tabular-nums">{{ count($items) }}</span>
            </h2>
                <ul class="mt-2 divide-y divide-line border-b border-line">
                    @foreach ($items as $item)
                        <li class="py-4 flex items-center gap-4">
                            @if (! empty($item['image']))
                                <x-thumbnail :src="$item['image']" :alt="$item['product_name']" :size="96" loading="lazy" class="h-16 w-16" />
                            @endif
                            <div class="flex-1 min-w-0">
                                @if (! empty($item['slug']))
                                    <a href="{{ route('catalog.show', $item['slug']) }}" class="heading-card hover:text-accent transition-colors">
                                        {{ $item['product_type'] ?? $item['product_name'] }}
                                    </a>
                                @else
                                    <p class="heading-card">{{ $item['product_type'] ?? $item['product_name'] }}</p>
                                @endif
                                @if (! empty($item['variant_label']))
                                    <p class="mt-0.5 text-sm text-ink-muted">{{ $item['variant_label'] }}</p>
                                @endif
                                <p class="mt-0.5 text-sm text-ink-muted tabular-nums">
                                    {{ $item['quantity'] }} {{ $item['unit'] }} &times; @rupiah($item['price'])
                                </p>
                            </div>
                            <p class="font-display text-base font-semibold text-ink tabular-nums shrink-0">@rupiah($item['subtotal'])</p>
                        </li>
                    @endforeach
                </ul>

            <div class="mt-6 flex justify-end">
                <dl class="w-full sm:max-w-md space-y-2 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="text-ink-muted">Subtotal</dt>
                        <dd class="font-medium text-ink tabular-nums whitespace-nowrap">@rupiah($order['subtotal'])</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-ink-muted">Ongkos kirim</dt>
                        <dd class="font-medium text-ink tabular-nums whitespace-nowrap">@rupiah($order['shipping_fee'])</dd>
                    </div>
                    <div class="flex items-baseline justify-between gap-4 border-t border-line pt-3">
                        <dt class="heading-card">Total</dt>
                        <dd class="font-display text-xl font-semibold text-ink tabular-nums whitespace-nowrap">@rupiah($order['total'])</dd>
                    </div>
                    <div class="border-t border-line pt-1">
                        @forelse ($payments as $payment)
                            <div class="flex min-h-10 items-center justify-between gap-4">
                                <dt class="text-ink-muted">Bukti transfer{{ count($payments) > 1 ? ' '.$loop->iteration : '' }}</dt>
                                <dd>
                                    @if (! empty($payment['proof_path']))
                                        <a
                                            href="{{ route('orders.payment.proof', ['orderNumber' => $order['order_number'], 'paymentId' => $payment['id']]) }}"
                                            target="_blank"
                                            rel="noopener"
                                            class="inline-flex min-h-10 items-center font-medium text-accent hover:underline"
                                        >Lihat</a>
                                    @else
                                        <span class="text-ink-muted">File tidak tersedia</span>
                                    @endif
                                </dd>
                            </div>
                            @if ($payment['status'] === PaymentStatus::Rejected->value && ! empty($payment['owner_note']))
                                <dd class="text-danger">Ditolak: {{ $payment['owner_note'] }}</dd>
                            @endif
                        @empty
                            <div class="flex min-h-10 items-center justify-between gap-4">
                                <dt class="text-ink-muted">Bukti transfer</dt>
                                <dd class="text-ink-muted">Belum diunggah</dd>
                            </div>
                        @endforelse
                    </div>
                </dl>
            </div>
        </div>
    </x-page>
</x-layouts.store>
