<x-layouts.owner title="Pembeli">
    <div x-data="buyerList(@js($buyers), @js(url('/owner/pembeli')))" class="flex flex-col gap-4">
        <div class="flex flex-col gap-3 md:flex-row md:items-center">
            <x-owner.search model="search" label="Cari pembeli" placeholder="Cari nama, email, atau nomor HP" class="md:w-72" />
            <x-owner.segmented model="status" label="Status akun" :options="['' => 'Semua', 'active' => 'Aktif', 'inactive' => 'Nonaktif']" class="self-start" />
        </div>

        <x-owner.card x-ref="list" class="scroll-mt-20 overflow-hidden">

            <div x-show="filtered.length > 0">
                <table class="hidden w-full text-sm md:table">
                    <thead class="bg-ink text-white">
                        <tr class="text-left text-xs">
                            <th scope="col" class="py-3 pl-5 pr-4 font-medium">Nama</th>
                            <th scope="col" class="py-3 pr-4 font-medium">No. HP</th>
                            <th scope="col" class="py-3 pr-4 text-right font-medium">Pesanan</th>
                            <th scope="col" class="hidden py-3 pr-4 font-medium lg:table-cell">Pesan terakhir</th>
                            <th scope="col" class="py-3 pr-5 text-right font-medium">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="buyer in paged" :key="buyer.id">
                            <tr @click="openRow($event, buyer)" class="cursor-pointer border-t border-line transition-colors hover:bg-surface/50">
                                <td class="py-3 pl-5 pr-4">
                                    <a :href="detailUrl(buyer)" class="font-medium text-ink transition-colors hover:text-accent" x-text="buyer.name"></a>
                                    <p class="mt-0.5 text-xs text-ink-muted" x-text="buyer.email"></p>
                                </td>
                                <td class="py-3 pr-4 text-ink-muted tabular-nums" x-text="buyer.phone"></td>
                                <td class="py-3 pr-4 text-right tabular-nums">
                                    <span class="text-ink" x-text="buyer.orders"></span>
                                    <p x-show="buyer.running_orders > 0" class="mt-0.5 text-xs text-ink-muted" x-text="`${buyer.running_orders} berjalan`"></p>
                                </td>
                                <td class="hidden py-3 pr-4 text-ink-muted lg:table-cell" x-text="buyer.last_order_at ? relative(buyer.last_order_at) : 'Belum pernah'"></td>
                                <td class="py-3 pr-5 text-right">
                                    <span :class="buyer.is_active ? 'bg-success-soft text-success' : 'bg-surface text-ink-muted'" class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium" x-text="buyer.is_active ? 'Aktif' : 'Nonaktif'"></span>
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
                                    <span :class="buyer.is_active ? 'bg-success-soft text-success' : 'bg-surface text-ink-muted'" class="inline-flex shrink-0 items-center rounded-full px-2.5 py-0.5 text-xs font-medium" x-text="buyer.is_active ? 'Aktif' : 'Nonaktif'"></span>
                                </span>
                                <span class="mt-1 flex items-baseline justify-between gap-3 text-xs text-ink-muted tabular-nums">
                                    <span class="truncate" x-text="buyer.phone"></span>
                                    <span class="shrink-0" x-text="`${buyer.orders} pesanan`"></span>
                                </span>
                            </a>
                        </li>
                    </template>
                </ul>

                <x-owner.pagination />
            </div>

            <div x-show="filtered.length === 0" x-cloak>
                <x-owner.empty icon="users" title="Pembeli tidak ditemukan" description="Coba cari pakai nomor HP yang terdaftar.">
                    <button type="button" x-show="hasFilters" @click="clearFilters()" class="mt-4 min-h-11 rounded-full px-4 text-sm font-medium text-ink underline-offset-4 hover:underline">Hapus semua filter</button>
                </x-owner.empty>
            </div>
        </x-owner.card>
    </div>
</x-layouts.owner>
