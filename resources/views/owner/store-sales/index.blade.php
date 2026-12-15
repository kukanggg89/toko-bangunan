<x-layouts.owner title="Penjualan Toko">
    <x-slot:actions>
        <x-button :href="route('owner.store-sales.create')" size="sm">
            <x-icon name="plus" class="h-4 w-4" />
            <span>Catat<span class="sr-only sm:not-sr-only"> penjualan</span></span>
        </x-button>
    </x-slot:actions>

    <div x-data="storeSaleList(@js((object) $filters), @js($totals))" @date-range="setRange($event.detail)" class="flex flex-col gap-6">
        <section aria-label="Ringkasan penjualan" class="grid grid-cols-2 gap-4 xl:grid-cols-4">
            <x-stat label="Total penjualan" :value="\App\Support\Rupiah::format($totals['all'])" class="col-span-2 sm:col-span-1" />
            <x-stat label="Jumlah nota" :value="$totals['count']" class="col-span-2 sm:col-span-1" />
            <x-stat label="Tunai" :value="\App\Support\Rupiah::format($totals['cash'])" class="col-span-2 sm:col-span-1" />
            <x-stat label="Transfer/QRIS" :value="\App\Support\Rupiah::format($totals['transfer'])" class="col-span-2 sm:col-span-1" />
        </section>

        <div class="flex flex-col gap-4">
            <x-table.toolbar search="search" label="Cari nota" placeholder="Cari nota atau pembeli" @keydown.enter.prevent="search = $event.target.value; navigate()" @search="navigate()">
                <x-form.dropdown model="method" filter="Metode bayar" :options="['' => 'Semua', 'cash' => 'Tunai', 'transfer' => 'Transfer/QRIS']" />
                <x-form.date-range preset="today" :from="$filters['from'] ?? null" :to="$filters['to'] ?? null" />
            </x-table.toolbar>

            <x-card.sheet x-ref="list" class="scroll-mt-20 overflow-hidden">
                @if ($sales->isNotEmpty())
                    <table class="data-table hidden md:table">
                        <x-table.head>
                            <th scope="col" class="col-id pl-5 pr-4">Nota</th>
                            <th scope="col" class="pr-4">Pembeli</th>
                            <x-table.sort-header key="created_at" :sort="$filters['sort'] ?? 'created_at'" :dir="$filters['dir'] ?? 'desc'" class="col-date pr-4">Dibuat</x-table.sort-header>
                            <th scope="col" class="col-method hidden pr-4 xl:table-cell">Metode</th>
                            <th scope="col" class="col-status pr-4">Status</th>
                            <x-table.sort-header key="total" align="right" :sort="$filters['sort'] ?? 'created_at'" :dir="$filters['dir'] ?? 'desc'" class="col-money pr-5 text-right">Total</x-table.sort-header>
                        </x-table.head>
                        <tbody>
                            @foreach ($sales as $sale)
                                @php($url = route('owner.store-sales.show', $sale['number']))
                                <tr @click="$event.target.closest('a') || (window.location.href = @js($url))">
                                    <td class="pl-5 pr-4">
                                        <a href="{{ $url }}" class="font-medium tabular-nums text-accent underline-offset-4 hover:underline">{{ $sale['number'] }}</a>
                                    </td>
                                    <td class="pr-4 text-ink-muted" title="{{ $sale['buyer_name'] ?? 'Pembeli umum' }}">{{ $sale['buyer_name'] ?? 'Pembeli umum' }}</td>
                                    <td class="pr-4 text-ink-muted tabular-nums">{{ \Carbon\CarbonImmutable::parse($sale['created_at'])->translatedFormat('j M Y, H.i') }}</td>
                                    <td class="hidden pr-4 text-ink-muted xl:table-cell">{{ $sale['method'] === 'cash' ? 'Tunai' : 'Transfer/QRIS' }}</td>
                                    <td class="pr-4">
                                        <span class="status-badge" data-tone="{{ $sale['cancelled'] ? 'cancel' : 'done' }}">{{ $sale['cancelled'] ? 'Dibatalkan' : 'Lunas' }}</span>
                                    </td>
                                    <td @class(['pr-5 text-right tabular-nums text-ink-muted', 'line-through' => $sale['cancelled']])>@rupiah($sale['total'])</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    <ul class="md:hidden [&>li:first-of-type]:border-t-0">
                        @foreach ($sales as $sale)
                            <li class="border-t border-line">
                                <a href="{{ route('owner.store-sales.show', $sale['number']) }}" class="block px-4 py-3 transition-colors active:bg-surface/50">
                                    <span class="flex items-baseline justify-between gap-3">
                                        <span class="truncate text-sm font-medium tabular-nums text-ink">{{ $sale['number'] }}</span>
                                        <span @class(['shrink-0 text-sm font-medium tabular-nums', 'text-ink-muted line-through' => $sale['cancelled'], 'text-ink' => ! $sale['cancelled']])>@rupiah($sale['total'])</span>
                                    </span>
                                    <span class="mt-1.5 flex items-center justify-between gap-3">
                                        <span class="flex min-w-0 gap-x-3 text-xs text-ink-muted tabular-nums">
                                            <span class="truncate">{{ \Carbon\CarbonImmutable::parse($sale['created_at'])->translatedFormat('j M Y, H.i') }}</span>
                                            <span class="shrink-0">{{ $sale['method'] === 'cash' ? 'Tunai' : 'Transfer/QRIS' }}</span>
                                        </span>
                                        <span class="status-badge" data-tone="{{ $sale['cancelled'] ? 'cancel' : 'done' }}">{{ $sale['cancelled'] ? 'Dibatalkan' : 'Lunas' }}</span>
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <x-feedback.empty-state icon="storefront" title="Tidak ada nota yang cocok" description="Coba ganti metode, kata kunci, atau rentang tanggal.">
                        <x-button variant="outline" x-show="hasFilters" x-on:click="clearFilters()" class="mt-5">Hapus semua filter</x-button>
                    </x-feedback.empty-state>
                @endif
            </x-card.sheet>

            <x-navigation.pagination :paginator="$sales" noun="nota" />
        </div>
    </div>
</x-layouts.owner>
