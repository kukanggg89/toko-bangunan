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
    $onlineAverage = $current['online_orders'] > 0 ? intdiv($current['online'], $current['online_orders']) : 0;
    $offlineAverage = $current['store_notes'] > 0 ? intdiv($current['store'], $current['store_notes']) : 0;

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
        'order' => ['icon' => 'bag', 'title' => 'Pesanan baru', 'tone' => 'brand'],
        'proof' => ['icon' => 'upload', 'title' => 'Bukti transfer masuk', 'tone' => 'brand'],
        'completed' => ['icon' => 'check', 'title' => 'Pesanan selesai', 'tone' => 'success'],
        'cancelled' => ['icon' => 'ban', 'title' => 'Pesanan batal', 'tone' => 'danger'],
        'store_sale' => ['icon' => 'receipt', 'title' => 'Nota toko', 'tone' => 'muted'],
        'restock' => ['icon' => 'stack', 'title' => 'Barang masuk', 'tone' => 'ink'],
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
                <x-navigation.segmented-links :links="$periodLinks" :current="$periodKey" label="Periode ringkasan" target="kpis categories top-products channels" />
                <x-button :href="route('owner.store-sales.create')" size="sm" class="active:scale-95">
                    <x-icon name="plus" class="h-4 w-4" />
                    Buat nota
                </x-button>
            </div>
        </div>

        <section id="kpis" x-merge="morph" aria-label="Ringkasan {{ strtolower($period['label']) }}" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-stat label="Omzet" :number="$revenue" preset="rupiah" :value="Rupiah::short($revenue)" :current="$revenue" :previous="$previousRevenue" :previous-label="Rupiah::short($previousRevenue)">
                <x-chart.sparkline :points="$summary['daily_revenue']" tone="brand" label="Omzet harian {{ count($summary['daily_revenue']) }} hari terakhir" />
            </x-stat>
            <x-stat label="Transaksi" :number="$transactions" :current="$transactions" :previous="$previousTransactions" :previous-label="$previousTransactions.' transaksi'">
                <x-chart.split-bar unit="transaksi" label="Online {{ $current['online_orders'] }}, offline {{ $current['store_notes'] }}" :segments="[
                    ['label' => 'Online', 'value' => $current['online_orders']],
                    ['label' => 'Offline', 'value' => $current['store_notes']],
                ]" />
            </x-stat>
            <x-stat label="Rata-rata belanja" :number="$average" preset="rupiah" :value="Rupiah::short($average)" :current="$average" :previous="$previousAverage" :previous-label="Rupiah::short($previousAverage)">
                <x-chart.legend stacked :items="[
                    ['label' => 'Online', 'value' => $onlineAverage, 'display' => Rupiah::short($onlineAverage)],
                    ['label' => 'Offline', 'value' => $offlineAverage, 'display' => Rupiah::short($offlineAverage)],
                ]" />
            </x-stat>
            <x-stat label="Pembeli baru" :number="$summary['new_buyers']" :current="$summary['new_buyers']" :previous="$summary['previous_new_buyers']" :previous-label="$summary['previous_new_buyers'].' pembeli'" :href="route('owner.buyers.index')">
                <span class="text-xs text-ink-muted">Dari <span class="font-semibold tabular-nums text-ink">{{ $buyerCount }}</span> akun pembeli</span>
            </x-stat>
        </section>

        <div class="grid gap-6 xl:grid-cols-3">
            <x-card.sheet class="flex flex-col xl:col-span-2" x-data="salesChart({{ \Illuminate\Support\Js::from($salesSeries) }}, {{ \Illuminate\Support\Js::from($period['chart']) }})" @segment-change.window="range = {{ \Illuminate\Support\Js::from(array_map(fn (array $item) => $item['chart'], $periods)) }}[$event.detail] ?? range">
                <x-card.header title="Tren penjualan">
                    <x-form.segmented model="range" label="Rentang waktu" :options="['7d' => '7 hari', '30d' => '30 hari', '12m' => '12 bulan']" />
                </x-card.header>

                <div class="flex flex-1 flex-col px-4 pb-4 sm:px-5 sm:pb-5">
                    <dl class="flex flex-wrap gap-x-8 gap-y-3">
                        <div>
                            <dt class="flex items-center gap-2 text-sm text-ink-muted"><span aria-hidden="true" class="size-2 rounded-full bg-series-1"></span>Online</dt>
                            <dd class="mt-1 text-xl font-semibold text-ink"><flow-number preset="rupiahFull" :value="totals.online"></flow-number></dd>
                        </div>
                        <div>
                            <dt class="flex items-center gap-2 text-sm text-ink-muted"><span aria-hidden="true" class="size-2 rounded-full bg-series-2"></span>Offline</dt>
                            <dd class="mt-1 text-xl font-semibold text-ink"><flow-number preset="rupiahFull" :value="totals.store"></flow-number></dd>
                        </div>
                    </dl>

                    <div class="relative mt-4 h-60 sm:h-72 xl:h-auto xl:min-h-72 xl:flex-1" x-ref="frame">
                        <canvas x-ref="canvas" aria-hidden="true" class="absolute inset-0"></canvas>
                    </div>

                    <div class="sr-only">
                        <table>
                            <caption x-text="caption"></caption>
                            <thead>
                                <tr><th scope="col">Periode</th><th scope="col">Online</th><th scope="col">Offline</th></tr>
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
            </x-card.sheet>

            <div class="flex flex-col gap-6">
                <x-card.sheet>
                    <x-card.header title="Perlu ditindak">
                        <x-button.link :href="route('owner.orders.index')" trailing-icon="arrow-right">Pesanan</x-button.link>
                    </x-card.header>
                    <div class="grid grid-cols-2 gap-2 px-4 pb-5 sm:px-5">
                        @foreach ($statusTiles as [$status, $label])
                            <x-stat.tile
                                :href="route('owner.orders.index', ['status' => $status->value])"
                                :label="$label"
                                :count="$statusCounts[$status->value]"
                                :urgent="$status === OrderStatus::AwaitingConfirmation"
                            />
                        @endforeach
                    </div>
                </x-card.sheet>

                <x-card.sheet class="flex flex-1 flex-col">
                    <x-card.header title="Stok menipis" :count="$lowStockCount">
                        <x-button.link :href="route('owner.stock.index', ['masuk' => 1])" icon="plus">Barang masuk</x-button.link>
                    </x-card.header>
                    <ul class="flex flex-1 flex-col gap-4 px-4 pb-5 sm:px-5">
                        @forelse ($lowStock as $variant)
                            <li>
                                <div class="flex items-baseline justify-between gap-3 text-sm">
                                    <span class="whitespace-normal break-words text-ink">{{ $variant['name'] }}</span>
                                    <span class="shrink-0 tabular-nums text-ink-muted">Sisa {{ $variant['stock'] }} {{ $variant['unit'] }}</span>
                                </div>
                                <x-chart.meter class="mt-2" :value="$variant['stock']" :max="$variant['min_stock']" tone="brand" label="Stok {{ $variant['name'] }} dari minimal {{ $variant['min_stock'] }}" />
                            </li>
                        @empty
                            <li class="py-6 text-center text-sm text-ink-muted">Semua stok aman.</li>
                        @endforelse
                    </ul>
                    @if ($lowStockCount > count($lowStock))
                        <div class="border-t border-line px-4 sm:px-5">
                            <x-button.link :href="route('owner.stock.index', ['filter' => 'low'])" trailing-icon="arrow-right">Lihat semua</x-button.link>
                        </div>
                    @endif
                </x-card.sheet>
            </div>
        </div>

        <div class="grid gap-6 xl:grid-cols-3">
            <div class="grid content-start gap-6 md:grid-cols-2 xl:col-span-2">
                <x-card.sheet>
                    <x-card.header title="Kategori terlaris" />
                    <div id="categories" x-merge="morph" class="px-4 pb-5 sm:px-5">
                        <x-chart.bar-list :items="$summary['categories']" tone="brand" label="Omzet per kategori {{ strtolower($period['label']) }}" />
                    </div>
                </x-card.sheet>

                <x-card.sheet>
                    <x-card.header title="Produk terlaris" />
                    <div id="top-products" x-merge="morph" class="px-4 pb-5 sm:px-5">
                        <x-chart.bar-list :items="$topProducts" tone="brand" label="Produk terlaris {{ strtolower($period['label']) }}" />
                    </div>
                </x-card.sheet>

                <x-card.sheet class="md:col-span-2">
                    <x-card.header title="Metode" />
                    <div id="channels" x-merge="morph" class="grid gap-6 px-4 pb-5 sm:grid-cols-2 sm:gap-8 sm:px-5">
                        <div>
                            <p class="mb-3 flex items-baseline justify-between gap-3 text-sm">
                                <span class="text-ink">Pengambilan</span>
                                <span class="text-xs text-ink-muted"><span class="tabular-nums">{{ array_sum($summary['fulfillment']) }}</span> pesanan online</span>
                            </p>
                            <x-chart.split-bar label="Pesanan online: delivery {{ $summary['fulfillment']['delivery'] }}, pick up {{ $summary['fulfillment']['pickup'] }}" :segments="[
                                ['label' => \App\Enums\FulfillmentMethod::Delivery->label(), 'value' => $summary['fulfillment']['delivery']],
                                ['label' => \App\Enums\FulfillmentMethod::Pickup->label(), 'value' => $summary['fulfillment']['pickup']],
                            ]" />
                        </div>
                        <div>
                            <p class="mb-3 flex items-baseline justify-between gap-3 text-sm">
                                <span class="text-ink">Pembayaran</span>
                                <span class="text-xs text-ink-muted"><span class="tabular-nums">{{ array_sum($summary['payment']) }}</span> transaksi</span>
                            </p>
                            <x-chart.split-bar label="Pembayaran: transfer {{ $summary['payment']['transfer'] }}, tunai {{ $summary['payment']['cash'] }}" :segments="[
                                ['label' => 'Transfer', 'value' => $summary['payment']['transfer']],
                                ['label' => 'Tunai', 'value' => $summary['payment']['cash']],
                            ]" />
                        </div>
                    </div>
                </x-card.sheet>
            </div>

            <x-card.sheet class="flex flex-col">
                <x-card.header title="Aktivitas terbaru" />
                <ul class="px-4 pb-4 sm:px-5">
                    @foreach ($activity as $event)
                        <x-stat.activity
                            :icon="$activityTypes[$event['type']]['icon']"
                            :title="$activityTypes[$event['type']]['title']"
                            :tone="$activityTypes[$event['type']]['tone']"
                            :subject="$event['type'] === 'restock' ? $event['count'].' barang' : ($event['subject'] ?? 'Pembeli umum')"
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
            </x-card.sheet>
        </div>
    </div>
</x-layouts.owner>
