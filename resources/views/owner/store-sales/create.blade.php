@php
    $stepButton = 'grid h-9 w-9 place-items-center rounded-full text-ink-muted transition-colors hover:bg-surface hover:text-ink disabled:pointer-events-none disabled:opacity-30';
@endphp

<x-layouts.owner title="Catat penjualan" :back="['href' => route('owner.store-sales.index'), 'label' => 'Penjualan Toko']">
    <div x-data="storeSaleForm(@js($variants), @js($nextNumber), @js(route('owner.store-sales.store')))" class="mx-auto grid w-full max-w-6xl gap-6 lg:grid-cols-[minmax(0,1fr)_22rem] lg:items-start">
        <x-card.sheet class="overflow-hidden">
            <x-card.header title="Pilih barang" />
            <div class="px-4 pb-3 sm:px-5">
                <x-form.search id="sale-search" label="Cari barang" model="query" input-ref="search" variant="filled" placeholder="Cari nama barang atau merek" x-init="window.matchMedia('(min-width: 64rem)').matches && $nextTick(() => $refs.search.focus())" />
            </div>
            <ul class="max-h-[34rem] divide-y divide-line overflow-y-auto px-4 pb-2 [scrollbar-gutter:stable] sm:px-5">
                <template x-for="variant in results" :key="variant.id">
                    <li>
                        <button type="button" @click="add(variant)" :disabled="variant.stock === 0" class="-mx-2 flex w-[calc(100%+1rem)] items-center gap-4 rounded-xl px-2 py-3 text-left hover:bg-surface disabled:pointer-events-none disabled:opacity-50">
                            <x-media.thumbnail src-expr="variant.image" size="md" />
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-sm font-medium text-ink" x-text="variant.name"></span>
                                <span class="mt-0.5 flex gap-x-3 text-xs text-ink-muted tabular-nums">
                                    <span x-text="`${rupiah(variant.price)} / ${variant.unit}`"></span>
                                    <span :class="variant.stock === 0 && 'font-medium text-danger'" x-text="variant.stock === 0 ? 'Stok habis' : `Stok ${variant.stock}`"></span>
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
                    <x-feedback.empty-state icon="search" title="Barang tidak ditemukan" />
                </li>
            </ul>
        </x-card.sheet>

        <x-card.sheet class="lg:sticky lg:top-20">
            <x-card.header title="Nota">
                <span class="text-xs text-ink-muted tabular-nums" x-text="nextNumber"></span>
            </x-card.header>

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
                <x-feedback.empty-state x-show="lines.length === 0" icon="receipt" title="Belum ada barang" class="py-8">
                    <p x-show="errors.lines" x-text="errors.lines" class="error-text mt-2"></p>
                </x-feedback.empty-state>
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
                    <x-form.field label="No. HP" for="sale-phone" error-expr="errors.phone" optional>
                        <input id="sale-phone" type="tel" inputmode="tel" x-model="buyerPhone" @input="delete errors.phone" :aria-invalid="Boolean(errors.phone)" aria-describedby="sale-phone-error" maxlength="16" autocomplete="off" class="form-control h-11 px-3.5" placeholder="08xx">
                    </x-form.field>
                </div>
                <x-form.field label="Catatan" for="sale-note" optional>
                    <textarea id="sale-note" x-model="note" rows="2" maxlength="200" class="form-control p-3.5" placeholder="Misal: diambil sore"></textarea>
                </x-form.field>
            </div>

            <div class="px-4 pb-4 sm:px-5 sm:pb-5">
                <div class="flex items-baseline justify-between gap-3 rounded-2xl bg-surface p-4">
                    <span class="text-sm font-medium text-ink" x-text="`Total ${itemCount} barang`"></span>
                    <span class="font-display text-xl font-semibold tabular-nums text-ink" x-text="rupiah(total)"></span>
                </div>
                <p x-show="errors.stock" x-text="errors.stock" class="error-text mt-2"></p>
                <x-button x-on:click="save()" x-bind:disabled="saving" size="lg" class="mt-4 w-full disabled:opacity-60">
                    <span x-text="saving ? 'Menyimpan...' : 'Simpan nota'"></span>
                </x-button>
            </div>
        </x-card.sheet>

        <x-dialog.named name="saved" title="Nota tersimpan" description-expr="saved?.number ?? ''" meta-expr="saved ? methodLabel(saved.method) : ''">
            <div class="flex flex-col items-center py-2 text-center">
                <span class="grid h-12 w-12 place-items-center rounded-full bg-success-soft text-success">
                    <x-icon name="check" class="h-6 w-6" />
                </span>
                <p class="mt-4 font-display text-2xl font-semibold tabular-nums text-ink" x-text="saved ? rupiah(saved.total) : ''"></p>
                <p class="mt-1 text-sm text-ink-muted" x-text="saved ? `${saved.items} barang` : ''"></p>
            </div>
            <x-slot:footer>
                <x-button variant="outline" :href="route('owner.store-sales.index')">Lihat daftar nota</x-button>
                <x-button x-on:click="startNew()">Catat nota baru</x-button>
            </x-slot:footer>
        </x-dialog.named>
    </div>
</x-layouts.owner>
