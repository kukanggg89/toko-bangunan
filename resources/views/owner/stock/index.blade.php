@php
    $summarize = function (array $product): array {
        $variants = collect($product['variants']);
        $out = $variants->filter(fn (array $variant): bool => $variant['stock'] <= 0)->count();
        $low = $variants->filter(fn (array $variant): bool => $variant['stock'] > 0 && $variant['stock'] <= $variant['min_stock'])->count();
        $single = $variants->count() === 1;
        $tag = match (true) {
            $out > 0 => ['label' => $single ? 'Habis' : $out.' habis', 'tone' => 'cancel', 'icon' => null],
            $low > 0 => ['label' => $single ? 'Menipis' : $low.' menipis', 'tone' => 'pending', 'icon' => 'alert'],
            default => ['label' => 'Aman', 'tone' => 'done', 'icon' => null],
        };
        $days = $variants->pluck('days_left')->filter(fn (?int $days): bool => $days !== null);
        $mins = $variants->pluck('min_stock');

        return [
            'name' => $single ? $variants->first()['name'] : $product['name'],
            'count' => $variants->count(),
            'sellable' => $single ? $variants->first()['sellable'] : $product['sellable'],
            'tag' => $tag,
            'stock' => $variants->pluck('unit')->unique()->count() === 1 ? $variants->sum('stock').' '.$variants->first()['unit'] : '',
            'min' => $mins->min() === $mins->max() ? (string) $mins->min() : $mins->min().'-'.$mins->max(),
            'days' => $days->isEmpty() ? 'Belum terjual' : '± '.$days->min().' hari',
        ];
    };
@endphp

<x-layouts.owner title="Stok">
    <x-slot:actions>
        <x-button size="sm" x-data x-on:click="$dispatch('open-incoming')">
            <x-icon name="plus" class="h-4 w-4" />
            <span>Barang masuk</span>
        </x-button>
    </x-slot:actions>

    <div x-data="stockPage(@js((object) $filters), @js($products->items()), @js((object) $movements), @js($pickerVariants), @js(['in' => route('owner.stock.in'), 'adjust' => route('owner.stock.adjust')]))" @open-incoming.window="openIncoming(null)" class="flex flex-col gap-4">
        <x-table.toolbar search="search" label="Cari barang" placeholder="Cari nama barang atau kategori" @keydown.enter.prevent="search = $event.target.value; navigate()" @search="navigate()">
            <x-form.dropdown model="filter" filter="Stok" :options="['' => 'Semua', 'low' => 'Menipis', 'out' => 'Habis']" />
        </x-table.toolbar>

        <x-card.sheet x-ref="list" class="scroll-mt-20 overflow-hidden">
            @if ($products->isNotEmpty())
                <table class="data-table hidden md:table">
                    <x-table.head>
                        <th scope="col" class="pl-5 pr-4">Barang</th>
                        <th scope="col" class="col-count hidden pr-4 xl:table-cell">Kategori</th>
                        <th scope="col" class="col-status pr-4">Status</th>
                        <th scope="col" class="col-money pr-4 text-right">Stok</th>
                        <th scope="col" class="col-count pr-4 text-right">Minimum</th>
                        <th scope="col" class="col-method hidden pr-4 text-right xl:table-cell">Perkiraan habis</th>
                        <th scope="col" class="col-actions pr-5 text-right"><span class="sr-only">Aksi</span></th>
                    </x-table.head>
                    <tbody>
                        @foreach ($products as $product)
                            @php $row = $summarize($product); @endphp
                            <tr @click="$event.target.closest('button') || act({{ $product['id'] }}, 'history')">
                                <td class="pl-5 pr-4">
                                    <div class="flex min-w-0 items-center gap-3">
                                        <x-media.thumbnail :src="$product['image']" size="sm" />
                                        <span @class(['font-medium whitespace-normal break-words', 'text-accent' => $row['sellable'], 'text-ink-muted' => ! $row['sellable']]) title="{{ $row['name'] }}">{{ $row['name'] }}</span>
                                        @if ($row['count'] > 1)
                                            <span class="shrink-0 text-xs text-ink-muted tabular-nums">{{ $row['count'] }} varian</span>
                                        @elseif (! $row['sellable'])
                                            <span class="shrink-0 text-xs font-medium text-ink-muted">Tidak dijual</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="hidden pr-4 text-ink-muted xl:table-cell">{{ $product['category'] }}</td>
                                <td class="pr-4"><span data-tone="{{ $row['tag']['tone'] }}" @if ($row['tag']['icon']) data-icon="{{ $row['tag']['icon'] }}" @endif x-bind:data-tone="groupTag({{ $product['id'] }}).tone" x-bind:data-icon="groupTag({{ $product['id'] }}).icon" x-text="groupTag({{ $product['id'] }}).label" class="status-badge">{{ $row['tag']['label'] }}</span></td>
                                <td class="pr-4 text-right tabular-nums text-ink-muted" x-text="groupStock({{ $product['id'] }})">{{ $row['stock'] }}</td>
                                <td class="pr-4 text-right text-ink-muted tabular-nums">{{ $row['min'] }}</td>
                                <td class="hidden pr-4 text-right text-ink-muted tabular-nums xl:table-cell">{{ $row['days'] }}</td>
                                <td class="pr-3">
                                    <div class="flex justify-end">
                                        <button type="button" @click="act({{ $product['id'] }}, 'incoming')" aria-label="Barang masuk {{ $row['name'] }}" title="Barang masuk" class="row-action"><x-icon name="plus" class="h-4 w-4" /></button>
                                        <button type="button" @click="act({{ $product['id'] }}, 'correction')" aria-label="Koreksi stok {{ $row['name'] }}" title="Koreksi stok" class="row-action"><x-icon name="pencil" class="h-4 w-4" /></button>
                                        <button type="button" @click="act({{ $product['id'] }}, 'history')" aria-label="Riwayat stok {{ $row['name'] }}" title="Riwayat" class="row-action"><x-icon name="history" class="h-4 w-4" /></button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <ul class="md:hidden [&>li:first-of-type]:border-t-0">
                    @foreach ($products as $product)
                        @php $row = $summarize($product); @endphp
                        <li class="border-t border-line">
                            <button type="button" @click="act({{ $product['id'] }}, 'history')" class="flex w-full items-center gap-3 px-4 py-3 text-left">
                                <x-media.thumbnail :src="$product['image']" size="md" />
                                <span class="min-w-0 flex-1">
                                    <span class="flex items-baseline justify-between gap-3">
                                        <span @class(['text-sm font-medium break-words', 'text-ink' => $row['sellable'], 'text-ink-muted' => ! $row['sellable']])>{{ $row['name'] }}</span>
                                        <span class="shrink-0 text-sm font-medium tabular-nums text-ink" x-text="groupStock({{ $product['id'] }})">{{ $row['stock'] }}</span>
                                    </span>
                                    <span class="mt-1.5 flex items-center justify-between gap-3">
                                        <span class="flex min-w-0 gap-x-3 text-xs text-ink-muted tabular-nums">
                                            <span class="shrink-0">{{ $row['count'] > 1 ? $row['count'].' varian' : 'Min '.$row['min'] }}</span>
                                            <span class="truncate">{{ $row['days'] }}</span>
                                        </span>
                                        <span data-tone="{{ $row['tag']['tone'] }}" @if ($row['tag']['icon']) data-icon="{{ $row['tag']['icon'] }}" @endif x-bind:data-tone="groupTag({{ $product['id'] }}).tone" x-bind:data-icon="groupTag({{ $product['id'] }}).icon" x-text="groupTag({{ $product['id'] }}).label" class="status-badge">{{ $row['tag']['label'] }}</span>
                                    </span>
                                </span>
                            </button>
                        </li>
                    @endforeach
                </ul>
            @else
                <x-feedback.empty-state icon="stack" title="Tidak ada barang di filter ini" description="Coba kata kunci atau filter lain.">
                    <x-button variant="outline" x-show="hasFilters" x-on:click="clearFilters()" class="mt-5">Hapus semua filter</x-button>
                </x-feedback.empty-state>
            @endif
        </x-card.sheet>

        <x-navigation.pagination :paginator="$products" noun="produk" />

        <x-dialog.named name="variants" title="Pilih varian" description-expr="chooserProduct?.name ?? ''">
            <div class="relative">
                <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-muted" />
                <input type="search" x-model="variantSearch" aria-label="Cari varian" autocomplete="off" class="form-control h-11 pl-10 pr-3.5" placeholder="Cari varian">
            </div>
            <ul class="mt-2 max-h-80 overflow-y-auto rounded-xl border border-line [scrollbar-gutter:stable]">
                <template x-for="variant in chooserVariants" :key="variant.id">
                    <li class="border-b border-line last:border-b-0">
                        <button type="button" @click="choose(variant)" class="flex w-full items-center justify-between gap-3 px-3.5 py-2.5 text-left transition-colors hover:bg-surface">
                            <span class="min-w-0">
                                <span class="block truncate text-sm" :class="variant.sellable ? 'text-ink' : 'text-ink-muted'" x-text="variant.label"></span>
                                <span class="block text-xs text-ink-muted tabular-nums" x-text="`${variant.stock} ${variant.unit}`"></span>
                            </span>
                            <span x-bind:data-tone="stockTag(variant.id).tone" x-bind:data-icon="stockTag(variant.id).icon" x-text="stockTag(variant.id).label" class="status-badge shrink-0"></span>
                        </button>
                    </li>
                </template>
                <li x-show="chooserVariants.length === 0" class="px-3.5 py-4 text-center text-sm text-ink-muted">Varian tidak ditemukan</li>
            </ul>
        </x-dialog.named>

        <x-dialog.named name="history" title="Riwayat stok" description-expr="target?.name ?? ''" meta-expr="target ? `Sisa ${target.stock} ${target.unit}` : ''" wide>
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
            <x-feedback.empty-state x-show="history.length === 0" icon="history" title="Belum ada perubahan stok" class="py-8" />
            <x-slot:footer>
                <x-button variant="outline" x-on:click="openCorrection(target)">Koreksi stok</x-button>
                <x-button x-on:click="openIncoming(target)">Barang masuk</x-button>
            </x-slot:footer>
        </x-dialog.named>

        <x-dialog.named name="incoming" title="Barang masuk">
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
                            <li x-show="pickerResults.length === 0" class="px-3.5 py-4 text-center text-sm text-ink-muted">Barang tidak ditemukan</li>
                        </ul>
                        <p x-show="errors.target" x-text="errors.target" class="error-text mt-1.5"></p>
                    </div>
                </div>
                <x-form.field label="Jumlah masuk" for="incoming-quantity" error-expr="errors.quantity">
                    <div class="relative">
                        <input id="incoming-quantity" type="text" inputmode="numeric" x-model="quantity" @input="delete errors.quantity" @keydown.enter.prevent="submitIncoming()" :aria-invalid="Boolean(errors.quantity).toString()" aria-describedby="incoming-quantity-error" class="form-control h-11 px-3.5 pr-20 tabular-nums" placeholder="0">
                        <span class="pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-sm text-ink-muted" x-text="target?.unit ?? ''"></span>
                    </div>
                </x-form.field>
                <x-form.field label="Catatan" for="incoming-note" optional>
                    <input id="incoming-note" type="text" x-model="note" maxlength="120" class="form-control h-11 px-3.5" placeholder="Misal: kiriman supplier, no. surat jalan">
                </x-form.field>
            </div>
            <x-slot:footer>
                <x-button variant="outline" x-on:click="closeDialog()">Kembali</x-button>
                <x-button x-on:click="submitIncoming()">Tambah stok</x-button>
            </x-slot:footer>
        </x-dialog.named>

        <x-dialog.named name="correction" title="Koreksi stok" description-expr="target?.name ?? ''" meta-expr="target ? `Tercatat ${target.stock} ${target.unit}` : ''">
            <div class="space-y-4">
                <x-form.field label="Jumlah hasil hitung di gudang" for="correction-counted" error-expr="errors.counted">
                    <div class="relative">
                        <input id="correction-counted" type="text" inputmode="numeric" x-model="counted" @input="delete errors.counted" :aria-invalid="Boolean(errors.counted).toString()" aria-describedby="correction-counted-error" class="form-control h-11 px-3.5 pr-20 tabular-nums">
                        <span class="pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-sm text-ink-muted" x-text="target?.unit ?? ''"></span>
                    </div>
                </x-form.field>
                <p x-show="difference !== 0" class="rounded-xl bg-surface px-3.5 py-2.5 text-sm text-ink tabular-nums" x-text="`Stok ${difference > 0 ? 'bertambah' : 'berkurang'} ${Math.abs(difference)} ${target?.unit ?? ''}.`"></p>
                <x-form.field label="Alasan" for="correction-reason" error-expr="errors.reason">
                    <textarea id="correction-reason" x-model="reason" @input="delete errors.reason" rows="2" maxlength="200" :aria-invalid="Boolean(errors.reason).toString()" aria-describedby="correction-reason-error" class="form-control p-3.5" placeholder="Misal: 2 sak rusak kena air"></textarea>
                </x-form.field>
            </div>
            <x-slot:footer>
                <x-button variant="outline" x-on:click="closeDialog()">Kembali</x-button>
                <x-button x-on:click="submitCorrection()">Simpan koreksi</x-button>
            </x-slot:footer>
        </x-dialog.named>
    </div>
</x-layouts.owner>
