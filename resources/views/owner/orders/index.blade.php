<x-layouts.owner title="Pesanan">
    <div x-data="orderList(@js($orders), @js(route('owner.orders.index')))" @date-range="setRange($event.detail)" class="flex flex-col gap-4">
        <x-table.toolbar search="search" label="Cari pesanan" placeholder="Cari nomor atau nama pembeli">
            <x-form.dropdown model="status" filter="Status" options-expr="statusOptions" />
            <x-form.dropdown model="method" filter="Metode" :options="['' => 'Semua', 'delivery' => \App\Enums\FulfillmentMethod::Delivery->label(), 'pickup' => \App\Enums\FulfillmentMethod::Pickup->label()]" />
            <x-form.date-range />
        </x-table.toolbar>

        <x-card.sheet x-ref="list" class="scroll-mt-20 overflow-hidden">
            <div x-show="filtered.length > 0">
                <table class="data-table hidden md:table">
                    <x-table.head>
                        <th scope="col" class="col-id pl-5 pr-4">Pesanan</th>
                        <th scope="col" class="pr-4">Pembeli</th>
                        <x-table.sort-header key="created_at" class="col-date pr-4">Dibuat</x-table.sort-header>
                        <th scope="col" class="col-method hidden pr-4 xl:table-cell">Metode</th>
                        <th scope="col" class="col-status pr-4">Status</th>
                        <x-table.sort-header key="total" align="right" class="col-money pr-5 text-right">Total</x-table.sort-header>
                    </x-table.head>
                    <tbody>
                        <template x-for="order in paged" :key="order.number">
                            <tr @click="openRow($event, order)">
                                <td class="pl-5 pr-4">
                                    <a :href="detailUrl(order)" class="font-medium tabular-nums text-accent underline-offset-4 hover:underline" x-text="order.number"></a>
                                </td>
                                <td class="pr-4 text-ink-muted" x-text="order.buyer" :title="order.buyer"></td>
                                <td class="pr-4 tabular-nums text-ink-muted" x-text="dateTime(order.created_at)"></td>
                                <td class="hidden pr-4 text-ink-muted xl:table-cell" x-text="fulfillmentLabel(order.fulfillment)"></td>
                                <td class="pr-4">
                                    <span class="inline-flex items-center gap-1.5 align-middle">
                                        <span class="status-badge" :data-tone="statusTone(order.status)" :data-icon="statusIcon(order.status)" x-text="statusShort(order.status)"></span>
                                        <span x-show="isOverdue(order)" x-tooltip data-tooltip="Lewat tanggal ambil" tabindex="0" class="text-warning">
                                            <x-icon name="alert" class="h-4 w-4" />
                                            <span class="sr-only">Lewat tanggal ambil</span>
                                        </span>
                                    </span>
                                </td>
                                <td class="pr-5 text-right tabular-nums text-ink-muted" x-text="rupiah(order.total)"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>

                <ul class="md:hidden [&>li:first-of-type]:border-t-0">
                    <template x-for="order in paged" :key="order.number">
                        <li class="border-t border-line">
                            <a :href="detailUrl(order)" class="block px-4 py-3 transition-colors active:bg-surface/50">
                                <span class="flex items-baseline justify-between gap-3">
                                    <span class="truncate text-sm font-medium text-ink" x-text="order.buyer"></span>
                                    <span class="shrink-0 text-sm font-medium tabular-nums text-ink" x-text="rupiah(order.total)"></span>
                                </span>
                                <span class="mt-1.5 flex items-center justify-between gap-3">
                                    <span class="flex min-w-0 gap-x-3 text-xs text-ink-muted tabular-nums">
                                        <span class="truncate" x-text="dateTime(order.created_at)"></span>
                                        <span class="shrink-0" x-text="fulfillmentLabel(order.fulfillment)"></span>
                                    </span>
                                    <span class="status-badge" :data-tone="statusTone(order.status)" :data-icon="statusIcon(order.status)" x-text="statusShort(order.status)"></span>
                                </span>
                                <span x-show="isOverdue(order)" class="mt-1 block text-xs font-medium text-warning">Lewat tanggal ambil</span>
                            </a>
                        </li>
                    </template>
                </ul>

            </div>

            <div x-show="filtered.length === 0" x-cloak>
                <x-feedback.empty-state icon="receipt" title="Tidak ada pesanan yang cocok" description="Coba ganti status, kata kunci, atau rentang tanggal.">
                    <x-button variant="soft" x-show="hasFilters" x-on:click="clearFilters()" class="mt-5">Hapus semua filter</x-button>
                </x-feedback.empty-state>
            </div>
        </x-card.sheet>

        <x-navigation.pagination />
    </div>
</x-layouts.owner>
