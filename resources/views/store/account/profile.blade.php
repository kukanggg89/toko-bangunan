@use('App\Services\AddressService')

@php
    $addressFields = ['recipient_name', 'recipient_phone', 'street', 'latitude', 'longitude', 'address_note', 'address_label'];
    $isAddingAddress = $errors->hasAny($addressFields);
    $oldLatitude = old('latitude');
    $oldLongitude = old('longitude');
    $addressConfig = [
        'pin' => $isAddingAddress && filled($oldLatitude) && filled($oldLongitude) ? ['lat' => (float) $oldLatitude, 'lng' => (float) $oldLongitude] : null,
        'pinError' => $errors->first('latitude'),
        'store' => $storePoint,
        'rates' => $rates,
        'maxKm' => $maxDistanceKm,
    ];
@endphp

<x-layouts.store :title="'Profil'">
    <x-layouts.page size="medium">
        <x-layouts.page-header title="Profil" />

        <div class="space-y-6">
            <x-card title="Data diri">
                <form action="{{ route('account.profile.update') }}" method="POST" data-prevent-double>
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <x-form.field label="Nama lengkap" for="name">
                            <x-form.input name="name" :value="old('name', $user->name)" required maxlength="100" autocomplete="name" />
                        </x-form.field>

                        <x-form.field label="Nomor HP (WhatsApp)" for="phone">
                            <x-form.input type="tel" name="phone" :value="old('phone', $user->phone)" required autocomplete="tel" inputmode="tel" placeholder="0812 3456 7890" />
                        </x-form.field>

                        <div class="sm:col-span-2">
                            <p class="mb-1.5 text-sm font-medium text-ink">Email</p>
                            <p class="text-sm text-ink-muted break-all">{{ $user->email }}</p>
                        </div>
                    </div>

                    <div class="mt-6 flex justify-end">
                        <x-button type="submit" class="w-full sm:w-auto">Simpan perubahan</x-button>
                    </div>
                </form>
            </x-card>

            <x-card tag="section" x-data="{ adding: {{ $isAddingAddress ? 'true' : 'false' }} }" aria-labelledby="addresses-title">
                <div class="mb-5 flex items-center justify-between gap-4">
                    <h2 id="addresses-title" class="heading-card">Alamat tersimpan</h2>
                    @if ($canAddAddress && $storePoint !== null)
                        <x-button variant="outline" size="sm" x-show="! adding" x-on:click="adding = true" :style="$isAddingAddress ? 'display: none' : null">Tambah alamat</x-button>
                    @endif
                </div>

                @if ($canAddAddress && $storePoint !== null)
                    <template x-if="adding">
                        <form
                            action="{{ route('account.profile.addresses.store') }}"
                            method="POST"
                            data-prevent-double
                            x-data="addressForm(@js($addressConfig))"
                            x-on:submit="guardSubmit($event)"
                            class="mb-6 border-b border-line pb-6"
                        >
                            @csrf
                            <x-checkout.new-address-fields :isNewAddress="true" :hasSavedAddresses="false" :user="$user" />
                            <div class="mt-6 flex flex-col-reverse gap-2.5 sm:flex-row sm:justify-end">
                                <x-button variant="outline" x-on:click="adding = false">Batal</x-button>
                                <x-button type="submit">Simpan alamat</x-button>
                            </div>
                        </form>
                    </template>
                @endif

                @if ($addresses === [])
                    <x-feedback.empty-state icon="map-pin" title="Belum ada alamat" description="Tambah alamat biar checkout lebih cepat." class="py-8" x-show="! adding" />
                @else
                    <ul class="divide-y divide-line">
                        @foreach ($addresses as $address)
                            <li class="flex flex-col gap-4 py-5 first:pt-0 last:pb-0 sm:flex-row sm:items-start sm:justify-between">
                                <div class="min-w-0 text-sm">
                                    <p class="flex items-center gap-2.5">
                                        <span class="heading-card">{{ $address['label'] }}</span>
                                        @if ($address['is_default'])
                                            <span class="text-xs font-medium text-accent">Utama</span>
                                        @endif
                                    </p>
                                    <p class="mt-1.5 font-medium text-ink">{{ $address['recipient_name'] }}</p>
                                    <p class="mt-0.5 text-ink-muted tabular-nums">{{ $address['recipient_phone'] }}</p>
                                    <p class="mt-0.5 text-ink-muted">{{ $address['street'] }}</p>
                                    @if ($address['note'])
                                        <p class="mt-0.5 text-ink-muted">{{ $address['note'] }}</p>
                                    @endif
                                </div>

                                <div class="flex shrink-0 flex-wrap gap-2">
                                    @unless ($address['is_default'])
                                        <form action="{{ route('account.profile.addresses.default', $address['id']) }}" method="POST" data-prevent-double>
                                            @csrf
                                            @method('PATCH')
                                            <x-button type="submit" variant="outline" size="sm">Jadikan utama</x-button>
                                        </form>
                                    @endunless
                                    <x-dialog.confirm
                                        :action="route('account.profile.addresses.destroy', $address['id'])"
                                        method="DELETE"
                                        label="Hapus"
                                        title="Hapus alamat ini?"
                                        :description="$address['label'].' dihapus dari alamat tersimpan.'"
                                        confirmLabel="Hapus alamat"
                                        :danger="true"
                                        triggerVariant="danger-outline"
                                        triggerSize="sm"
                                    />
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif

                @unless ($canAddAddress)
                    <p class="mt-6 border-t border-line pt-4 text-xs text-ink-muted">Batas {{ AddressService::MAX_PER_USER }} alamat tercapai. Hapus salah satu untuk menambah.</p>
                @endunless
            </x-card>

            <x-card title="Kata sandi">
                <form action="{{ route('account.profile.password') }}" method="POST" data-prevent-double>
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <x-form.field label="Kata sandi sekarang" for="current_password" class="sm:col-span-2 sm:max-w-[calc(50%-0.625rem)]">
                            <x-form.password name="current_password" required autocomplete="current-password" />
                        </x-form.field>

                        <x-form.field label="Kata sandi baru" for="password">
                            <x-form.password name="password" required autocomplete="new-password" aria-describedby="password-hint" />
                            @unless ($errors->has('password'))
                                <p id="password-hint" class="mt-1.5 text-xs text-ink-muted">Minimal 8 karakter, ada huruf besar, huruf kecil, dan simbol.</p>
                            @endunless
                        </x-form.field>

                        <x-form.field label="Ulangi kata sandi baru" for="password_confirmation">
                            <x-form.password name="password_confirmation" required autocomplete="new-password" />
                        </x-form.field>
                    </div>

                    <div class="mt-6 flex justify-end">
                        <x-button type="submit" class="w-full sm:w-auto">Ganti kata sandi</x-button>
                    </div>
                </form>
            </x-card>
        </div>
    </x-layouts.page>
</x-layouts.store>
