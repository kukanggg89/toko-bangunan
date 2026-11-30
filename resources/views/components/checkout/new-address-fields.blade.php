@props(['isNewAddress', 'hasSavedAddresses', 'user'])

<fieldset
    class="min-w-0 space-y-5 {{ $hasSavedAddresses ? 'mt-6 border-t border-line pt-6' : '' }}"
    x-show="isNewAddress"
    x-bind:disabled="! isNewAddress"
    @disabled(! $isNewAddress)
    @style(['display: none' => ! $isNewAddress])
>
    <legend class="sr-only">Alamat baru</legend>

    <x-checkout.address-search />

    <div>
        <div x-ref="map" class="pin-map relative isolate z-0 h-64 sm:h-80 overflow-hidden rounded-2xl bg-surface ring-1 ring-line" aria-label="Peta titik alamat"></div>
        <p class="mt-2 text-xs text-ink-muted tabular-nums" aria-live="polite" x-text="pinText">Klik peta atau geser pin ke titik rumah.</p>
        <p class="mt-1.5 error-text" x-show="pinError" x-text="pinError" role="alert" @style(['display: none' => ! $errors->has('latitude')])>{{ $errors->first('latitude') }}</p>
        <input type="hidden" name="latitude" x-bind:value="pin ? pin.lat : ''" value="{{ old('latitude') }}">
        <input type="hidden" name="longitude" x-bind:value="pin ? pin.lng : ''" value="{{ old('longitude') }}">
    </div>

    <x-form.field label="Alamat Lengkap" for="street">
        <x-form.textarea name="street" :value="old('street')" rows="3" required autocomplete="street-address" x-ref="street" placeholder="Jalan, nomor rumah, RT/RW, kelurahan" />
    </x-form.field>

    <x-form.field label="Patokan" for="address_note" :optional="true">
        <x-form.input name="address_note" :value="old('address_note')" placeholder="Misal: pagar hitam, sebelah masjid" />
    </x-form.field>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <x-form.field label="Nama Penerima" for="recipient_name">
            <x-form.input name="recipient_name" :value="old('recipient_name', $user->name)" required autocomplete="name" />
        </x-form.field>

        <x-form.field label="Nomor HP Penerima" for="recipient_phone">
            <x-form.input type="tel" name="recipient_phone" :value="old('recipient_phone', $user->phone)" required autocomplete="tel" placeholder="08xx-xxxx-xxxx" />
        </x-form.field>
    </div>

    <x-form.field label="Simpan sebagai" for="address_label" :optional="true">
        <x-form.input name="address_label" :value="old('address_label')" maxlength="50" placeholder="Misal: Rumah, Proyek Cibubur" />
    </x-form.field>
</fieldset>
