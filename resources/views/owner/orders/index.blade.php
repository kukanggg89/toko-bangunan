<x-layouts.owner title="Pesanan">
    <div x-data="orderList(@js($orders), @js(route('owner.orders.index')))" @date-range="setRange($event.detail)" class="flex flex-col gap-4">
        <x-chip-row class="sm:pb-0" role="group" aria-label="Status pesanan" x-slide-pill>
            <template x-for="item in tabs" :key="item.key">
                <button
                    type="button"
                    @click="tab = item.key"
                    :aria-pressed="(tab === item.key).toString()"
                    :class="tab === item.key ? 'font-medium text-accent' : 'text-ink-muted hover:text-ink'"
                    class="inline-flex min-h-10 shrink-0 items-center gap-2 rounded-full px-3.5 text-sm whitespace-nowrap transition-colors duration-150"
                >
                    <span x-text="item.label"></span>
                    <span class="text-xs tabular-nums" :class="tab === item.key ? 'text-accent' : 'text-ink-muted'" x-text="item.count"></span>
                </button>
            </template>
        </x-chip-row>

        <div class="flex flex-col gap-3 md:flex-row md:items-center">
            <x-owner.search model="search" label="Cari pesanan" placeholder="Cari nomor atau nama pembeli" class="md:w-72" />
            <div class="flex flex-wrap items-center gap-3">
                <x-owner.segmented model="method" label="Cara ambil" :options="['' => 'Semua', 'delivery' => 'Kirim', 'pickup' => 'Ambil']" />
                <div class="min-w-40 flex-1 md:flex-none">
                    <x-owner.date-range />
                </div>
            </div>
        </div>

        <x-owner.card x-ref="list" class="scroll-mt-20 overflow-hidden">
            <div x-show="filtered.length > 0">
                <table class="hidden w-full text-sm md:table">
                    <thead class="bg-ink text-white">
                        <tr class="text-left text-xs">
                            <th scope="col" class="w-12 py-3 pl-5 pr-2 font-medium">
                                <x-owner.checkbox inverse label="Pilih semua pesanan di halaman ini" x-bind:checked="allPageSelected" x-effect="$el.indeterminate = somePageSelected" x-on:change="toggleAll()" />
                            </th>
                            <th scope="col" class="py-3 pr-4 font-medium">Pesanan</th>
                            <th scope="col" class="py-3 pr-4 font-medium" :aria-sort="ariaSort('created_at')">
                                <button type="button" @click="sortBy('created_at')" class="-ml-1 inline-flex min-h-8 items-center gap-1 rounded-md px-1 transition-colors hover:text-white/80">
                                    Dibuat <x-icon name="sort" class="h-3.5 w-3.5" x-bind:class="sortKey === 'created_at' ? 'opacity-100' : 'opacity-50'" />
                                </button>
                            </th>
                            <th scope="col" class="py-3 pr-4 font-medium">Cara ambil</th>
                            <th scope="col" class="py-3 pr-4 font-medium">Status</th>
                            <th scope="col" class="py-3 pr-5 text-right font-medium" :aria-sort="ariaSort('total')">
                                <button type="button" @click="sortBy('total')" class="-mr-1 inline-flex min-h-8 items-center gap-1 rounded-md px-1 transition-colors hover:text-white/80">
                                    Total <x-icon name="sort" class="h-3.5 w-3.5" x-bind:class="sortKey === 'total' ? 'opacity-100' : 'opacity-50'" />
                                </button>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="order in paged" :key="order.number">
                            <tr @click="openRow($event, order)" :class="selected.includes(order.number) ? 'bg-surface/70' : 'hover:bg-surface/50'" class="cursor-pointer border-t border-line transition-colors">
                                <td class="py-3 pl-5 pr-2">
                                    <x-owner.checkbox x-bind:aria-label="`Pilih ${order.number}`" x-bind:checked="selected.includes(order.number)" x-on:change="toggle(order.number)" />
                                </td>
                                <td class="py-3 pr-4">
                                    <a :href="detailUrl(order)" class="font-medium text-ink transition-colors hover:text-accent" x-text="order.buyer"></a>
                                    <p class="mt-0.5 text-xs text-ink-muted tabular-nums" x-text="order.number"></p>
                                </td>
                                <td class="py-3 pr-4 text-ink-muted">
                                    <span x-text="relative(order.created_at)" :title="dateTime(order.created_at)"></span>
                                </td>
                                <td class="py-3 pr-4 text-ink-muted" x-text="order.fulfillment === 'pickup' ? 'Ambil di toko' : 'Kirim'"></td>
                                <td class="py-3 pr-4">
                                    <span class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                        <span :class="statusBadge(order.status)" x-text="statusShort(order.status)"></span>
                                        <span x-show="isOverdue(order)" class="text-xs font-medium text-warning">Lewat tanggal ambil</span>
                                    </span>
                                </td>
                                <td class="py-3 pr-5 text-right font-medium tabular-nums text-ink" x-text="rupiah(order.total)"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>

                <ul class="md:hidden [&>li:first-of-type]:border-t-0">
                    <template x-for="order in paged" :key="order.number">
                        <li :class="selected.includes(order.number) && 'bg-surface/70'" class="flex items-start gap-3 border-t border-line px-4 py-3">
                            <span class="pt-0.5">
                                <x-owner.checkbox x-bind:aria-label="`Pilih ${order.number}`" x-bind:checked="selected.includes(order.number)" x-on:change="toggle(order.number)" />
                            </span>
                            <a :href="detailUrl(order)" class="min-w-0 flex-1">
                                <span class="flex items-baseline justify-between gap-3">
                                    <span class="truncate text-sm font-medium text-ink" x-text="order.buyer"></span>
                                    <span class="shrink-0 text-sm font-medium tabular-nums text-ink" x-text="rupiah(order.total)"></span>
                                </span>
                                <span class="mt-1.5 flex items-center justify-between gap-3">
                                    <span class="flex min-w-0 gap-x-3 text-xs text-ink-muted tabular-nums">
                                        <span class="shrink-0" x-text="relative(order.created_at)"></span>
                                        <span class="shrink-0" x-text="order.fulfillment === 'pickup' ? 'Ambil' : 'Kirim'"></span>
                                        <span class="truncate" x-text="order.number"></span>
                                    </span>
                                    <span :class="statusBadge(order.status)" x-text="statusShort(order.status)"></span>
                                </span>
                                <span x-show="isOverdue(order)" class="mt-1 block text-xs font-medium text-warning">Lewat tanggal ambil</span>
                            </a>
                        </li>
                    </template>
                </ul>

                <x-owner.pagination />
            </div>

            <div x-show="filtered.length === 0" x-cloak>
                <x-owner.empty icon="receipt" title="Tidak ada pesanan yang cocok" description="Coba ganti status, kata kunci, atau rentang tanggal.">
                    <button type="button" x-show="hasFilters" @click="clearFilters()" class="mt-4 min-h-11 rounded-full px-4 text-sm font-medium text-ink underline-offset-4 hover:underline">Hapus semua filter</button>
                </x-owner.empty>
            </div>
        </x-owner.card>
        <div
            x-show="selected.length > 0"
            x-cloak
            x-transition:enter="transition duration-200 ease-out-quint motion-reduce:transition-none"
            x-transition:enter-start="translate-y-4 opacity-0"
            x-transition:enter-end="translate-y-0 opacity-100"
            x-transition:leave="transition duration-150 ease-in motion-reduce:transition-none"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="translate-y-4 opacity-0"
            role="toolbar"
            aria-label="Aksi pesanan terpilih"
            class="fixed inset-x-4 bottom-24 z-40 flex items-center gap-1 rounded-full bg-ink p-1.5 pl-4 text-white shadow-overlay sm:inset-x-auto sm:bottom-6 sm:left-1/2 sm:-translate-x-1/2 lg:left-[calc(50%+7.5rem)]"
        >
            <span class="mr-1 shrink-0 text-sm font-medium tabular-nums" x-text="`${selected.length} dipilih`"></span>
            <span class="mx-1 h-5 w-px shrink-0 bg-white/20" aria-hidden="true"></span>
            <button type="button" @click="completeSelected()" :disabled="completableCount === 0" title="Tandai selesai" class="inline-flex min-h-10 items-center gap-2 rounded-full px-3 text-sm font-medium transition-colors duration-100 hover:bg-white/10 disabled:pointer-events-none disabled:opacity-40">
                <x-icon name="check" class="h-4 w-4" /><span class="sr-only sm:not-sr-only">Tandai selesai</span>
            </button>
            <button type="button" @click="markSelectedReady()" :disabled="readyableCount === 0" title="Siap diambil" class="inline-flex min-h-10 items-center gap-2 rounded-full px-3 text-sm font-medium transition-colors duration-100 hover:bg-white/10 disabled:pointer-events-none disabled:opacity-40">
                <x-icon name="bag" class="h-4 w-4" /><span class="sr-only sm:not-sr-only">Siap diambil</span>
            </button>
            <button type="button" @click="exportSelected()" title="Ekspor CSV" class="inline-flex min-h-10 items-center gap-2 rounded-full px-3 text-sm font-medium transition-colors duration-100 hover:bg-white/10">
                <x-icon name="download" class="h-4 w-4" /><span class="sr-only sm:not-sr-only">Ekspor CSV</span>
            </button>
            <button type="button" @click="selected = []" aria-label="Batal pilih" title="Batal pilih" class="ml-auto grid h-10 w-10 shrink-0 place-items-center rounded-full text-white/70 transition-colors duration-100 hover:bg-white/10 hover:text-white sm:ml-1">
                <x-icon name="x" class="h-4 w-4" />
            </button>
        </div>
    </div>
</x-layouts.owner>
