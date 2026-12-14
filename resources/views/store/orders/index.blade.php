@use('App\Enums\OrderStatus')

@php
    $tabs = ['' => 'Semua'] + array_combine(
        array_column(OrderStatus::cases(), 'value'),
        array_map(fn (OrderStatus $status): string => $status->shortLabel(), OrderStatus::cases()),
    );
@endphp

<x-layouts.store :title="'Pesanan Saya'">
    <x-layouts.page>
        <x-layouts.page-header title="Pesanan Saya">
            <x-button.link :href="route('catalog.index')">Belanja lagi</x-button.link>
        </x-layouts.page-header>

        <x-navigation.chip-row role="navigation" aria-label="Filter status pesanan">
            @foreach ($tabs as $key => $label)
                <x-navigation.chip :href="route('account.orders.index', $key !== '' ? ['status' => $key] : [])" :active="$statusFilter === $key">{{ $label }}</x-navigation.chip>
            @endforeach
        </x-navigation.chip-row>

        @if ($orders->isEmpty())
            <x-feedback.empty-state
                framed
                class="mt-8"
                icon="receipt"
                title="Belum ada pesanan"
                :description="$statusFilter !== '' ? 'Tidak ada pesanan dengan status ini.' : 'Mulai pilih bahan bangunan dari katalog.'"
                :actionLabel="$statusFilter !== '' ? 'Lihat semua pesanan' : 'Buka katalog'"
                :actionHref="$statusFilter !== '' ? route('account.orders.index') : route('catalog.index')"
            />
        @else
            <div class="mt-7 space-y-4">
                @foreach ($orders as $order)
                    @php($firstItem = $order->items->first())
                    @php($detailUrl = route('account.orders.show', $order->order_number))
                    <x-card tag="article">
                        <div class="pb-4 border-b border-line/70 flex items-start justify-between gap-4">
                            <div class="min-w-0">
                                <a href="{{ $detailUrl }}" class="heading-card hover:text-accent transition-colors tabular-nums">{{ $order->order_number }}</a>
                                <p class="mt-0.5 text-sm text-ink-muted tabular-nums">{{ $order->created_at->translatedFormat('j M Y, H.i') }} WIB</p>
                            </div>
                            <x-order.status-badge :status="$order->status" short />
                        </div>

                        <div class="mt-4 flex flex-col md:flex-row md:items-center justify-between gap-5">
                            <div class="flex items-center gap-4 min-w-0">
                                @if ($firstItem->imageUrl())
                                    <x-media.thumbnail :href="$detailUrl" :src="$firstItem->imageUrl()" :pixels="96" loading="lazy" class="h-16 w-16" aria-hidden="true" tabindex="-1" />
                                @endif
                                <div class="space-y-1 text-sm min-w-0">
                                    <p class="font-medium text-ink truncate">{{ $firstItem->product_name }}</p>
                                    @if ($firstItem->variant_label)
                                        <p class="text-ink-muted">{{ $firstItem->variant_label }}</p>
                                    @endif
                                    <p class="text-ink-muted tabular-nums">{{ $firstItem->quantity }} {{ $firstItem->unit_name }}</p>
                                    @if ($order->items->count() > 1)
                                        <p class="text-xs text-ink-muted">+{{ $order->items->count() - 1 }} barang lainnya</p>
                                    @endif
                                </div>
                            </div>

                            <div class="flex flex-wrap sm:flex-nowrap items-center justify-between md:justify-end gap-4 pt-3 md:pt-0 border-t md:border-t-0 border-line/60">
                                <div class="text-left md:text-right">
                                    <p class="text-xs text-ink-muted">Total</p>
                                    <p class="font-display text-lg font-semibold text-ink tabular-nums">@rupiah($order->total)</p>
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    <x-order.actions :order="$order" />
                                    <x-button variant="outline" :href="$detailUrl">Detail</x-button>
                                </div>
                            </div>
                        </div>
                    </x-card>
                @endforeach
            </div>
        @endif
    </x-layouts.page>
</x-layouts.store>
