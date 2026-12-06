<x-layouts.owner :title="$sale['number']" :back="['href' => route('owner.store-sales.index'), 'label' => 'Penjualan Toko']">
    <div x-data="storeSaleDetail(@js($sale))" class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem] lg:items-start">
        <aside class="lg:sticky lg:top-20 lg:order-last">
            <x-owner.card class="p-5">
                <span x-show="!sale.cancelled" class="inline-flex w-fit items-center rounded-full bg-success-soft px-2.5 py-0.5 text-xs font-medium text-success">Lunas</span>
                <span x-show="sale.cancelled" x-cloak class="inline-flex w-fit items-center rounded-full bg-surface px-2.5 py-0.5 text-xs font-medium text-ink-muted">Dibatalkan</span>
                <p class="mt-3 text-sm text-ink-muted" x-text="sale.cancelled ? sale.cancel_reason : 'Isi nota tidak bisa diubah. Kalau salah input, batalkan lalu buat nota baru.'"></p>

                <button type="button" x-show="!sale.cancelled" @click="openCancel()" class="mt-4 min-h-11 w-full rounded-full text-sm font-medium text-danger hover:bg-danger-soft/60">Batalkan nota</button>

                <dl class="mt-5 space-y-3 border-t border-line pt-4 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="text-ink-muted">Waktu</dt>
                        <dd class="text-right text-ink" x-text="dateTime(sale.created_at)"></dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-ink-muted">Metode bayar</dt>
                        <dd class="text-right text-ink" x-text="methodLabel(sale.method)"></dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-ink-muted">Pembeli</dt>
                        <dd class="text-right text-ink">{{ $sale['buyer_name'] ?? 'Pembeli umum' }}</dd>
                    </div>
                    @if ($sale['buyer_phone'])
                        <div class="flex justify-between gap-4">
                            <dt class="text-ink-muted">No. HP</dt>
                            <dd class="text-right tabular-nums text-ink">{{ $sale['buyer_phone'] }}</dd>
                        </div>
                    @endif
                    <div class="flex justify-between gap-4">
                        <dt class="text-ink-muted">Dicatat oleh</dt>
                        <dd class="text-right text-ink">{{ $sale['cashier'] }}</dd>
                    </div>
                    <div x-show="sale.cancelled" x-cloak class="flex justify-between gap-4">
                        <dt class="text-ink-muted">Dibatalkan</dt>
                        <dd class="text-right text-ink" x-text="dateTime(sale.cancelled_at)"></dd>
                    </div>
                </dl>
            </x-owner.card>
        </aside>

        <x-owner.card class="overflow-hidden">
            <x-owner.card-header title="Barang" :count="count($sale['items'])" />
            <ul class="divide-y divide-line border-y border-line">
                @foreach ($sale['items'] as $item)
                    <li class="flex items-center justify-between gap-4 px-4 py-3 sm:px-5">
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-ink">{{ $item['name'] }}</p>
                            <p class="mt-0.5 text-xs text-ink-muted tabular-nums">{{ $item['quantity'] }} {{ $item['unit'] }} &times; @rupiah($item['price'])</p>
                        </div>
                        <p class="shrink-0 text-sm font-medium tabular-nums text-ink">@rupiah($item['subtotal'])</p>
                    </li>
                @endforeach
            </ul>
            <div class="flex items-baseline justify-between gap-4 px-4 py-4 sm:px-5">
                <span class="text-sm font-medium text-ink">Total</span>
                <span class="font-display text-lg font-semibold tabular-nums" :class="sale.cancelled ? 'text-ink-muted line-through' : 'text-ink'">@rupiah($sale['total'])</span>
            </div>
        </x-owner.card>

        <x-owner.dialog name="cancel" title="Batalkan nota" description="Stok kembali otomatis dan nota tidak dihitung di penjualan. Nota tetap tampil di riwayat.">
            <label for="sale-cancel-reason" class="block text-sm font-medium text-ink">Alasan</label>
            <textarea id="sale-cancel-reason" x-model="reason" @input="error = ''" rows="3" :aria-invalid="error !== ''" aria-describedby="sale-cancel-error" class="form-control mt-1.5 p-3.5" placeholder="Misal: salah input jumlah"></textarea>
            <p id="sale-cancel-error" x-show="error" x-text="error" class="error-text mt-1.5"></p>
            <x-slot:footer>
                <x-button variant="outline" x-on:click="closeDialog()">Kembali</x-button>
                <x-button variant="danger" x-on:click="submitCancel()">Batalkan nota</x-button>
            </x-slot:footer>
        </x-owner.dialog>
    </div>
</x-layouts.owner>
