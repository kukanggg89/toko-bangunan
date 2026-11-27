@use('App\Enums\OrderStatus')
@use('App\Support\Rupiah')

@php
    $jakarta = fn (?string $time) => $time ? \Carbon\Carbon::parse($time)->timezone('Asia/Jakarta') : null;
    $status = OrderStatus::from($order['status']);
    $created = $jakarta($order['created_at']);
    $due = $jakarta($order['payment_due_at']);

    $steps = [OrderStatus::AwaitingPayment, OrderStatus::AwaitingConfirmation, OrderStatus::Processing, OrderStatus::Shipped, OrderStatus::Completed];
    $stepIndex = array_search($status, $steps, true);
    $stepNumber = $stepIndex === false ? null : $stepIndex + 1;

    $headline = match ($status) {
        OrderStatus::AwaitingPayment => 'Selesaikan transfer agar pesanan diproses',
        OrderStatus::AwaitingConfirmation => 'Bukti transfer sedang dicek toko',
        OrderStatus::Processing => 'Barang sedang disiapkan di gudang',
        OrderStatus::Shipped => 'Pesanan sedang diantar armada toko',
        OrderStatus::Completed => 'Pesanan sudah diterima',
        default => 'Pesanan dibatalkan',
    };

    $finishedAt = $jakarta($order['completed_at'] ?? ($shipment['delivered_at'] ?? null)) ?? $jakarta($order['updated_at']);
    $statusTile = match (true) {
        $status === OrderStatus::AwaitingPayment => ['clock', 'Batas bayar', $due->format('d M, H:i').' WIB'],
        $status === OrderStatus::Shipped && ! empty($shipment['estimated_arrival']) => ['truck', 'Estimasi tiba', \Carbon\Carbon::parse($shipment['estimated_arrival'])->format('d M Y')],
        $status === OrderStatus::Completed => ['check', 'Diterima', $finishedAt->format('d M Y')],
        $status === OrderStatus::Cancelled => ['x', 'Dibatalkan', ($jakarta($order['cancelled_at']) ?? $jakarta($order['updated_at']))->format('d M Y')],
        default => ['package', 'Jumlah barang', count($items).' produk'],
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

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="col-span-2 rounded-3xl bg-surface p-5 sm:p-6">
                <x-status-badge :status="$status->value" />
                <p class="mt-4 font-display text-lg sm:text-xl font-medium text-ink">{{ $headline }}</p>

                <div class="mt-4 flex flex-wrap items-center gap-2 sm:flex-nowrap sm:gap-3 text-sm">
                    <span class="inline-flex min-w-0 items-center gap-2 rounded-full bg-canvas px-3.5 py-2 text-ink">
                        <x-icon name="package" class="w-4 h-4 shrink-0" />
                        <span class="truncate">{{ $storeSettings['store_name'] }}</span>
                    </span>
                    <span class="hidden sm:block min-w-4 flex-1 border-t-2 border-dashed border-control/40" aria-hidden="true"></span>
                    <x-icon name="arrow-right" class="w-4 h-4 text-ink-muted sm:hidden" aria-hidden="true" />
                    <span class="inline-flex min-w-0 items-center gap-2 rounded-full bg-canvas px-3.5 py-2 text-ink">
                        <x-icon name="map-pin" class="w-4 h-4 shrink-0" />
                        <span class="truncate">{{ $order['shipping_zone_name'] }}</span>
                    </span>
                </div>

                @if ($stepNumber)
                    <div class="mt-5">
                        <div
                            role="progressbar"
                            aria-label="Tahap pesanan"
                            aria-valuemin="1"
                            aria-valuemax="{{ count($steps) }}"
                            aria-valuenow="{{ $stepNumber }}"
                            class="h-2 overflow-hidden rounded-full bg-canvas"
                        >
                            <div class="h-full rounded-full bg-accent" style="width: {{ $stepNumber / count($steps) * 100 }}%"></div>
                        </div>
                    </div>
                @endif
            </div>

            @foreach ([$statusTile, ['receipt', 'Total pembayaran', Rupiah::format($order['total'])]] as [$tileIcon, $tileLabel, $tileValue])
                <div class="flex flex-col justify-between gap-8 rounded-3xl bg-surface p-5 sm:p-6">
                    <x-icon-circle :name="$tileIcon" tone="canvas" />
                    <div>
                        <p class="text-sm text-ink-muted">{{ $tileLabel }}</p>
                        <p class="mt-1 font-display text-lg sm:text-2xl font-medium text-ink tabular-nums">{{ $tileValue }}</p>
                    </div>
                </div>
            @endforeach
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
                    <div class="border-t border-line pt-4">
                        <dt class="heading-card">Pembayaran</dt>
                        <dd class="mt-3 space-y-5">
                            @forelse ($payments as $payment)
                                <div class="space-y-1.5">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <x-status-badge :status="$payment['status']" />
                                        <span class="text-xs text-ink-muted tabular-nums">{{ $jakarta($payment['created_at'])->format('d M Y, H:i') }} WIB</span>
                                    </div>
                                    <p class="text-ink-muted">Dari <span class="font-medium text-ink">{{ $payment['sender_name'] ?: '-' }}</span> · <span class="font-medium text-ink tabular-nums">@rupiah($payment['amount'])</span></p>
                                    @if (! empty($payment['owner_note']))
                                        <p class="text-ink-muted">Catatan toko: <span class="text-ink">{{ $payment['owner_note'] }}</span></p>
                                    @endif
                                    @if (! empty($payment['proof_path']))
                                        <a
                                            href="{{ route('orders.payment.proof', ['orderNumber' => $order['order_number'], 'paymentId' => $payment['id']]) }}"
                                            target="_blank"
                                            rel="noopener"
                                            class="inline-flex min-h-10 items-center font-medium text-accent hover:underline"
                                        >
                                            Lihat bukti transfer
                                        </a>
                                    @endif
                                </div>
                            @empty
                                <p class="text-ink-muted">Belum ada bukti transfer yang diunggah.</p>
                            @endforelse
                        </dd>
                    </div>
                </dl>
            </div>
        </div>
    </x-page>
</x-layouts.store>
