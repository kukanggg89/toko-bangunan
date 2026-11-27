@use('App\Enums\OrderStatus')

@php
    $jakarta = fn (?string $time) => $time ? \Carbon\Carbon::parse($time)->timezone('Asia/Jakarta') : null;
    $rupiah = fn ($amount) => 'Rp '.number_format((int) $amount, 0, ',', '.');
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
@endphp

<x-layouts.store :title="'Pesanan '.$order['order_number']">
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12">
        <a href="{{ route('account.orders.index') }}" class="mb-5 inline-flex min-h-11 items-center gap-1.5 text-sm font-medium text-ink-muted hover:text-ink transition-colors">
            <x-icon name="arrow-left" class="w-4 h-4" />
            <span>Kembali ke Pesanan Saya</span>
        </a>

        <div class="pb-7 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div>
                <h1 class="font-display text-[clamp(1.85rem,3vw,2.6rem)] font-medium tracking-tight text-ink tabular-nums">
                    {{ $order['order_number'] }}
                </h1>
                <p class="mt-1 text-sm text-ink-muted tabular-nums">Dibuat {{ $created->format('d M Y, H:i') }} WIB</p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                @if ($status === OrderStatus::AwaitingPayment)
                    <a href="{{ route('orders.payment', $order['order_number']) }}" class="btn-press inline-flex min-h-11 items-center rounded-full bg-accent px-5 text-sm font-medium text-white hover:bg-accent-hover">
                        Bayar & Unggah Bukti
                    </a>
                    <x-confirm-action
                        :action="route('account.orders.cancel', $order['order_number'])"
                        label="Batalkan Pesanan"
                        title="Batalkan pesanan ini?"
                        description="Stok barang pada pesanan ini akan langsung dikembalikan ke katalog."
                        confirmLabel="Ya, Batalkan"
                        :danger="true"
                        triggerClass="btn-press inline-flex min-h-11 items-center rounded-full border border-[#991B1B]/30 bg-canvas px-5 text-sm font-medium text-[#991B1B] hover:border-[#991B1B] hover:bg-[#FEE2E2]/50"
                    />
                @elseif ($status === OrderStatus::Shipped)
                    <x-confirm-action
                        :action="route('account.orders.receive', $order['order_number'])"
                        label="Pesanan Diterima"
                        title="Pesanan sudah sampai?"
                        description="Pesanan ini akan ditandai selesai. Pastikan semua barang sudah Anda terima dan cek kondisinya."
                        confirmLabel="Ya, Sudah Diterima"
                    />
                @elseif ($status === OrderStatus::Completed)
                    <form action="{{ route('account.orders.reorder', $order['order_number']) }}" method="POST">
                        @csrf
                        <button type="submit" class="btn-press inline-flex min-h-11 items-center rounded-full bg-ink px-6 text-sm font-medium text-white hover:bg-[#27272A]">
                            Pesan Ulang
                        </button>
                    </form>
                @endif
            </div>
        </div>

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

            @foreach ([$statusTile, ['receipt', 'Total pembayaran', $rupiah($order['total'])]] as [$tileIcon, $tileLabel, $tileValue])
                <div class="flex flex-col justify-between gap-8 rounded-3xl bg-surface p-5 sm:p-6">
                    <span class="flex h-10 w-10 items-center justify-center rounded-full bg-canvas text-ink">
                        <x-icon :name="$tileIcon" class="w-5 h-5" />
                    </span>
                    <div>
                        <p class="text-sm text-ink-muted">{{ $tileLabel }}</p>
                        <p class="mt-1 font-display text-lg sm:text-2xl font-medium text-ink tabular-nums">{{ $tileValue }}</p>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-12 grid grid-cols-1 lg:grid-cols-2 lg:divide-x lg:divide-line">
            <div class="lg:pr-12">
                <h2 class="font-display text-lg font-medium text-ink">Jejak Status</h2>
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
                <h2 class="font-display text-lg font-medium text-ink">Pengiriman</h2>
                <dl class="mt-6 grid grid-cols-2 gap-x-6 gap-y-4 text-sm">
                    <div>
                        <dt class="text-xs text-ink-muted">Penerima</dt>
                        <dd class="mt-0.5 font-medium text-ink">{{ $order['recipient_name'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-ink-muted">Telepon</dt>
                        <dd class="mt-0.5 font-medium text-ink tabular-nums">{{ $order['recipient_phone'] }}</dd>
                    </div>
                    <div class="col-span-2">
                        <dt class="text-xs text-ink-muted">Alamat</dt>
                        <dd class="mt-0.5 text-ink">{{ $order['shipping_address'] }}</dd>
                    </div>
                    @if (! empty($order['note']))
                        <div class="col-span-2">
                            <dt class="text-xs text-ink-muted">Catatan pembeli</dt>
                            <dd class="mt-0.5 text-ink">{{ $order['note'] }}</dd>
                        </div>
                    @endif
                    @if (! empty($shipment['driver_name']))
                        <div>
                            <dt class="text-xs text-ink-muted">Pengantar</dt>
                            <dd class="mt-0.5 font-medium text-ink">{{ $shipment['driver_name'] }}</dd>
                        </div>
                    @endif
                    @if (! empty($shipment['vehicle_note']))
                        <div>
                            <dt class="text-xs text-ink-muted">Kendaraan</dt>
                            <dd class="mt-0.5 font-medium text-ink">{{ $shipment['vehicle_note'] }}</dd>
                        </div>
                    @endif
                    @if (! empty($shipment['notes']))
                        <div class="col-span-2">
                            <dt class="text-xs text-ink-muted">Catatan pengantar</dt>
                            <dd class="mt-0.5 text-ink">{{ $shipment['notes'] }}</dd>
                        </div>
                    @endif
                </dl>
            </div>
        </div>

        <div class="mt-12 border-t border-line pt-10">
            <h2 class="flex items-center gap-2.5 font-display text-lg font-medium text-ink">
                Barang Dipesan
                <span class="inline-flex h-6 min-w-6 items-center justify-center rounded-full bg-surface px-2 font-sans text-xs font-medium text-ink-muted tabular-nums">{{ count($items) }}</span>
            </h2>
                <ul class="mt-2 divide-y divide-line border-b border-line">
                    @foreach ($items as $item)
                        <li class="py-4 flex items-center gap-4">
                            @if (! empty($item['image']))
                                <div class="h-16 w-16 shrink-0 overflow-hidden rounded-2xl bg-surface">
                                    <x-picture :src="$item['image']" :alt="$item['product_name']" width="96" height="96" loading="lazy" class="h-full w-full object-cover" />
                                </div>
                            @endif
                            <div class="flex-1 min-w-0">
                                @if (! empty($item['slug']))
                                    <a href="{{ route('catalog.show', $item['slug']) }}" class="font-display text-base font-medium text-ink hover:text-accent transition-colors">
                                        {{ $item['product_type'] ?? $item['product_name'] }}
                                    </a>
                                @else
                                    <p class="font-display text-base font-medium text-ink">{{ $item['product_type'] ?? $item['product_name'] }}</p>
                                @endif
                                @if (! empty($item['variant_label']))
                                    <p class="mt-0.5 text-sm text-ink-muted">{{ $item['variant_label'] }}</p>
                                @endif
                                <p class="mt-0.5 text-sm text-ink-muted tabular-nums">
                                    {{ $item['quantity'] }} {{ $item['unit'] }} &times; {{ $rupiah($item['price']) }}
                                </p>
                            </div>
                            <p class="font-display text-base font-semibold text-ink tabular-nums shrink-0">{{ $rupiah($item['subtotal']) }}</p>
                        </li>
                    @endforeach
                </ul>

            <div class="mt-6 flex justify-end">
                <dl class="w-full sm:max-w-md space-y-2 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="text-ink-muted">Subtotal</dt>
                        <dd class="font-medium text-ink tabular-nums whitespace-nowrap">{{ $rupiah($order['subtotal']) }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-ink-muted">Ongkos kirim</dt>
                        <dd class="font-medium text-ink tabular-nums whitespace-nowrap">{{ $rupiah($order['shipping_fee']) }}</dd>
                    </div>
                    <div class="flex items-baseline justify-between gap-4 border-t border-line pt-3">
                        <dt class="font-display text-base font-medium text-ink">Total</dt>
                        <dd class="font-display text-xl font-semibold text-ink tabular-nums whitespace-nowrap">{{ $rupiah($order['total']) }}</dd>
                    </div>
                    <div class="border-t border-line pt-4">
                        <dt class="font-display text-base font-medium text-ink">Pembayaran</dt>
                        <dd class="mt-3 space-y-5">
                            @forelse ($payments as $payment)
                                <div class="space-y-1.5">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <x-status-badge :status="$payment['status']" />
                                        <span class="text-xs text-ink-muted tabular-nums">{{ $jakarta($payment['created_at'])->format('d M Y, H:i') }} WIB</span>
                                    </div>
                                    <p class="text-ink-muted">Dari <span class="font-medium text-ink">{{ $payment['sender_name'] ?: '-' }}</span> · <span class="font-medium text-ink tabular-nums">{{ $rupiah($payment['amount']) }}</span></p>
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
    </section>
</x-layouts.store>
