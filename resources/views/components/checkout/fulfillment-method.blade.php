@props(['isDelivery', 'isDeliveryOpen', 'maxDistanceKm'])

@use('App\Support\Kilometer')

<x-card title="Cara Terima Barang">
    <div role="radiogroup" aria-label="Cara terima barang" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <x-option-card icon="truck">
            <span class="min-w-0 flex-1 text-sm">
                <span class="block heading-card">Kirim ke Alamat</span>
                <span class="mt-1 block text-ink-muted">
                    {{ $isDeliveryOpen ? 'Sampai '.Kilometer::format($maxDistanceKm).' km dari toko' : 'Belum tersedia' }}
                </span>
            </span>
            <input type="radio" name="fulfillment_method" value="delivery" x-model="method" @checked($isDelivery) @disabled(! $isDeliveryOpen) class="sr-only">
        </x-option-card>

        <x-option-card icon="bag">
            <span class="min-w-0 flex-1 text-sm">
                <span class="block heading-card">Ambil di Toko</span>
                <span class="mt-1 block text-ink-muted">Tanpa ongkir</span>
            </span>
            <input type="radio" name="fulfillment_method" value="pickup" x-model="method" @checked(! $isDelivery) class="sr-only">
        </x-option-card>
    </div>
    <x-form.error name="fulfillment_method" class="mt-2" />
</x-card>
