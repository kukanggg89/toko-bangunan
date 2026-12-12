<x-layouts.owner title="Pembeli">
    <div x-data="buyerList(@js($buyers), @js(url('/owner/pembeli')))" class="flex flex-col gap-4">
        <x-table.toolbar search="search" label="Cari pembeli" placeholder="Cari nama, email, atau nomor HP">
            <x-form.dropdown model="status" filter="Status akun" :options="['' => 'Semua', 'active' => 'Aktif', 'inactive' => 'Nonaktif']" />
        </x-table.toolbar>

        <x-card.sheet x-ref="list" class="scroll-mt-20 overflow-hidden">

            <div x-show="filtered.length > 0">
                <table class="data-table hidden md:table">
                    <x-table.head>
                        <th scope="col" class="pl-5 pr-4">Nama</th>
                        <th scope="col" class="col-wide hidden pr-4 xl:table-cell">Email</th>
                        <th scope="col" class="col-text pr-4">No. HP</th>
                        <th scope="col" class="col-date hidden pr-4 xl:table-cell">Pesan terakhir</th>
                        <th scope="col" class="col-money pr-4 text-right">Pesanan</th>
                        <th scope="col" class="col-status pr-5 text-right">Status</th>
                    </x-table.head>
                    <tbody>
                        <template x-for="buyer in paged" :key="buyer.id">
                            <tr @click="openRow($event, buyer)">
                                <td class="pl-5 pr-4">
                                    <a :href="detailUrl(buyer)" class="font-medium text-accent underline-offset-4 hover:underline" x-text="buyer.name" :title="buyer.name"></a>
                                </td>
                                <td class="hidden pr-4 text-ink-muted xl:table-cell" x-text="buyer.email"></td>
                                <td class="pr-4 text-ink-muted tabular-nums" x-text="buyer.phone"></td>
                                <td class="hidden pr-4 text-ink-muted tabular-nums xl:table-cell" x-text="buyer.last_order_at ? dateTime(buyer.last_order_at) : 'Belum pernah'"></td>
                                <td class="pr-4 text-right tabular-nums">
                                    <span x-show="buyer.running_orders > 0" class="mr-2 text-xs text-ink-muted" x-text="`${buyer.running_orders} berjalan`"></span>
                                    <span class="text-ink-muted" x-text="buyer.orders"></span>
                                </td>
                                <td class="pr-5 text-right">
                                    <span :data-tone="buyer.is_active ? 'done' : 'idle'" class="status-badge" x-text="buyer.is_active ? 'Aktif' : 'Nonaktif'"></span>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>

                <ul class="md:hidden [&>li:first-of-type]:border-t-0">
                    <template x-for="buyer in paged" :key="buyer.id">
                        <li class="border-t border-line">
                            <a :href="detailUrl(buyer)" class="block px-4 py-3">
                                <span class="flex items-center justify-between gap-3">
                                    <span class="truncate text-sm font-medium text-ink" x-text="buyer.name"></span>
                                    <span :data-tone="buyer.is_active ? 'done' : 'idle'" class="status-badge" x-text="buyer.is_active ? 'Aktif' : 'Nonaktif'"></span>
                                </span>
                                <span class="mt-1 flex items-baseline justify-between gap-3 text-xs text-ink-muted tabular-nums">
                                    <span class="truncate" x-text="buyer.phone"></span>
                                    <span class="shrink-0" x-text="`${buyer.orders} pesanan`"></span>
                                </span>
                            </a>
                        </li>
                    </template>
                </ul>

            </div>

            <div x-show="filtered.length === 0" x-cloak>
                <x-feedback.empty-state icon="users" title="Pembeli tidak ditemukan" description="Coba cari pakai nomor HP yang terdaftar.">
                    <x-button variant="soft" x-show="hasFilters" x-on:click="clearFilters()" class="mt-5">Hapus semua filter</x-button>
                </x-feedback.empty-state>
            </div>
        </x-card.sheet>

        <x-navigation.pagination />
    </div>
</x-layouts.owner>
