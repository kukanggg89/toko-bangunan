@props(['isDelivery', 'pickupDates', 'directionsUrl', 'store', 'user'])

@php
    $dateOptions = collect($pickupDates)
        ->map(fn (string $label, string $date): array => ['value' => $date, 'label' => $label])
        ->values()
        ->all();
@endphp

<x-card title="Ambil di Toko" x-show="! isDelivery" :style="$isDelivery ? 'display: none' : null">
    <fieldset class="min-w-0 space-y-5" x-bind:disabled="isDelivery" @disabled($isDelivery)>
        <legend class="sr-only">Data pengambilan</legend>

        <div class="flex items-start gap-4 rounded-2xl bg-surface p-4 sm:p-5">
            <x-icon-circle name="map-pin" tone="canvas" />
            <div class="min-w-0 flex-1 text-sm">
                <p class="heading-card">{{ $store['store_name'] }}</p>
                <p class="mt-1 text-ink-muted">{{ $store['store_address'] }}</p>
                <p class="mt-1 text-ink-muted">{{ $store['opening_hours'] }}</p>
                @if ($directionsUrl)
                    <x-button :href="$directionsUrl" variant="outline" size="sm" trailingIcon="arrow-up-right" target="_blank" rel="noopener" class="mt-3.5">Petunjuk Arah</x-button>
                @endif
            </div>
        </div>

        <div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-form.field label="Nama Pengambil" for="pickup_name">
                    <x-form.input name="pickup_name" :value="old('pickup_name', $user->name)" required autocomplete="name" />
                </x-form.field>

                <x-form.field label="Nomor HP Pengambil" for="pickup_phone">
                    <x-form.input type="tel" name="pickup_phone" :value="old('pickup_phone', $user->phone)" required autocomplete="tel" placeholder="08xx-xxxx-xxxx" />
                </x-form.field>
            </div>
            <p class="mt-2 text-xs text-ink-muted">Ganti kalau yang datang orang lain, misal tukang atau sopir.</p>
        </div>

        <x-form.field label="Tanggal Ambil" for="pickup_date">
            <x-select
                id="pickup_date"
                name="pickup_date"
                :options="$dateOptions"
                :selected="old('pickup_date', '')"
                placeholder="Pilih tanggal"
                :required="true"
            />
        </x-form.field>
    </fieldset>
</x-card>
