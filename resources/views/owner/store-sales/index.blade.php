<x-layouts.owner title="Penjualan Toko">
    <x-slot:actions>
        <x-button :href="route('owner.store-sales.create')" size="sm">
            <x-icon name="plus" class="h-4 w-4" />
            <span>Catat<span class="sr-only sm:not-sr-only"> penjualan</span></span>
        </x-button>
    </x-slot:actions>

    <div x-data="storeSaleList(@js($sales), @js(route('owner.store-sales.index')))" @date-range="setRange($event.detail)" class="flex flex-col gap-6">
        <section aria-label="Ringkasan penjualan" class="grid grid-cols-2 gap-4 xl:grid-cols-4">
            <x-stat label="Total penjualan" value-expr="rupiah(totals.all)" class="col-span-2 sm:col-span-1" />
            <x-stat label="Jumlah nota" value-expr="totals.count" class="col-span-2 sm:col-span-1" />
            <x-stat label="Tunai" value-expr="rupiah(totals.cash)" class="col-span-2 sm:col-span-1" />
            <x-stat label="Transfer/QRIS" value-expr="rupiah(totals.transfer)" class="col-span-2 sm:col-span-1" />
        </section>

        <div class="flex flex-col gap-4">
            <x-table.toolbar search="search" label="Cari nota" placeholder="Cari nota atau pembeli">
                <x-form.dropdown model="method" filter="Metode bayar" :options="['' => 'Semua', 'cash' => 'Tunai', 'transfer' => 'Transfer/QRIS']" />
                <x-form.date-range preset="today" />
            </x-table.toolbar>

            <x-card.sheet x-ref="list" class="scroll-mt-20 overflow-hidden">

                <div x-show="filtered.length > 0">
                    <table class="data-table hidden md:table">
                        <x-table.head>
                            <th scope="col" class="col-id pl-5 pr-4">Nota</th>
                            <th scope="col" class="pr-4">Pembeli</th>
                            <x-table.sort-header key="created_at" class="col-date pr-4">Dibuat</x-table.sort-header>
                            <th scope="col" class="col-method hidden pr-4 xl:table-cell">Metode</th>
                            <th scope="col" class="col-status pr-4">Status</th>
                            <x-table.sort-header key="total" align="right" class="col-money pr-5 text-right">Total</x-table.sort-header>
                        </x-table.head>
                        <tbody>
                            <template x-for="sale in paged" :key="sale.number">
                                <tr @click="openRow($event, sale)">
                                    <td class="pl-5 pr-4">
                                        <a :href="detailUrl(sale)" class="font-medium tabular-nums text-accent underline-offset-4 hover:underline" x-text="sale.number"></a>
                                    </td>
                                    <td class="pr-4 text-ink-muted" x-text="sale.buyer_name ?? 'Pembeli umum'" :title="sale.buyer_name ?? 'Pembeli umum'"></td>
                                    <td class="pr-4 text-ink-muted tabular-nums" x-text="dateTime(sale.created_at)"></td>
                                    <td class="hidden pr-4 text-ink-muted xl:table-cell" x-text="methodLabel(sale.method)"></td>
                                    <td class="pr-4">
                                        <span class="status-badge" :data-tone="saleTone(sale)" x-text="saleStatus(sale)"></span>
                                    </td>
                                    <td class="pr-5 text-right tabular-nums text-ink-muted" :class="sale.cancelled && 'line-through'" x-text="rupiah(sale.total)"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>

                    <ul class="md:hidden [&>li:first-of-type]:border-t-0">
                        <template x-for="sale in paged" :key="sale.number">
                            <li class="border-t border-line">
                                <a :href="detailUrl(sale)" class="block px-4 py-3 transition-colors active:bg-surface/50">
                                    <span class="flex items-baseline justify-between gap-3">
                                        <span class="truncate text-sm font-medium tabular-nums text-ink" x-text="sale.number"></span>
                                        <span class="shrink-0 text-sm font-medium tabular-nums" :class="sale.cancelled ? 'text-ink-muted line-through' : 'text-ink'" x-text="rupiah(sale.total)"></span>
                                    </span>
                                    <span class="mt-1.5 flex items-center justify-between gap-3">
                                        <span class="flex min-w-0 gap-x-3 text-xs text-ink-muted tabular-nums">
                                            <span class="truncate" x-text="dateTime(sale.created_at)"></span>
                                            <span class="shrink-0" x-text="methodLabel(sale.method)"></span>
                                        </span>
                                        <span class="status-badge" :data-tone="saleTone(sale)" x-text="saleStatus(sale)"></span>
                                    </span>
                                </a>
                            </li>
                        </template>
                    </ul>

                </div>

                <div x-show="filtered.length === 0" x-cloak>
                    <x-feedback.empty-state icon="storefront" title="Tidak ada nota yang cocok" description="Coba ganti metode, kata kunci, atau rentang tanggal.">
                        <x-button variant="soft" x-show="hasFilters" x-on:click="clearFilters()" class="mt-5">Hapus semua filter</x-button>
                    </x-feedback.empty-state>
                </div>
            </x-card.sheet>

            <x-navigation.pagination />
        </div>
    </div>
</x-layouts.owner>
