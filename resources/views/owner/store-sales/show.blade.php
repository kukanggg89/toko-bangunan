@php
    $buyer = $sale['buyer_name'];
    $initials = $buyer ? collect(explode(' ', $buyer))->take(2)->map(fn (string $word) => mb_substr($word, 0, 1))->join('') : null;
    $whatsapp = $sale['buyer_phone'] ? 'https://wa.me/62'.substr(preg_replace('/\D/', '', $sale['buyer_phone']), 1) : null;
@endphp
<x-layouts.owner :title="$sale['number']" :back="['href' => route('owner.store-sales.index'), 'label' => 'Penjualan Toko']">
    <div x-data="storeSaleDetail(@js($sale))" class="mx-auto flex w-full max-w-6xl flex-col gap-6">
        <header class="flex flex-wrap items-center justify-between gap-4">
            <h1 class="font-display text-[1.75rem] leading-tight font-semibold tracking-tight tabular-nums text-ink">{{ $sale['number'] }}</h1>
            <div class="flex flex-wrap gap-2">
                <span class="meta-chip"><x-icon name="wallet" class="h-4 w-4 text-ink-muted" /><span x-text="methodLabel(sale.method)"></span></span>
                <span class="meta-chip"><x-icon name="package" class="h-4 w-4 text-ink-muted" /><span class="tabular-nums">{{ count($sale['items']) }} barang</span></span>
                <span class="meta-chip"><x-icon name="calendar" class="h-4 w-4 text-ink-muted" /><span class="tabular-nums" x-text="dateTime(sale.created_at)"></span></span>
            </div>
        </header>

        <section class="flex flex-col gap-4 owner-card p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6" aria-labelledby="sale-status">
            <div class="min-w-0">
                <h2 id="sale-status" :class="sale.cancelled ? 'text-ink' : 'text-accent'" class="font-display text-2xl font-semibold tracking-tight" x-text="sale.cancelled ? 'Dibatalkan' : 'Lunas'"></h2>
                <p x-show="sale.cancelled" x-cloak class="mt-1.5 max-w-xl text-sm text-ink" x-text="sale.cancel_reason"></p>
            </div>
            <x-button x-show="!sale.cancelled" variant="danger-outline" x-on:click="openCancel()" class="w-full sm:w-56">
                <x-icon name="ban" class="h-4 w-4" />Batalkan nota
            </x-button>
        </section>

        <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
            <x-card.sheet>
                <x-card.header title="Barang" :count="count($sale['items'])" />
                <ul class="divide-y divide-line px-4 sm:px-5">
                    @foreach ($sale['items'] as $item)
                        <x-order.item-row :item="$item" />
                    @endforeach
                </ul>
                <dl class="m-4 rounded-2xl bg-surface p-4 text-sm sm:m-5 sm:mt-3">
                    <div class="flex items-baseline justify-between gap-4">
                        <dt class="font-medium text-ink">Total</dt>
                        <dd class="font-display text-xl font-semibold tabular-nums" :class="sale.cancelled ? 'text-ink-muted line-through' : 'text-ink'">@rupiah($sale['total'])</dd>
                    </div>
                </dl>
            </x-card.sheet>

            <x-card.sheet class="p-4 sm:p-5">
                <div class="flex items-center gap-3">
                    @if ($initials)
                        <x-media.avatar :initials="$initials" class="h-11 w-11 text-sm" />
                    @else
                        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-surface text-ink-muted"><x-icon name="user" class="h-5 w-5" /></span>
                    @endif
                    <div class="min-w-0">
                        <p class="truncate font-medium text-ink">{{ $buyer ?? 'Pembeli umum' }}</p>
                        @if ($sale['buyer_phone'])
                            <p class="text-sm text-ink-muted tabular-nums">{{ $sale['buyer_phone'] }}</p>
                        @endif
                    </div>
                </div>
                @if ($whatsapp)
                    <x-button variant="outline" :href="$whatsapp" target="_blank" rel="noopener" class="mt-4 w-full">
                        <x-icon name="phone" class="h-4 w-4" />Chat WhatsApp
                    </x-button>
                @endif
                <dl class="mt-4 space-y-2 border-t border-line pt-4 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="text-ink-muted">Dicatat oleh</dt>
                        <dd class="text-right text-ink">{{ $sale['cashier'] }}</dd>
                    </div>
                    <div x-show="sale.cancelled" x-cloak class="flex justify-between gap-4">
                        <dt class="text-ink-muted">Dibatalkan</dt>
                        <dd class="text-right tabular-nums text-ink" x-text="dateTime(sale.cancelled_at)"></dd>
                    </div>
                    @if ($sale['note'])
                        <div class="flex justify-between gap-4">
                            <dt class="text-ink-muted">Catatan</dt>
                            <dd class="text-right text-ink">{{ $sale['note'] }}</dd>
                        </div>
                    @endif
                </dl>
            </x-card.sheet>
        </div>

        <x-dialog.named name="cancel" title="Batalkan nota" description="Stok kembali otomatis. Nota tetap di riwayat.">
            <x-form.field label="Alasan" for="sale-cancel-reason" error-expr="error">
                <textarea id="sale-cancel-reason" x-model="reason" maxlength="255" @input="error = ''" rows="3" :aria-invalid="error !== ''" aria-describedby="sale-cancel-reason-error" class="form-control p-3.5" placeholder="Misal: salah input jumlah"></textarea>
            </x-form.field>
            <x-slot:footer>
                <x-button variant="outline" x-on:click="closeDialog()">Kembali</x-button>
                <x-button variant="danger" x-on:click="submitCancel()">Batalkan nota</x-button>
            </x-slot:footer>
        </x-dialog.named>

        <form id="cancel-sale-form" method="POST" action="{{ route('owner.store-sales.cancel', $sale['number']) }}" class="hidden">
            @csrf
            <input type="hidden" name="reason" :value="reason">
        </form>
    </div>
</x-layouts.owner>
