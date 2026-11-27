@use('App\Enums\OrderStatus')

@php
    $tabs = [
        '' => 'Semua',
        OrderStatus::AwaitingPayment->value => 'Menunggu Bayar',
        OrderStatus::AwaitingConfirmation->value => 'Konfirmasi',
        OrderStatus::Processing->value => 'Diproses',
        OrderStatus::Shipped->value => 'Dikirim',
        OrderStatus::Completed->value => 'Selesai',
        OrderStatus::Cancelled->value => 'Dibatalkan',
    ];
@endphp

<x-layouts.store :title="'Pesanan Saya'">
    <x-page>
        <x-page-header title="Pesanan Saya">
            <x-subtle-link :href="route('catalog.index')">Belanja lagi</x-subtle-link>
        </x-page-header>

        <x-chip-row role="navigation" aria-label="Filter status pesanan">
            @foreach ($tabs as $key => $label)
                <x-chip :href="route('account.orders.index', $key !== '' ? ['status' => $key] : [])" :active="$statusFilter === $key">{{ $label }}</x-chip>
            @endforeach
        </x-chip-row>

        @if ($orders === [])
            <x-empty-state
                class="mt-8"
                icon="receipt"
                title="Belum ada pesanan"
                :description="$statusFilter !== '' ? 'Tidak ada pesanan dengan status tersebut.' : 'Mulai pilih bahan bangunan dari katalog.'"
                :actionLabel="$statusFilter !== '' ? 'Lihat Semua Pesanan' : 'Buka Katalog'"
                :actionHref="$statusFilter !== '' ? route('account.orders.index') : route('catalog.index')"
            />
        @else
            <div class="mt-7 space-y-4">
                @foreach ($orders as $order)
                    @php($created = \Carbon\Carbon::parse($order['created_at'])->timezone('Asia/Jakarta'))
                    @php($firstItem = $order['items'][0])
                    @php($detailUrl = route('account.orders.show', $order['order_number']))
                    <x-card tag="article">
                        <div class="pb-4 border-b border-line/70 flex items-start justify-between gap-4">
                            <div class="min-w-0">
                                <a href="{{ $detailUrl }}" class="heading-card hover:text-accent transition-colors tabular-nums">{{ $order['order_number'] }}</a>
                                <p class="mt-0.5 text-sm text-ink-muted tabular-nums">{{ $created->format('d M Y, H:i') }} WIB</p>
                            </div>
                            <x-status-badge :status="$order['status']" class="shrink-0 text-right" />
                        </div>

                        <div class="mt-4 flex flex-col md:flex-row md:items-center justify-between gap-5">
                            <div class="flex items-center gap-4 min-w-0">
                                @if (! empty($firstItem['image']))
                                    <x-thumbnail :href="$detailUrl" :src="$firstItem['image']" :size="96" loading="lazy" class="h-16 w-16" aria-hidden="true" tabindex="-1" />
                                @endif
                                <div class="space-y-1 text-sm min-w-0">
                                    <p class="font-medium text-ink truncate">{{ $firstItem['product_type'] ?? $firstItem['product_name'] }}</p>
                                    <p class="text-ink-muted tabular-nums">
                                        @if (! empty($firstItem['variant_label']))
                                            {{ $firstItem['variant_label'] }} ·
                                        @endif
                                        {{ $firstItem['quantity'] }} {{ $firstItem['unit'] }}
                                    </p>
                                    @if (count($order['items']) > 1)
                                        <p class="text-xs text-ink-muted">+{{ count($order['items']) - 1 }} produk lainnya</p>
                                    @endif
                                </div>
                            </div>

                            <div class="flex flex-wrap sm:flex-nowrap items-center justify-between md:justify-end gap-4 pt-3 md:pt-0 border-t md:border-t-0 border-line/60">
                                <div class="text-left md:text-right">
                                    <p class="text-xs text-ink-muted">Total</p>
                                    <p class="font-display text-lg font-semibold text-ink tabular-nums">@rupiah($order['total'])</p>
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    <x-order-actions :order="$order" />
                                    <x-button variant="outline" :href="$detailUrl">Detail</x-button>
                                </div>
                            </div>
                        </div>
                    </x-card>
                @endforeach
            </div>
        @endif
    </x-page>
</x-layouts.store>
