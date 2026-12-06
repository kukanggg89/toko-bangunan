@php
    $cardClass = 'min-w-0 rounded-2xl border border-ink/[0.07] bg-canvas shadow-card';
    $statLabelClass = 'flex items-center justify-between gap-2 text-sm text-ink-muted';
    $statValueClass = 'mt-3 block text-title leading-none font-semibold tracking-tight tabular-nums text-ink';
    $stats = [
        ['label' => 'Omzet bulan ini', 'value' => \App\Support\Rupiah::format($month['online'] + $month['store']), 'href' => null, 'wide' => true],
        ['label' => 'Transaksi bulan ini', 'value' => $month['online_orders'] + $month['store_notes'], 'href' => null, 'wide' => true],
        ['label' => 'Perlu ditindak', 'value' => count($queue), 'href' => route('owner.orders.index'), 'wide' => false],
        ['label' => 'Stok menipis', 'value' => count($lowStock), 'href' => route('owner.stock.index'), 'wide' => false],
    ];
@endphp

<x-layouts.owner title="Dashboard">
    <div class="flex flex-col gap-6">
        <section aria-label="Ringkasan" class="grid grid-cols-2 gap-4 xl:grid-cols-4">
            @foreach ($stats as $stat)
                @php($tag = $stat['href'] ? 'a' : 'div')
                <{{ $tag }}
                    @if ($stat['href']) href="{{ $stat['href'] }}" @endif
                    @class([$cardClass, 'p-5', 'col-span-2 sm:col-span-1' => $stat['wide'], 'group transition-colors hover:border-ink/15' => $stat['href']])
                >
                    <span class="{{ $statLabelClass }}">
                        {{ $stat['label'] }}
                        @if ($stat['href'])
                            <x-icon name="arrow-right" class="h-4 w-4 shrink-0 motion-safe:transition-transform motion-safe:duration-200 group-hover:translate-x-0.5 group-focus-visible:translate-x-0.5" />
                        @endif
                    </span>
                    <span class="{{ $statValueClass }}">{{ $stat['value'] }}</span>
                </{{ $tag }}>
            @endforeach
        </section>

        <section aria-labelledby="sales-title" class="{{ $cardClass }} p-4 sm:p-5" x-data="salesChart(@js($salesSeries))">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 id="sales-title" class="font-display text-md font-medium text-ink">Penjualan</h2>
                <div role="group" aria-label="Rentang waktu" class="inline-flex rounded-full bg-surface p-0.5">
                    @foreach (['7d' => '7 hari', '30d' => '30 hari', '12m' => '12 bulan'] as $rangeKey => $rangeLabel)
                        <button
                            type="button"
                            @click="setRange('{{ $rangeKey }}')"
                            :aria-pressed="(range === '{{ $rangeKey }}').toString()"
                            :class="range === '{{ $rangeKey }}' ? 'bg-canvas text-accent shadow-float' : 'text-ink-muted hover:text-ink'"
                            class="min-h-11 rounded-full px-3.5 text-xs font-medium transition-colors lg:min-h-8"
                        >{{ $rangeLabel }}</button>
                    @endforeach
                </div>
            </div>

            <dl class="mt-4 flex flex-wrap gap-x-6 gap-y-2 text-sm">
                <div class="flex items-center gap-2">
                    <span aria-hidden="true" class="w-4 border-t-2 border-accent"></span>
                    <dt class="text-ink-muted">Online</dt>
                    <dd class="font-medium tabular-nums text-ink" x-text="rupiah(totals.online)"></dd>
                </div>
                <div class="flex items-center gap-2">
                    <span aria-hidden="true" class="w-4 border-t-2 border-dashed border-control"></span>
                    <dt class="text-ink-muted">Di toko</dt>
                    <dd class="font-medium tabular-nums text-ink" x-text="rupiah(totals.store)"></dd>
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
        </section>

        <div class="grid gap-6 lg:grid-cols-2">
            <section aria-labelledby="queue-title" class="{{ $cardClass }} overflow-hidden">
                <div class="flex items-center justify-between gap-3 px-4 pt-2 sm:px-5">
                    <h2 id="queue-title" class="font-display text-md font-medium text-ink">
                        Perlu ditindak <span class="ml-1 font-sans text-sm font-normal text-ink-muted tabular-nums">{{ count($queue) }}</span>
                    </h2>
                    <x-subtle-link :href="route('owner.orders.index')" trailing-icon="arrow-right">Lihat semua</x-subtle-link>
                </div>
                <ul class="divide-y divide-line border-t border-line">
                    @forelse ($queue as $order)
                        <li>
                            <a href="{{ route('owner.orders.index') }}" class="flex items-center gap-3 px-4 py-3 transition-colors hover:bg-surface sm:px-5">
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-sm font-medium text-ink">{{ $order['buyer'] }}</span>
                                    <span class="mt-0.5 block truncate text-xs text-ink-muted tabular-nums">{{ $order['created_at']->diffForHumans() }} · {{ $order['method'] }} · {{ $order['number'] }}</span>
                                </span>
                                <span class="flex shrink-0 flex-col items-end gap-1">
                                    <span class="text-sm font-medium tabular-nums text-ink">@rupiah($order['total'])</span>
                                    <x-order.status-badge :status="$order['status']" short class="px-2.5 py-0.5" />
                                </span>
                            </a>
                        </li>
                    @empty
                        <li class="px-4 py-6 text-sm text-ink-muted sm:px-5">Tidak ada pesanan yang menunggu.</li>
                    @endforelse
                </ul>
            </section>

            <section aria-labelledby="stock-title" class="{{ $cardClass }} overflow-hidden">
                <div class="flex items-center justify-between gap-3 px-4 pt-2 sm:px-5">
                    <h2 id="stock-title" class="font-display text-md font-medium text-ink">
                        Stok menipis <span class="ml-1 font-sans text-sm font-normal text-ink-muted tabular-nums">{{ count($lowStock) }}</span>
                    </h2>
                    <x-subtle-link :href="route('owner.stock.index')" trailing-icon="arrow-right">Kelola stok</x-subtle-link>
                </div>
                <ul class="divide-y divide-line border-t border-line">
                    @forelse ($lowStock as $variant)
                        <li class="flex items-center gap-3 px-4 py-3 sm:px-5">
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-sm font-medium text-ink">{{ $variant['name'] }}</span>
                                <span class="mt-0.5 block text-xs text-ink-muted tabular-nums">Sisa {{ $variant['stock'] }} {{ $variant['unit'] }} · minimal {{ $variant['min_stock'] }}</span>
                            </span>
                            <span class="shrink-0 text-right text-sm tabular-nums {{ $variant['days_left'] === null ? 'text-ink-muted' : 'font-medium text-ink' }}">
                                {{ $variant['days_left'] === null ? 'Belum ada penjualan' : 'Habis ± '.$variant['days_left'].' hari' }}
                            </span>
                        </li>
                    @empty
                        <li class="px-4 py-6 text-sm text-ink-muted sm:px-5">Semua stok masih di atas batas minimal.</li>
                    @endforelse
                </ul>
            </section>
        </div>
    </div>
</x-layouts.owner>
