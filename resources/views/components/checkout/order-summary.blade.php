@props(['items', 'subtotal', 'isDelivery'])

<x-card.panel {{ $attributes }}>
    <h2 class="heading-card">Ringkasan</h2>

    <ul class="mt-4 divide-y divide-line">
        @foreach ($items as $item)
            <li class="flex items-center gap-3 py-3.5">
                <x-media.thumbnail :src="$item['image']" :pixels="112" class="h-14 w-14" />
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-medium text-ink">{{ $item['name'] }}</p>
                    @if ($item['label'] !== '')
                        <p class="truncate text-xs text-ink-muted">{{ $item['label'] }}</p>
                    @endif
                    <p class="text-xs text-ink-muted tabular-nums">
                        {{ $item['quantity'] }} {{ $item['unit'] }} &times; @rupiah($item['price'])
                    </p>
                </div>
                <p class="shrink-0 text-sm font-semibold text-ink tabular-nums">@rupiah($item['subtotal'])</p>
            </li>
        @endforeach
    </ul>

    <x-form.field label="Catatan untuk toko" for="note" :optional="true" class="border-t border-line py-4">
        <x-form.input name="note" :value="old('note')" maxlength="255" placeholder="Misal: tolong kirim pagi" />
    </x-form.field>

    <dl class="space-y-4 border-y border-line py-5">
        <x-checkout.summary-row label="Subtotal">@rupiah($subtotal)</x-checkout.summary-row>
        <x-checkout.summary-row label="Ongkir">
            <x-slot:hint x-show="estimateText" x-text="estimateText" x-cloak></x-slot:hint>
            <span x-text="shippingText">{{ $isDelivery ? 'Pilih alamat' : 'Gratis' }}</span>
        </x-checkout.summary-row>
    </dl>

    <dl class="mt-5">
        <x-checkout.summary-row label="Total" :total="true"><span x-text="totalText">@rupiah($subtotal)</span></x-checkout.summary-row>
    </dl>

    <x-button type="submit" size="lg" data-loading-text="Membuat Pesanan..." class="mt-6 w-full">Buat pesanan</x-button>
</x-card.panel>
