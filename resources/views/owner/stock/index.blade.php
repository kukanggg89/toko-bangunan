@php
    $iconButton = 'grid h-11 w-11 shrink-0 place-items-center rounded-full text-ink-muted transition-colors hover:bg-surface hover:text-ink lg:h-9 lg:w-9';
@endphp

<x-layouts.owner title="Stok">
    <x-slot:actions>
        <x-button size="sm" x-data x-on:click="$dispatch('open-incoming')">
            <x-icon name="plus" class="h-4 w-4" />
            <span>Barang masuk</span>
        </x-button>
    </x-slot:actions>

    <div x-data="stockPage(@js($variants), @js((object) $movements))" @open-incoming.window="openIncoming(null)" class="flex flex-col gap-4">
        <div class="flex flex-col gap-3 md:flex-row md:items-center">
            <x-owner.search model="search" label="Cari barang" placeholder="Cari nama barang atau kategori" class="md:w-72" />
            <x-owner.segmented model="filter" label="Filter stok" :options="['' => 'Semua', 'low' => 'Menipis', 'out' => 'Habis']" class="self-start" />
        </div>

        <x-owner.card x-ref="list" class="scroll-mt-20 overflow-hidden">

            <div x-show="filtered.length > 0">
                <table class="hidden w-full text-sm md:table">
                    <thead class="bg-ink text-white">
                        <tr class="text-left text-xs">
                            <th scope="col" class="py-3 pl-5 pr-4 font-medium">Barang</th>
                            <th scope="col" class="py-3 pr-4 text-right font-medium">Stok</th>
                            <th scope="col" class="py-3 pr-4 text-right font-medium">Minimum</th>
                            <th scope="col" class="hidden py-3 pr-4 font-medium lg:table-cell">Perkiraan habis</th>
                            <th scope="col" class="py-3 pr-5 text-right font-medium"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="variant in paged" :key="variant.id">
                            <tr @click="openRow($event, variant)" class="cursor-pointer border-t border-line transition-colors hover:bg-surface/50">
                                <td class="py-2.5 pl-5 pr-4">
                                    <p class="font-medium" :class="variant.sellable ? 'text-ink' : 'text-ink-muted'" x-text="variant.name"></p>
                                    <p class="mt-0.5 flex gap-x-3 text-xs text-ink-muted">
                                        <span x-text="variant.category"></span>
                                        <span x-show="!variant.sellable" class="font-medium">Tidak dijual</span>
                                    </p>
                                </td>
                                <td class="py-2.5 pr-4 text-right">
                                    <span class="inline-flex items-center justify-end gap-2">
                                        <span x-show="stockTag(variant)" :class="stockTag(variant)?.tone" class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium" x-text="stockTag(variant)?.label"></span>
                                        <span class="font-medium tabular-nums text-ink" x-text="`${variant.stock} ${variant.unit}`"></span>
                                    </span>
                                </td>
                                <td class="py-2.5 pr-4 text-right text-ink-muted tabular-nums" x-text="variant.min_stock"></td>
                                <td class="hidden py-2.5 pr-4 text-ink-muted tabular-nums lg:table-cell" x-text="daysLeft(variant)"></td>
                                <td class="py-2.5 pr-3">
                                    <div class="flex justify-end">
                                        <button type="button" @click="openIncoming(variant)" :aria-label="`Barang masuk ${variant.name}`" title="Barang masuk" class="{{ $iconButton }}"><x-icon name="plus" class="h-4 w-4" /></button>
                                        <button type="button" @click="openCorrection(variant)" :aria-label="`Koreksi stok ${variant.name}`" title="Koreksi stok" class="{{ $iconButton }}"><x-icon name="pencil" class="h-4 w-4" /></button>
                                        <button type="button" @click="openHistory(variant)" :aria-label="`Riwayat stok ${variant.name}`" title="Riwayat" class="{{ $iconButton }}"><x-icon name="history" class="h-4 w-4" /></button>
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>

                <ul class="md:hidden [&>li:first-of-type]:border-t-0">
                    <template x-for="variant in paged" :key="variant.id">
                        <li class="border-t border-line">
                            <button type="button" @click="openHistory(variant)" class="block w-full px-4 py-3 text-left">
                                <span class="flex items-baseline justify-between gap-3">
                                    <span class="truncate text-sm font-medium" :class="variant.sellable ? 'text-ink' : 'text-ink-muted'" x-text="variant.name"></span>
                                    <span class="shrink-0 text-sm font-medium tabular-nums text-ink" x-text="`${variant.stock} ${variant.unit}`"></span>
                                </span>
                                <span class="mt-1.5 flex items-center justify-between gap-3">
                                    <span class="flex min-w-0 gap-x-3 text-xs text-ink-muted tabular-nums">
                                        <span class="shrink-0" x-text="`Min ${variant.min_stock}`"></span>
                                        <span class="truncate" x-text="daysLeft(variant)"></span>
                                    </span>
                                    <span x-show="stockTag(variant)" :class="stockTag(variant)?.tone" class="inline-flex shrink-0 items-center rounded-full px-2 py-0.5 text-xs font-medium" x-text="stockTag(variant)?.label"></span>
                                </span>
                            </button>
                        </li>
                    </template>
                </ul>

                <x-owner.pagination />
            </div>

            <div x-show="filtered.length === 0" x-cloak>
                <x-owner.empty icon="stack" title="Tidak ada barang di filter ini" description="Coba kata kunci lain atau lihat semua barang.">
                    <button type="button" x-show="hasFilters" @click="clearFilters()" class="mt-4 min-h-11 rounded-full px-4 text-sm font-medium text-ink underline-offset-4 hover:underline">Lihat semua barang</button>
                </x-owner.empty>
            </div>
        </x-owner.card>

        <x-owner.dialog name="history" title="Riwayat stok" description-expr="target?.name ?? ''" meta-expr="target ? `Sisa ${target.stock} ${target.unit}` : ''" wide>
            <ol x-show="history.length > 0" class="-my-2 divide-y divide-line">
                <template x-for="(movement, index) in history" :key="index">
                    <li class="flex items-center justify-between gap-4 py-2.5">
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-ink" x-text="movement.type"></p>
                            <p class="mt-0.5 flex min-w-0 gap-x-3 text-xs text-ink-muted tabular-nums">
                                <span class="shrink-0" x-text="dateTime(movement.at)"></span>
                                <span class="truncate" x-text="movement.note"></span>
                            </p>
                        </div>
                        <span class="shrink-0 text-sm font-medium tabular-nums text-ink" x-text="signed(movement.quantity)"></span>
                    </li>
                </template>
            </ol>
            <p x-show="history.length === 0" class="py-6 text-center text-sm text-ink-muted">Belum ada perubahan stok.</p>
            <x-slot:footer>
                <x-button variant="outline" x-on:click="openCorrection(target)">Koreksi stok</x-button>
                <x-button x-on:click="openIncoming(target)">Barang masuk</x-button>
            </x-slot:footer>
        </x-owner.dialog>

        <x-owner.dialog name="incoming" title="Barang masuk" description="Stok bertambah sesuai jumlah yang datang.">
            <div class="space-y-4">
                <div>
                    <p class="mb-1.5 text-sm font-medium text-ink">Barang</p>
                    <div x-show="target" class="flex min-h-11 items-center justify-between gap-3 rounded-xl bg-surface px-3.5 py-2">
                        <span class="min-w-0">
                            <span class="block truncate text-sm font-medium text-ink" x-text="target?.name"></span>
                            <span class="block text-xs text-ink-muted tabular-nums" x-text="target ? `Stok sekarang ${target.stock} ${target.unit}` : ''"></span>
                        </span>
                        <button type="button" @click="target = null; $nextTick(() => $refs.picker.focus())" class="min-h-9 shrink-0 rounded-full px-3 text-xs font-medium text-ink-muted hover:bg-canvas hover:text-ink">Ganti</button>
                    </div>
                    <div x-show="!target">
                        <div class="relative">
                            <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-muted" />
                            <input x-ref="picker" type="search" x-model="picker" aria-label="Cari barang" :aria-invalid="Boolean(errors.target).toString()" autocomplete="off" class="form-control h-11 pl-10 pr-3.5" placeholder="Cari nama barang">
                        </div>
                        <ul class="mt-2 max-h-56 overflow-y-auto rounded-xl border border-line [scrollbar-gutter:stable]">
                            <template x-for="variant in pickerResults" :key="variant.id">
                                <li class="border-b border-line last:border-b-0">
                                    <button type="button" @click="pick(variant)" class="flex w-full items-center justify-between gap-3 px-3.5 py-2.5 text-left transition-colors hover:bg-surface">
                                        <span class="min-w-0 truncate text-sm text-ink" x-text="variant.name"></span>
                                        <span class="shrink-0 text-xs text-ink-muted tabular-nums" x-text="`${variant.stock} ${variant.unit}`"></span>
                                    </button>
                                </li>
                            </template>
                            <li x-show="pickerResults.length === 0" class="px-3.5 py-4 text-center text-sm text-ink-muted">Barang tidak ditemukan.</li>
                        </ul>
                        <p x-show="errors.target" x-text="errors.target" class="error-text mt-1.5"></p>
                    </div>
                </div>
                <x-owner.field label="Jumlah masuk" for="incoming-quantity" error="errors.quantity">
                    <div class="relative">
                        <input id="incoming-quantity" type="text" inputmode="numeric" x-model="quantity" @input="delete errors.quantity" @keydown.enter.prevent="submitIncoming()" :aria-invalid="Boolean(errors.quantity).toString()" aria-describedby="incoming-quantity-error" class="form-control h-11 px-3.5 pr-20 tabular-nums" placeholder="0">
                        <span class="pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-sm text-ink-muted" x-text="target?.unit ?? ''"></span>
                    </div>
                </x-owner.field>
                <x-owner.field label="Catatan" for="incoming-note" optional>
                    <input id="incoming-note" type="text" x-model="note" maxlength="120" class="form-control h-11 px-3.5" placeholder="Misal: kiriman supplier, no. surat jalan">
                </x-owner.field>
            </div>
            <x-slot:footer>
                <x-button variant="outline" x-on:click="closeDialog()">Batal</x-button>
                <x-button x-on:click="submitIncoming()">Tambah stok</x-button>
            </x-slot:footer>
        </x-owner.dialog>

        <x-owner.dialog name="correction" title="Koreksi stok" description-expr="target?.name ?? ''" meta-expr="target ? `Tercatat ${target.stock} ${target.unit}` : ''">
            <div class="space-y-4">
                <x-owner.field label="Jumlah hasil hitung di gudang" for="correction-counted" error="errors.counted">
                    <div class="relative">
                        <input id="correction-counted" type="text" inputmode="numeric" x-model="counted" @input="delete errors.counted" :aria-invalid="Boolean(errors.counted).toString()" aria-describedby="correction-counted-error" class="form-control h-11 px-3.5 pr-20 tabular-nums">
                        <span class="pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-sm text-ink-muted" x-text="target?.unit ?? ''"></span>
                    </div>
                </x-owner.field>
                <p x-show="difference !== 0" class="rounded-xl bg-surface px-3.5 py-2.5 text-sm text-ink tabular-nums" x-text="`Stok ${difference > 0 ? 'bertambah' : 'berkurang'} ${Math.abs(difference)} ${target?.unit ?? ''}.`"></p>
                <x-owner.field label="Alasan" for="correction-reason" error="errors.reason">
                    <textarea id="correction-reason" x-model="reason" @input="delete errors.reason" rows="2" maxlength="200" :aria-invalid="Boolean(errors.reason).toString()" aria-describedby="correction-reason-error" class="form-control p-3.5" placeholder="Misal: 2 sak rusak kena air"></textarea>
                </x-owner.field>
            </div>
            <x-slot:footer>
                <x-button variant="outline" x-on:click="closeDialog()">Batal</x-button>
                <x-button x-on:click="submitCorrection()">Simpan koreksi</x-button>
            </x-slot:footer>
        </x-owner.dialog>
    </div>
</x-layouts.owner>
