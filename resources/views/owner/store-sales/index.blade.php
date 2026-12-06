<x-layouts.owner title="Penjualan Toko">
    <x-slot:actions>
        <x-button :href="route('owner.store-sales.create')" size="sm">
            <x-icon name="plus" class="h-4 w-4" />
            <span>Catat<span class="sr-only sm:not-sr-only"> penjualan</span></span>
        </x-button>
    </x-slot:actions>

    <div x-data="storeSaleList(@js($sales), @js(route('owner.store-sales.index')))" @date-range="setRange($event.detail)" class="flex flex-col gap-6">
        <section aria-label="Ringkasan penjualan" class="grid grid-cols-2 gap-4 xl:grid-cols-4">
            <x-owner.stat label="Total penjualan" value-expr="rupiah(totals.all)" class="col-span-2 sm:col-span-1" />
            <x-owner.stat label="Jumlah nota" value-expr="totals.count" class="col-span-2 sm:col-span-1" />
            <x-owner.stat label="Tunai" value-expr="rupiah(totals.cash)" class="col-span-2 sm:col-span-1" />
            <x-owner.stat label="Transfer/QRIS" value-expr="rupiah(totals.transfer)" class="col-span-2 sm:col-span-1" />
        </section>

        <div class="flex flex-col gap-4">
            <div class="flex flex-col gap-3 md:flex-row md:items-center">
                <x-owner.search model="search" label="Cari nota" placeholder="Cari nomor nota atau nama pembeli" class="md:w-72" />
                <div class="flex flex-wrap items-center gap-3">
                    <x-owner.segmented model="method" label="Metode bayar" :options="['' => 'Semua', 'cash' => 'Tunai', 'transfer' => 'Transfer/QRIS']" />
                    <div class="min-w-40 flex-1 md:flex-none">
                        <x-owner.date-range preset="today" />
                    </div>
                </div>
            </div>

            <x-owner.card x-ref="list" class="scroll-mt-20 overflow-hidden">

                <div x-show="filtered.length > 0">
                    <table class="hidden w-full text-sm md:table">
                        <thead class="bg-ink text-white">
                            <tr class="text-left text-xs">
                                <th scope="col" class="py-3 pl-5 pr-4 font-medium">Nota</th>
                                <th scope="col" class="py-3 pr-4 font-medium">Waktu</th>
                                <th scope="col" class="py-3 pr-4 font-medium">Barang</th>
                                <th scope="col" class="py-3 pr-4 font-medium">Metode</th>
                                <th scope="col" class="py-3 pr-5 text-right font-medium">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="sale in paged" :key="sale.number">
                                <tr @click="openRow($event, sale)" class="cursor-pointer border-t border-line transition-colors hover:bg-surface/50">
                                    <td class="py-3 pl-5 pr-4">
                                        <a :href="detailUrl(sale)" class="font-medium tabular-nums text-ink transition-colors hover:text-accent" x-text="sale.number"></a>
                                        <p class="mt-0.5 text-xs text-ink-muted" x-text="sale.buyer_name ?? 'Pembeli umum'"></p>
                                    </td>
                                    <td class="py-3 pr-4 text-ink-muted tabular-nums" x-text="dateTime(sale.created_at)"></td>
                                    <td class="max-w-64 truncate py-3 pr-4 text-ink-muted" x-text="itemSummary(sale)"></td>
                                    <td class="py-3 pr-4">
                                        <span x-show="!sale.cancelled" class="text-ink-muted" x-text="methodLabel(sale.method)"></span>
                                        <span x-show="sale.cancelled" class="inline-flex w-fit items-center rounded-full bg-surface px-2.5 py-0.5 text-xs font-medium text-ink-muted">Dibatalkan</span>
                                    </td>
                                    <td class="py-3 pr-5 text-right font-medium tabular-nums" :class="sale.cancelled ? 'text-ink-muted line-through' : 'text-ink'" x-text="rupiah(sale.total)"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>

                    <ul class="md:hidden [&>li:first-of-type]:border-t-0">
                        <template x-for="sale in paged" :key="sale.number">
                            <li class="border-t border-line">
                                <a :href="detailUrl(sale)" class="block px-4 py-3">
                                    <span class="flex items-baseline justify-between gap-3">
                                        <span class="truncate text-sm font-medium tabular-nums text-ink" x-text="sale.number"></span>
                                        <span class="shrink-0 text-sm font-medium tabular-nums" :class="sale.cancelled ? 'text-ink-muted line-through' : 'text-ink'" x-text="rupiah(sale.total)"></span>
                                    </span>
                                    <span class="mt-1.5 flex items-center justify-between gap-3">
                                        <span class="flex min-w-0 gap-x-3 text-xs text-ink-muted tabular-nums">
                                            <span class="shrink-0" x-text="dateTime(sale.created_at)"></span>
                                            <span class="truncate" x-text="itemSummary(sale)"></span>
                                        </span>
                                        <span class="shrink-0 text-xs text-ink-muted" x-text="sale.cancelled ? 'Dibatalkan' : methodLabel(sale.method)"></span>
                                    </span>
                                </a>
                            </li>
                        </template>
                    </ul>

                    <x-owner.pagination />
                </div>

                <div x-show="filtered.length === 0" x-cloak>
                    <x-owner.empty icon="storefront" title="Belum ada nota di rentang ini" description="Ganti rentang tanggal atau catat penjualan baru.">
                        <button type="button" x-show="hasFilters" @click="clearFilters()" class="mt-4 min-h-11 rounded-full px-4 text-sm font-medium text-ink underline-offset-4 hover:underline">Lihat semua nota</button>
                    </x-owner.empty>
                </div>
            </x-owner.card>
        </div>
    </div>
</x-layouts.owner>
