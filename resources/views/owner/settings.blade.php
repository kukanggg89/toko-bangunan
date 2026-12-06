@php
    $input = 'form-control h-11 px-3.5';
@endphp

<x-layouts.owner title="Pengaturan">
    <div x-data="settingsPage(@js($settings))" class="flex max-w-3xl flex-col gap-6">
        <x-owner.settings-section section="Store" title="Identitas toko" description="Tampil di footer, halaman checkout, dan detail pesanan." message="Identitas toko disimpan.">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-owner.field label="Nama toko" for="store-name" error="error('store_name')">
                    <input id="store-name" type="text" x-model="store.store_name" @input="clearError('store_name')" :aria-invalid="Boolean(error('store_name')).toString()" aria-describedby="store-name-error" maxlength="80" class="{{ $input }}">
                </x-owner.field>
                <x-owner.field label="Telepon / WhatsApp" for="store-phone" error="error('store_phone')">
                    <input id="store-phone" type="tel" inputmode="tel" x-model="store.store_phone" @input="clearError('store_phone')" :aria-invalid="Boolean(error('store_phone')).toString()" aria-describedby="store-phone-error" maxlength="20" class="{{ $input }} tabular-nums">
                </x-owner.field>
                <x-owner.field label="Alamat" for="store-address" error="error('store_address')" class="sm:col-span-2">
                    <textarea id="store-address" x-model="store.store_address" @input="clearError('store_address')" :aria-invalid="Boolean(error('store_address')).toString()" aria-describedby="store-address-error" rows="2" maxlength="255" class="form-control p-3.5"></textarea>
                </x-owner.field>
                <x-owner.field label="Jam buka" for="store-hours" optional class="sm:col-span-2">
                    <input id="store-hours" type="text" x-model="store.opening_hours" maxlength="80" class="{{ $input }}" placeholder="Misal: Senin - Sabtu, 07.30 - 17.00 WIB">
                </x-owner.field>
            </div>
        </x-owner.settings-section>

        <x-owner.settings-section section="ClosedDays" title="Hari tutup" description="Pembeli tidak bisa memilih hari ini untuk ambil barang, dan estimasi kirim melewatinya." message="Hari tutup disimpan.">
            <div role="group" aria-label="Hari tutup" class="flex flex-wrap gap-2">
                <template x-for="day in weekdays" :key="day.value">
                    <button type="button" @click="toggleDay(day.value)" :aria-pressed="isClosed(day.value).toString()" :class="isClosed(day.value) ? 'border-ink bg-ink text-white' : 'border-ink/15 text-ink hover:border-ink/40'" class="min-h-11 min-w-14 rounded-full border px-4 text-sm font-medium transition-colors" x-text="day.label"></button>
                </template>
            </div>
            <p class="mt-3 text-xs text-ink-muted" x-show="!error('closed_days')" x-text="closedDays.length === 0 ? 'Toko buka setiap hari.' : `Tutup ${closedDays.length} hari dalam seminggu.`"></p>
            <p class="error-text mt-3" x-show="error('closed_days')" x-text="error('closed_days')"></p>
        </x-owner.settings-section>

        <x-owner.settings-section section="Location" title="Titik toko" description="Dipakai untuk menghitung jarak dan ongkir. Klik peta atau geser pin." message="Titik toko disimpan.">
            <div x-ref="map" x-init="initMap()" class="h-64 overflow-hidden rounded-xl bg-surface sm:h-80"></div>
            <p class="mt-3 text-xs text-ink-muted tabular-nums" x-show="location && !error('location')" x-text="location ? `${location.lat.toFixed(6)}, ${location.lng.toFixed(6)}` : ''"></p>
            <p class="error-text mt-3" x-show="error('location')" x-text="error('location')"></p>
        </x-owner.settings-section>

        <x-owner.settings-section section="Payment" title="Rekening & batas bayar" description="Tampil di halaman bayar pesanan online." message="Data pembayaran disimpan.">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-owner.field label="Nama bank" for="bank-name" error="error('bank_name')">
                    <input id="bank-name" type="text" x-model="payment.bank_name" @input="clearError('bank_name')" :aria-invalid="Boolean(error('bank_name')).toString()" aria-describedby="bank-name-error" maxlength="40" class="{{ $input }}">
                </x-owner.field>
                <x-owner.field label="Nomor rekening" for="bank-number" error="error('bank_account_number')">
                    <input id="bank-number" type="text" inputmode="numeric" x-model="payment.bank_account_number" @input="clearError('bank_account_number')" :aria-invalid="Boolean(error('bank_account_number')).toString()" aria-describedby="bank-number-error" maxlength="24" class="{{ $input }} tabular-nums">
                </x-owner.field>
                <x-owner.field label="Atas nama" for="bank-holder" error="error('bank_account_holder')">
                    <input id="bank-holder" type="text" x-model="payment.bank_account_holder" @input="clearError('bank_account_holder')" :aria-invalid="Boolean(error('bank_account_holder')).toString()" aria-describedby="bank-holder-error" maxlength="80" class="{{ $input }}">
                </x-owner.field>
                <x-owner.field label="Batas bayar" for="payment-deadline" error="error('payment_deadline_hours')" hint="Pesanan yang belum dibayar batal otomatis setelah lewat batas.">
                    <div class="relative">
                        <input id="payment-deadline" type="text" inputmode="numeric" x-model="payment.payment_deadline_hours" @input="clearError('payment_deadline_hours')" :aria-invalid="Boolean(error('payment_deadline_hours')).toString()" aria-describedby="payment-deadline-error" class="{{ $input }} pr-14 tabular-nums">
                        <span class="pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-sm text-ink-muted">jam</span>
                    </div>
                </x-owner.field>
            </div>
        </x-owner.settings-section>

        <x-owner.settings-section section="Rates" title="Tarif ongkir" description="Tarif dipilih dari batas jarak terkecil yang mencakup alamat. Lebih jauh dari batas terbesar tidak bisa dikirim." message="Tarif ongkir disimpan.">
            <div class="hidden grid-cols-[1fr_1fr_1fr_2.75rem] gap-3 pb-1.5 text-xs text-ink-muted sm:grid">
                <span>Sampai jarak</span>
                <span>Ongkir</span>
                <span>Estimasi tiba</span>
            </div>
            <ul class="flex flex-col gap-3">
                <template x-for="(rate, index) in rates" :key="rate.key">
                    <li class="rounded-xl border border-line p-3 sm:border-0 sm:p-0">
                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-[1fr_1fr_1fr_2.75rem]">
                            <div>
                                <label :for="`rate-${rate.key}-km`" class="mb-1 block text-xs text-ink-muted sm:sr-only">Sampai jarak</label>
                                <div class="relative">
                                    <input :id="`rate-${rate.key}-km`" type="text" inputmode="decimal" x-model="rate.max_km" @input="clearError(`rates.${index}.max_km`); clearError('rates')" :aria-invalid="Boolean(error(`rates.${index}.max_km`)).toString()" class="{{ $input }} pr-11 tabular-nums">
                                    <span class="pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-sm text-ink-muted">km</span>
                                </div>
                            </div>
                            <div>
                                <label :for="`rate-${rate.key}-fee`" class="mb-1 block text-xs text-ink-muted sm:sr-only">Ongkir</label>
                                <div class="relative">
                                    <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-sm text-ink-muted">Rp</span>
                                    <input :id="`rate-${rate.key}-fee`" type="text" inputmode="numeric" x-model="rate.fee" @input="clearError(`rates.${index}.fee`)" :aria-invalid="Boolean(error(`rates.${index}.fee`)).toString()" class="{{ $input }} pl-10 tabular-nums" placeholder="0">
                                </div>
                            </div>
                            <div>
                                <label :for="`rate-${rate.key}-days`" class="mb-1 block text-xs text-ink-muted sm:sr-only">Estimasi tiba</label>
                                <div class="relative">
                                    <input :id="`rate-${rate.key}-days`" type="text" inputmode="numeric" x-model="rate.days" @input="clearError(`rates.${index}.days`)" :aria-invalid="Boolean(error(`rates.${index}.days`)).toString()" class="{{ $input }} pr-14 tabular-nums">
                                    <span class="pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-sm text-ink-muted">hari</span>
                                </div>
                            </div>
                            <button type="button" @click="removeRate(rate)" :aria-label="`Hapus tarif ${rate.max_km} km`" class="grid h-11 w-11 place-items-center self-end justify-self-end rounded-full text-ink-muted transition-colors hover:bg-surface hover:text-danger sm:col-start-auto sm:row-start-auto">
                                <x-icon name="trash" class="h-4 w-4" />
                            </button>
                        </div>
                        <p x-show="error(`rates.${index}.max_km`) || error(`rates.${index}.fee`) || error(`rates.${index}.days`)" class="error-text mt-1.5" x-text="[error(`rates.${index}.max_km`) && `Jarak: ${error(`rates.${index}.max_km`)}`, error(`rates.${index}.fee`) && `Ongkir: ${error(`rates.${index}.fee`)}`, error(`rates.${index}.days`) && `Estimasi: ${error(`rates.${index}.days`)}`].filter(Boolean).join(' ')"></p>
                    </li>
                </template>
            </ul>
            <p x-show="rates.length === 0" class="rounded-xl bg-surface px-4 py-3 text-sm text-ink-muted">Belum ada tarif. Opsi kirim tertutup sampai minimal satu tarif diisi.</p>
            <p x-show="error('rates')" x-text="error('rates')" class="error-text mt-3"></p>
            <x-button variant="soft" size="sm" x-on:click="addRate()" class="mt-4">
                <x-icon name="plus" class="h-4 w-4" />
                <span>Tambah tarif</span>
            </x-button>
        </x-owner.settings-section>

        <x-owner.settings-section section="Password" title="Ganti password" message="Password diganti.">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-owner.field label="Password saat ini" for="current_password" error="error('current')" class="sm:col-span-2 sm:max-w-[calc(50%-0.5rem)]">
                    <x-form.password name="current_password" x-model="password.current" x-on:input="clearError('current')" x-bind:aria-invalid="Boolean(error('current')).toString()" autocomplete="current-password" />
                </x-owner.field>
                <x-owner.field label="Password baru" for="new_password" error="error('next')">
                    <x-form.password name="new_password" x-model="password.next" x-on:input="clearError('next')" x-bind:aria-invalid="Boolean(error('next')).toString()" autocomplete="new-password" />
                </x-owner.field>
                <x-owner.field label="Ulangi password baru" for="confirm_password" error="error('confirm')">
                    <x-form.password name="confirm_password" x-model="password.confirm" x-on:input="clearError('confirm')" x-bind:aria-invalid="Boolean(error('confirm')).toString()" autocomplete="new-password" />
                </x-owner.field>
            </div>
        </x-owner.settings-section>
    </div>
</x-layouts.owner>
