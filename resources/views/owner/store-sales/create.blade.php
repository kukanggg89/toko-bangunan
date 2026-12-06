@php
    $stepButton = 'grid h-9 w-9 place-items-center rounded-full text-ink-muted transition-colors hover:bg-surface hover:text-ink disabled:pointer-events-none disabled:opacity-30';
@endphp

<x-layouts.owner title="Catat penjualan" :back="['href' => route('owner.store-sales.index'), 'label' => 'Penjualan Toko']">
    <div x-data="storeSaleForm(@js($variants), @js($nextNumber))" class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_24rem] lg:items-start">
        <x-owner.card class="overflow-hidden">
            <x-owner.card-header title="Pilih barang" />
            <div class="border-t border-line px-4 py-4 sm:px-5">
                <label for="sale-search" class="sr-only">Cari barang</label>
                <div class="relative">
                    <x-icon name="search" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-muted" />
                    <input id="sale-search" x-ref="search" x-init="window.matchMedia('(min-width: 64rem)').matches && $el.focus()" type="search" x-model="query" autocomplete="off" placeholder="Cari nama barang atau merek" class="h-11 w-full rounded-full border border-ink/20 bg-canvas pl-10 pr-4 text-sm text-ink placeholder:text-ink-muted transition-colors hover:border-ink/40 focus:border-ink focus:outline-none">
                </div>
            </div>
            <ul class="max-h-[28rem] overflow-y-auto border-t border-line [scrollbar-gutter:stable]">
                <template x-for="variant in results" :key="variant.id">
                    <li class="border-b border-line last:border-b-0">
                        <button type="button" @click="add(variant)" :disabled="variant.stock === 0" class="flex w-full items-center gap-3 px-4 py-3 text-left transition-colors hover:bg-surface/60 disabled:pointer-events-none disabled:opacity-50 sm:px-5">
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-sm font-medium text-ink" x-text="variant.name"></span>
                                <span class="mt-0.5 flex gap-x-3 text-xs text-ink-muted tabular-nums">
                                    <span x-text="`${rupiah(variant.price)} / ${variant.unit}`"></span>
                                    <span x-text="variant.stock === 0 ? 'Stok habis' : `Stok ${variant.stock}`"></span>
                                </span>
                            </span>
                            <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full transition-colors" :class="inCart(variant) ? 'bg-ink text-white' : 'bg-surface text-ink-muted'">
                                <x-icon name="plus" class="h-4 w-4" x-show="!inCart(variant)" />
                                <x-icon name="check" class="h-4 w-4" x-show="inCart(variant)" />
                            </span>
                        </button>
                    </li>
                </template>
                <li x-show="results.length === 0">
                    <x-owner.empty icon="search" title="Barang tidak ditemukan" description="Coba kata kunci lain, misalnya nama merek." />
                </li>
            </ul>
        </x-owner.card>

        <x-owner.card class="lg:sticky lg:top-20">
            <div class="flex min-h-14 items-center justify-between gap-3 px-4 py-2 sm:px-5">
                <h2 class="font-display text-md font-medium text-ink">Nota</h2>
                <span class="text-xs text-ink-muted tabular-nums" x-text="nextNumber"></span>
            </div>

            <div class="border-t border-line">
                <ul x-show="lines.length > 0" class="divide-y divide-line">
                    <template x-for="line in lines" :key="line.id">
                        <li class="px-4 py-3 sm:px-5">
                            <div class="flex items-start justify-between gap-3">
                                <p class="min-w-0 text-sm font-medium text-ink" x-text="line.name"></p>
                                <button type="button" @click="remove(line)" :aria-label="`Hapus ${line.name}`" class="-mr-2 -mt-1.5 grid h-9 w-9 shrink-0 place-items-center rounded-full text-ink-muted hover:bg-surface hover:text-danger">
                                    <x-icon name="x" class="h-4 w-4" />
                                </button>
                            </div>
                            <div class="mt-1 flex items-center justify-between gap-3">
                                <div class="flex items-center rounded-full border border-ink/15">
                                    <button type="button" @click="line.quantity = Math.max(1, line.quantity - 1)" :disabled="line.quantity <= 1" aria-label="Kurangi" class="{{ $stepButton }}"><x-icon name="minus" class="h-4 w-4" /></button>
                                    <input type="text" inputmode="numeric" :value="line.quantity" @change="setQuantity(line, $event.target.value); $event.target.value = line.quantity" :aria-label="`Jumlah ${line.name}`" class="w-10 bg-transparent text-center text-sm font-medium tabular-nums text-ink focus:outline-none">
                                    <button type="button" @click="line.quantity++" :disabled="line.quantity >= line.stock" aria-label="Tambah" class="{{ $stepButton }}"><x-icon name="plus" class="h-4 w-4" /></button>
                                </div>
                                <p class="text-sm font-medium tabular-nums text-ink" x-text="rupiah(line.price * line.quantity)"></p>
                            </div>
                            <p class="mt-1 text-xs tabular-nums" :class="line.quantity > line.stock ? 'font-medium text-danger' : 'text-ink-muted'" x-text="line.quantity > line.stock ? `Melebihi stok, sisa ${line.stock} ${line.unit}` : `${rupiah(line.price)} / ${line.unit}`"></p>
                        </li>
                    </template>
                </ul>
                <div x-show="lines.length === 0" class="px-4 py-8 text-center sm:px-5">
                    <p class="text-sm text-ink-muted">Pilih barang dari daftar untuk mulai mencatat.</p>
                    <p x-show="errors.lines" x-text="errors.lines" class="error-text mt-1.5"></p>
                </div>
            </div>

            <div class="space-y-4 border-t border-line px-4 py-4 sm:px-5">
                <div>
                    <p class="text-sm font-medium text-ink">Metode bayar</p>
                    <div class="mt-2 grid grid-cols-2 rounded-xl bg-ink/[0.05] p-1" role="group" aria-label="Metode bayar" x-slide-pill.dark>
                        @foreach (['cash' => 'Tunai', 'transfer' => 'Transfer/QRIS'] as $value => $label)
                            <button type="button" @click="method = @js($value)" :aria-pressed="(method === @js($value)).toString()" :class="method === @js($value) ? 'text-white' : 'text-ink-muted hover:text-ink'" class="min-h-10 rounded-lg px-3 text-sm font-medium transition-colors duration-150">{{ $label }}</button>
                        @endforeach
                    </div>
                </div>
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-1">
                    <x-form.field label="Nama pembeli" for="sale-buyer" optional>
                        <input id="sale-buyer" type="text" x-model="buyerName" maxlength="80" autocomplete="off" class="form-control h-11 px-3.5" placeholder="Pembeli umum">
                    </x-form.field>
                    <div>
                        <label for="sale-phone" class="mb-1.5 block text-sm font-medium text-ink">No. HP <span class="font-normal text-ink-muted">(opsional)</span></label>
                        <input id="sale-phone" type="tel" inputmode="tel" x-model="buyerPhone" @input="delete errors.phone" :aria-invalid="Boolean(errors.phone)" aria-describedby="sale-phone-error" maxlength="16" autocomplete="off" class="form-control h-11 px-3.5" placeholder="08xx">
                        <p id="sale-phone-error" x-show="errors.phone" x-text="errors.phone" class="error-text mt-1.5"></p>
                    </div>
                </div>
                <div>
                    <label for="sale-note" class="mb-1.5 block text-sm font-medium text-ink">Catatan <span class="font-normal text-ink-muted">(opsional)</span></label>
                    <textarea id="sale-note" x-model="note" rows="2" maxlength="200" class="form-control p-3.5" placeholder="Misal: diambil sore"></textarea>
                </div>
            </div>

            <div class="border-t border-line px-4 py-4 sm:px-5">
                <div class="flex items-baseline justify-between gap-3">
                    <span class="text-sm text-ink-muted" x-text="`Total ${itemCount} barang`"></span>
                    <span class="font-display text-xl font-semibold tabular-nums text-ink" x-text="rupiah(total)"></span>
                </div>
                <p x-show="errors.stock" x-text="errors.stock" class="error-text mt-2"></p>
                <x-button x-on:click="save()" x-bind:disabled="saving" size="lg" class="mt-4 w-full disabled:opacity-60">
                    <span x-text="saving ? 'Menyimpan...' : 'Simpan nota'"></span>
                </x-button>
            </div>
        </x-owner.card>

        <x-owner.dialog name="saved" title="Nota tersimpan" description-expr="saved?.number ?? ''" meta-expr="saved ? methodLabel(saved.method) : ''">
            <div class="flex flex-col items-center py-2 text-center">
                <span class="grid h-12 w-12 place-items-center rounded-full bg-success-soft text-success">
                    <x-icon name="check" class="h-6 w-6" />
                </span>
                <p class="mt-4 font-display text-2xl font-semibold tabular-nums text-ink" x-text="saved ? rupiah(saved.total) : ''"></p>
                <p class="mt-1 text-sm text-ink-muted" x-text="saved ? `${saved.items} barang, stok sudah dipotong.` : ''"></p>
            </div>
            <x-slot:footer>
                <x-button variant="outline" :href="route('owner.store-sales.index')">Lihat daftar nota</x-button>
                <x-button x-on:click="startNew()">Catat nota baru</x-button>
            </x-slot:footer>
        </x-owner.dialog>
    </div>
</x-layouts.owner>
