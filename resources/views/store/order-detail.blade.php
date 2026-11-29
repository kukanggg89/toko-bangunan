@use('App\Enums\OrderStatus')
@use('App\Enums\PaymentStatus')
@use('App\Support\Kilometer')

@php
    $toJakarta = fn ($time) => $time->copy()->timezone('Asia/Jakarta');
    $longDate = fn ($date) => $date->locale('id')->translatedFormat('l, j M Y');
    $status = $order->status;
    $isPickup = $order->isPickup();
    $statusAt = $toJakarta($order->latestStatus->created_at);

    $headline = match ($status) {
        OrderStatus::AwaitingPayment => 'Selesaikan transfer agar pesanan diproses',
        OrderStatus::AwaitingConfirmation => 'Bukti transfer sedang dicek toko',
        OrderStatus::Processing => $isPickup ? 'Barang sedang disiapkan untuk diambil' : 'Barang sedang disiapkan untuk dikirim',
        OrderStatus::Shipped => 'Pesanan sedang diantar ke alamat Anda',
        OrderStatus::ReadyForPickup => 'Barang siap diambil di toko',
        OrderStatus::Completed => $isPickup ? 'Pesanan sudah diambil' : 'Pesanan sudah diterima',
        OrderStatus::Cancelled => 'Pesanan dibatalkan',
    };

    $statusMoment = match (true) {
        $status === OrderStatus::AwaitingPayment => ['Batas bayar', $toJakarta($order->payment_due_at)->format('d M, H:i').' WIB'],
        $isPickup && in_array($status, [OrderStatus::AwaitingConfirmation, OrderStatus::Processing, OrderStatus::ReadyForPickup], true) => ['Tanggal ambil', $longDate($order->pickup_date)],
        $status === OrderStatus::Shipped && $order->estimated_arrival !== null => ['Estimasi tiba', $longDate($order->estimated_arrival)],
        $status === OrderStatus::Completed => ['Selesai', $statusAt->format('d M Y')],
        $status === OrderStatus::Cancelled => ['Dibatalkan', $statusAt->format('d M Y')],
        default => null,
    };

    $logDescription = fn ($log, bool $isFirstLog): ?string => $log->note ?? match (true) {
        $log->status === OrderStatus::AwaitingPayment && ! $isFirstLog => 'Bukti transfer ditolak. Kirim ulang bukti yang benar.',
        $log->status === OrderStatus::Cancelled && $log->changed_by === null => 'Batas waktu pembayaran terlewati.',
        $log->status === OrderStatus::Cancelled && $log->changed_by === $order->user_id => $isBuyer ? 'Anda membatalkan pesanan ini.' : 'Dibatalkan oleh pembeli.',
        $log->status === OrderStatus::Cancelled => 'Dibatalkan oleh toko.',
        default => null,
    };

    $details = $isPickup
        ? [
            ['Pengambil', $order->recipient_name, false],
            ['Telepon', $order->recipient_phone, false],
            ['Tanggal ambil', $longDate($order->pickup_date), false],
            ['Jam buka', $storeSettings['opening_hours'] ?? null, false],
            ['Lokasi toko', $storeSettings['store_address'] ?? null, true],
            ['Catatan pembeli', $order->note, true],
        ]
        : [
            ['Penerima', $order->recipient_name, false],
            ['Telepon', $order->recipient_phone, false],
            ['Alamat', $order->shipping_address, true],
            ['Jarak', Kilometer::format((float) $order->shipping_distance_km).' km dari toko', false],
            ['Estimasi tiba', $order->estimated_arrival ? $longDate($order->estimated_arrival) : null, false],
            ['Catatan pembeli', $order->note, true],
        ];

    $directionsUrl = $isPickup && isset($storeSettings['store_latitude'], $storeSettings['store_longitude'])
        ? 'https://www.google.com/maps/dir/?api=1&destination='.$storeSettings['store_latitude'].','.$storeSettings['store_longitude']
        : null;
@endphp

<x-layouts.store :title="'Pesanan '.$order->order_number">
    <x-page>
        <x-subtle-link :href="route('account.orders.index')" icon="arrow-left" class="mb-5">Kembali ke Pesanan Saya</x-subtle-link>

        <x-page-header :title="$order->order_number">
            <x-slot:meta>
                <p class="mt-1 text-sm text-ink-muted tabular-nums">Dibuat {{ $toJakarta($order->created_at)->format('d M Y, H:i') }} WIB</p>
            </x-slot:meta>
            @if ($isBuyer)
                <x-order-actions :order="$order" :detailed="true" />
            @endif
        </x-page-header>

        <div class="border-b border-line pb-8">
            <div class="flex flex-wrap items-start justify-between gap-x-6 gap-y-3">
                <div>
                    <x-status-badge :status="$status" />
                    <p class="mt-3 font-display text-lg sm:text-xl font-medium text-ink">{{ $headline }}</p>
                </div>
                @if ($statusMoment)
                    <div class="sm:text-right">
                        <p class="text-sm text-ink-muted">{{ $statusMoment[0] }}</p>
                        <p class="mt-0.5 font-display text-lg font-medium text-ink tabular-nums">{{ $statusMoment[1] }}</p>
                    </div>
                @endif
            </div>

            <x-order-progress :status="$status" :method="$order->fulfillment_method" class="mt-7" />
        </div>

        <div class="mt-12 grid grid-cols-1 lg:grid-cols-2 lg:divide-x lg:divide-line">
            <div class="lg:pr-12">
                <h2 class="heading-section">Jejak Status</h2>
                <ol class="mt-6">
                    @foreach ($order->statusLogs as $log)
                        @php($loggedAt = $toJakarta($log->created_at))
                        @php($description = $logDescription($log, $loop->last))
                        <li class="grid grid-cols-[5.5rem_1fr] sm:grid-cols-[7rem_1fr] gap-3 sm:gap-4 text-sm">
                            <p class="tabular-nums {{ $loop->first ? 'font-medium text-ink' : 'text-ink-muted' }}">
                                {{ $loggedAt->format('d M') }}<br>{{ $loggedAt->format('H:i') }} WIB
                            </p>
                            <div class="relative pl-6 {{ $loop->last ? '' : 'pb-6' }}">
                                <span class="absolute left-0 top-1.5 h-2.5 w-2.5 rounded-full {{ $loop->first ? 'bg-accent' : 'bg-control/50' }}" aria-hidden="true"></span>
                                @unless ($loop->last)
                                    <span class="absolute left-[4.5px] top-5 bottom-0.5 w-px bg-line" aria-hidden="true"></span>
                                @endunless
                                <p class="font-medium {{ $loop->first ? 'text-ink' : 'text-ink-muted' }}">{{ $log->status->label() }}</p>
                                @if ($description)
                                    <p class="mt-0.5 text-ink-muted leading-relaxed">{{ $description }}</p>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>

            <div class="mt-10 border-t border-line pt-10 lg:mt-0 lg:border-t-0 lg:pt-0 lg:pl-12">
                <h2 class="heading-section">{{ $isPickup ? 'Ambil di Toko' : 'Pengiriman' }}</h2>
                <dl class="mt-6 grid grid-cols-2 gap-x-6 gap-y-4 text-sm">
                    @foreach ($details as [$detailLabel, $detailValue, $isWide])
                        @continue(blank($detailValue))
                        <div @class(['col-span-2' => $isWide])>
                            <dt class="text-xs text-ink-muted">{{ $detailLabel }}</dt>
                            <dd @class(['mt-0.5 text-ink tabular-nums whitespace-pre-line', 'font-medium' => ! $isWide])>{{ $detailValue }}</dd>
                        </div>
                    @endforeach
                </dl>
                @if ($directionsUrl)
                    <x-button :href="$directionsUrl" variant="outline" size="sm" target="_blank" rel="noopener" class="mt-5">
                        Petunjuk Arah
                        <x-icon name="arrow-up-right" class="w-3.5 h-3.5" />
                    </x-button>
                @endif
            </div>
        </div>

        <div class="mt-12 border-t border-line pt-10">
            <h2 class="heading-section flex items-center gap-2.5">
                Barang Dipesan
                <span class="inline-flex h-6 min-w-6 items-center justify-center rounded-full bg-surface px-2 font-sans text-xs font-medium text-ink-muted tabular-nums">{{ $order->items->count() }}</span>
            </h2>
            <ul class="mt-2 divide-y divide-line border-b border-line">
                @foreach ($order->items as $item)
                    @php($productIsActive = $item->productVariant->product->is_active)
                    <li class="py-4 flex items-center gap-4">
                        @if ($item->imagePath())
                            <x-thumbnail :src="$item->imagePath()" :alt="$item->product_name" :size="96" loading="lazy" class="h-16 w-16" />
                        @endif
                        <div class="flex-1 min-w-0">
                            @if ($productIsActive)
                                <a href="{{ $item->productUrl() }}" class="heading-card hover:text-accent transition-colors">{{ $item->product_name }}</a>
                            @else
                                <p class="heading-card">{{ $item->product_name }}</p>
                            @endif
                            @if ($item->variant_label)
                                <p class="mt-0.5 text-sm text-ink-muted">{{ $item->variant_label }}</p>
                            @endif
                            <p class="mt-0.5 text-sm text-ink-muted tabular-nums">
                                {{ $item->quantity }} {{ $item->unit_name }} &times; @rupiah($item->price)
                            </p>
                        </div>
                        <p class="font-display text-base font-semibold text-ink tabular-nums shrink-0">@rupiah($item->subtotal)</p>
                    </li>
                @endforeach
            </ul>

            <div class="mt-6 flex justify-end">
                <dl class="w-full sm:max-w-md space-y-2 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="text-ink-muted">Subtotal</dt>
                        <dd class="font-medium text-ink tabular-nums whitespace-nowrap">@rupiah($order->subtotal)</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-ink-muted">Ongkos kirim</dt>
                        <dd class="font-medium text-ink tabular-nums whitespace-nowrap">{{ $isPickup ? 'Tanpa ongkir' : ($order->shipping_fee === 0 ? 'Gratis' : \App\Support\Rupiah::format($order->shipping_fee)) }}</dd>
                    </div>
                    <div class="flex items-baseline justify-between gap-4 border-t border-line pt-3">
                        <dt class="heading-card">Total</dt>
                        <dd class="font-display text-xl font-semibold text-ink tabular-nums whitespace-nowrap">@rupiah($order->total)</dd>
                    </div>
                    <div class="border-t border-line pt-1">
                        @forelse ($order->payments as $payment)
                            <div class="flex min-h-10 items-center justify-between gap-4">
                                <dt class="text-ink-muted">Bukti transfer{{ $order->payments->count() > 1 ? ' '.($order->payments->count() - $loop->index) : '' }}</dt>
                                <dd>
                                    <a
                                        href="{{ route('orders.payment.proof', ['orderNumber' => $order->order_number, 'paymentId' => $payment->id]) }}"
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
            </div>
        </div>
    </x-page>
</x-layouts.store>
