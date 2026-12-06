@use('App\Enums\OrderStatus')
@use('App\Support\Rupiah')
@use('Carbon\CarbonImmutable')

@php
    $current = $summary['current'];
    $previous = $summary['previous'];
    $revenue = $current['online'] + $current['store'];
    $previousRevenue = $previous['online'] + $previous['store'];
    $transactions = $current['online_orders'] + $current['store_notes'];
    $previousTransactions = $previous['online_orders'] + $previous['store_notes'];
    $average = $transactions > 0 ? intdiv($revenue, $transactions) : 0;
    $previousAverage = $previousTransactions > 0 ? intdiv($previousRevenue, $previousTransactions) : 0;

    $greeting = match (true) {
        $now->hour < 11 => 'Selamat pagi',
        $now->hour < 15 => 'Selamat siang',
        $now->hour < 18 => 'Selamat sore',
        default => 'Selamat malam',
    };

    $periodLinks = collect($periods)->map(fn (array $item, string $key) => [
        'href' => route('owner.dashboard', ['periode' => $key]),
        'label' => $item['label'],
    ])->all();

    $statusTiles = [
        [OrderStatus::AwaitingConfirmation, 'Konfirmasi bayar'],
        [OrderStatus::Processing, 'Diproses'],
        [OrderStatus::ReadyForPickup, 'Siap diambil'],
        [OrderStatus::Shipped, 'Dikirim'],
    ];

    $activityTypes = [
        'order' => ['icon' => 'bag', 'title' => 'Pesanan baru'],
        'proof' => ['icon' => 'upload', 'title' => 'Bukti transfer masuk'],
        'completed' => ['icon' => 'check', 'title' => 'Pesanan selesai'],
        'cancelled' => ['icon' => 'ban', 'title' => 'Pesanan batal'],
        'store_sale' => ['icon' => 'receipt', 'title' => 'Nota toko'],
        'restock' => ['icon' => 'stack', 'title' => 'Barang masuk'],
    ];

    $topProducts = array_map(fn (array $product) => ['label' => $product['name'], 'value' => $product['revenue'], 'image' => $product['image']], $summary['top_products']);
@endphp

<x-layouts.owner title="Dashboard">
    <div class="flex flex-col gap-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="font-display text-greeting leading-tight font-semibold text-ink">{{ $greeting }}, {{ $ownerName }}</p>
                <p class="mt-1 text-sm text-ink-muted">{{ $now->translatedFormat('l, j F Y') }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <x-owner.segmented-links :links="$periodLinks" :current="$periodKey" label="Periode ringkasan" target="kpis categories top-products channels" />
                <x-button :href="route('owner.store-sales.create')" size="sm" class="active:scale-95">
                    <x-icon name="plus" class="h-4 w-4" />
                    Buat nota
                </x-button>
            </div>
        </div>

        <section id="kpis" x-merge="morph" aria-label="Ringkasan {{ strtolower($period['label']) }}" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-owner.stat label="Omzet" :number="$revenue" preset="rupiah" :value="Rupiah::short($revenue)" :current="$revenue" :previous="$previousRevenue" :previous-label="Rupiah::short($previousRevenue)">
                <x-owner.sparkline :points="$summary['daily_revenue']" tone="brand" label="Omzet harian {{ count($summary['daily_revenue']) }} hari terakhir" />
            </x-owner.stat>
            <x-owner.stat label="Transaksi" :number="$transactions" :current="$transactions" :previous="$previousTransactions" :previous-label="$previousTransactions.' transaksi'">
                <x-owner.split-bar unit="transaksi" label="Online {{ $current['online_orders'] }}, di toko {{ $current['store_notes'] }}" :segments="[
                    ['label' => 'Online', 'value' => $current['online_orders']],
                    ['label' => 'Di toko', 'value' => $current['store_notes']],
                ]" />
            </x-owner.stat>
            <x-owner.stat label="Rata-rata belanja" :number="$average" preset="rupiah" :value="Rupiah::short($average)" :current="$average" :previous="$previousAverage" :previous-label="Rupiah::short($previousAverage)" />
            <x-owner.stat label="Pembeli baru" :number="$summary['new_buyers']" :current="$summary['new_buyers']" :previous="$summary['previous_new_buyers']" :previous-label="$summary['previous_new_buyers'].' pembeli'" :href="route('owner.buyers.index')" />
        </section>

        <div class="grid gap-6 xl:grid-cols-3">
            <x-owner.card class="xl:col-span-2" x-data="salesChart({{ \Illuminate\Support\Js::from($salesSeries) }})">
                <x-owner.card-header title="Tren penjualan">
                    <div role="group" aria-label="Rentang waktu" x-slide-pill class="inline-flex rounded-full bg-ink/[0.05] p-0.5">
                        @foreach (['7d' => '7 hari', '30d' => '30 hari', '12m' => '12 bulan'] as $rangeKey => $rangeLabel)
                            <button
                                type="button"
                                @click="setRange('{{ $rangeKey }}')"
                                :aria-pressed="(range === '{{ $rangeKey }}').toString()"
                                :class="range === '{{ $rangeKey }}' ? 'text-accent' : 'text-ink-muted hover:text-ink'"
                                class="min-h-10 rounded-full px-3.5 text-xs font-medium transition-[color,scale] duration-150 active:scale-95 lg:min-h-9"
                            >{{ $rangeLabel }}</button>
                        @endforeach
                    </div>
                </x-owner.card-header>

                <div class="px-4 pb-4 sm:px-5 sm:pb-5">
                    <dl class="flex flex-wrap gap-x-8 gap-y-3">
                        <div>
                            <dt class="flex items-center gap-2 text-sm text-ink-muted"><span aria-hidden="true" class="size-2 rounded-full bg-series-1"></span>Online</dt>
                            <dd class="mt-1 text-xl font-semibold text-ink"><flow-number preset="rupiahFull" :value="totals.online"></flow-number></dd>
                        </div>
                        <div>
                            <dt class="flex items-center gap-2 text-sm text-ink-muted"><span aria-hidden="true" class="size-2 rounded-full bg-series-2"></span>Di toko</dt>
                            <dd class="mt-1 text-xl font-semibold text-ink"><flow-number preset="rupiahFull" :value="totals.store"></flow-number></dd>
                        </div>
                    </dl>

                    <div class="relative mt-4 h-60 sm:h-72" x-ref="frame">
                        <canvas x-ref="canvas" aria-hidden="true"></canvas>
                    </div>

                    <div class="sr-only">
                        <table>
                            <caption x-text="caption"></caption>
                            <thead>
                                <tr><th scope="col">Periode</th><th scope="col">Online</th><th scope="col">Di toko</th></tr>
                            </thead>
                            <tbody>
                                <template x-for="(title, index) in series.titles" :key="title">
                                    <tr>
                                        <th scope="row" x-text="title"></th>
                                        <td x-text="rupiah(series.online[index])"></td>
                                        <td x-text="rupiah(series.store[index])"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>
            </x-owner.card>

            <x-owner.card>
                <x-owner.card-header title="Kategori terlaris" />
                <div id="categories" x-merge="morph" class="px-4 pb-5 sm:px-5">
                    <x-owner.bar-list :items="$summary['categories']" tone="brand" label="Omzet per kategori {{ strtolower($period['label']) }}" />
                </div>
            </x-owner.card>
        </div>

        <div class="grid gap-6 xl:grid-cols-3">
            <div class="grid gap-6 md:grid-cols-2 xl:col-span-2">
                <x-owner.card class="flex flex-col">
                    <x-owner.card-header title="Perlu ditindak">
                        <x-subtle-link :href="route('owner.orders.index')" trailing-icon="arrow-right">Pesanan</x-subtle-link>
                    </x-owner.card-header>
                    <div class="grid flex-1 grid-cols-2 auto-rows-fr gap-2 px-4 pb-5 sm:px-5">
                        @foreach ($statusTiles as [$status, $label])
                            <x-owner.status-tile
                                :href="route('owner.orders.index', ['status' => $status->value])"
                                :label="$label"
                                :count="$statusCounts[$status->value]"
                                :urgent="$status === OrderStatus::AwaitingConfirmation"
                            />
                        @endforeach
                    </div>
                </x-owner.card>

                <x-owner.card>
                    <x-owner.card-header title="Produk terlaris" />
                    <div id="top-products" x-merge="morph" class="px-4 pb-5 sm:px-5">
                        <x-owner.bar-list :items="$topProducts" tone="brand" label="Produk terlaris {{ strtolower($period['label']) }}" />
                    </div>
                </x-owner.card>

                <x-owner.card>
                    <x-owner.card-header title="Stok menipis" :count="$lowStockCount">
                        <x-subtle-link :href="route('owner.stock.index', ['masuk' => 1])" icon="plus">Barang masuk</x-subtle-link>
                    </x-owner.card-header>
                    <ul class="flex flex-col gap-4 px-4 pb-5 sm:px-5">
                        @forelse ($lowStock as $variant)
                            <li>
                                <div class="flex items-baseline justify-between gap-3 text-sm">
                                    <span class="truncate text-ink">{{ $variant['name'] }}</span>
                                    <span class="shrink-0 tabular-nums text-ink-muted">Sisa {{ $variant['stock'] }} {{ $variant['unit'] }}</span>
                                </div>
                                <x-owner.meter class="mt-2" :value="$variant['stock']" :max="$variant['min_stock']" tone="brand" label="Stok {{ $variant['name'] }} dari minimal {{ $variant['min_stock'] }}" />
                            </li>
                        @empty
                            <li class="py-6 text-center text-sm text-ink-muted">Semua stok aman.</li>
                        @endforelse
                    </ul>
                    @if ($lowStockCount > count($lowStock))
                        <div class="border-t border-line px-4 sm:px-5">
                            <x-subtle-link :href="route('owner.stock.index', ['filter' => 'low'])" trailing-icon="arrow-right">Lihat semua</x-subtle-link>
                        </div>
                    @endif
                </x-owner.card>

                <x-owner.card>
                    <x-owner.card-header title="Cara ambil dan bayar" />
                    <div id="channels" x-merge="morph" class="flex flex-col gap-6 px-4 pb-5 sm:px-5">
                        <x-owner.split-bar label="Pesanan online: kirim {{ $summary['fulfillment']['delivery'] }}, ambil {{ $summary['fulfillment']['pickup'] }}" :segments="[
                            ['label' => 'Kirim', 'value' => $summary['fulfillment']['delivery']],
                            ['label' => 'Ambil', 'value' => $summary['fulfillment']['pickup']],
                        ]" />
                        <x-owner.split-bar label="Pembayaran: transfer {{ $summary['payment']['transfer'] }}, tunai {{ $summary['payment']['cash'] }}" :segments="[
                            ['label' => 'Transfer', 'value' => $summary['payment']['transfer']],
                            ['label' => 'Tunai', 'value' => $summary['payment']['cash']],
                        ]" />
                    </div>
                </x-owner.card>
            </div>

            <x-owner.card class="flex flex-col">
                <x-owner.card-header title="Aktivitas terbaru" />
                <ul class="px-4 pb-4 sm:px-5">
                    @foreach ($activity as $event)
                        <x-owner.activity-item
                            :icon="$activityTypes[$event['type']]['icon']"
                            :title="$activityTypes[$event['type']]['title']"
                            :subject="$event['type'] === 'restock' ? $event['count'].' barang' : ($event['subject'] ?? $event['reference'])"
                            :at="$event['at']"
                            :amount="$event['amount']"
                            :href="match ($event['type']) {
                                'store_sale' => route('owner.store-sales.show', $event['reference']),
                                'restock' => route('owner.stock.index'),
                                default => route('owner.orders.show', $event['reference']),
                            }"
                        />
                    @endforeach
                </ul>
            </x-owner.card>
        </div>
    </div>
</x-layouts.owner>
