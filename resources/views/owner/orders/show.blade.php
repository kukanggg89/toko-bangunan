@php
    $whatsapp = 'https://wa.me/62'.substr(preg_replace('/\D/', '', $order['buyer_phone']), 1);
    $dateChips = 'grid grid-cols-3 gap-2 sm:grid-cols-4';
    $dateChip = 'min-h-11 rounded-xl border px-2 text-sm transition-colors';
@endphp

<x-layouts.owner :title="$order['number']" :back="['href' => route('owner.orders.index'), 'label' => 'Pesanan']">
    <div x-data="orderDetail(@js($order), @js($context))" class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem] lg:items-start">
        <aside class="lg:sticky lg:top-20 lg:order-last">
            <x-owner.card class="p-5">
                <div class="flex flex-wrap items-center gap-2">
                    <span :class="statusBadge(order.status)" x-text="statusLabel(order.status)"></span>
                    <span x-show="isOverdue" x-cloak class="text-xs font-medium text-warning">Lewat tanggal ambil</span>
                </div>
                <p class="mt-3 text-sm text-ink-muted" x-text="hint"></p>

                <div class="mt-4 flex flex-col gap-2 empty:hidden">
                    <template x-if="order.status === 'awaiting_confirmation'">
                        <div class="flex flex-col gap-2">
                            <x-button x-on:click="confirmPayment()" class="w-full"><x-icon name="check" class="h-4 w-4" />Konfirmasi pembayaran</x-button>
                            <x-button variant="danger-outline" x-on:click="openWithReason('reject')" class="w-full">Tolak bukti</x-button>
                        </div>
                    </template>
                    <template x-if="order.status === 'processing' && !isPickup">
                        <x-button x-on:click="openShip()" class="w-full"><x-icon name="truck" class="h-4 w-4" />Kirim pesanan</x-button>
                    </template>
                    <template x-if="order.status === 'processing' && isPickup">
                        <x-button x-on:click="markReady()" class="w-full"><x-icon name="bag" class="h-4 w-4" />Tandai siap diambil</x-button>
                    </template>
                    <template x-if="['shipped', 'ready_for_pickup'].includes(order.status)">
                        <x-button x-on:click="openDialog('complete')" class="w-full"><x-icon name="check" class="h-4 w-4" />Tandai selesai</x-button>
                    </template>
                    <template x-if="canCancel">
                        <button type="button" @click="openWithReason('cancel')" class="min-h-11 rounded-full text-sm font-medium text-danger hover:bg-danger-soft/60">Batalkan pesanan</button>
                    </template>
                </div>

                <dl class="mt-5 space-y-3 border-t border-line pt-4 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="text-ink-muted">Pembeli</dt>
                        <dd class="text-right font-medium text-ink">{{ $order['buyer'] }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-ink-muted">Telepon</dt>
                        <dd class="text-right"><a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="font-medium text-ink underline-offset-4 hover:text-accent hover:underline">{{ $order['buyer_phone'] }}</a></dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-ink-muted">Dibuat</dt>
                        <dd class="text-right text-ink" x-text="dateTime(order.created_at)"></dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-ink-muted">Cara ambil</dt>
                        <dd class="text-right text-ink">{{ $order['fulfillment'] === 'pickup' ? 'Ambil di toko' : 'Kirim' }}</dd>
                    </div>
                    <div x-show="order.status === 'awaiting_payment'" class="flex justify-between gap-4">
                        <dt class="text-ink-muted">Batas bayar</dt>
                        <dd class="text-right text-ink" x-text="dateTime(order.payment_due_at)"></dd>
                    </div>
                    <div class="flex items-baseline justify-between gap-4 border-t border-line pt-3">
                        <dt class="font-medium text-ink">Total</dt>
                        <dd class="font-display text-lg font-semibold tabular-nums text-ink" x-text="rupiah(order.total)"></dd>
                    </div>
                </dl>
            </x-owner.card>
        </aside>

        <div class="flex min-w-0 flex-col gap-6">
            <x-owner.card class="overflow-hidden">
                <x-owner.card-header title="Barang dipesan" :count="count($order['items'])" />
                <ul class="divide-y divide-line border-y border-line">
                    @foreach ($order['items'] as $item)
                        <li class="flex items-center justify-between gap-4 px-4 py-3 sm:px-5">
                            <div class="min-w-0">
                                <p class="text-sm font-medium text-ink">{{ $item['name'] }}</p>
                                <p class="mt-0.5 text-xs text-ink-muted tabular-nums">{{ $item['quantity'] }} {{ $item['unit'] }} &times; @rupiah($item['price'])</p>
                            </div>
                            <p class="shrink-0 text-sm font-medium tabular-nums text-ink">@rupiah($item['subtotal'])</p>
                        </li>
                    @endforeach
                </ul>
                <dl class="space-y-2 px-4 py-4 text-sm sm:px-5">
                    <div class="flex justify-between gap-4">
                        <dt class="text-ink-muted">Subtotal</dt>
                        <dd class="tabular-nums text-ink">@rupiah($order['subtotal'])</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-ink-muted">Ongkos kirim</dt>
                        <dd class="tabular-nums text-ink">{{ $order['fulfillment'] === 'pickup' ? 'Tanpa ongkir' : ($order['shipping_fee'] === 0 ? 'Gratis' : \App\Support\Rupiah::format($order['shipping_fee'])) }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 font-medium">
                        <dt class="text-ink">Total</dt>
                        <dd class="tabular-nums text-ink">@rupiah($order['total'])</dd>
                    </div>
                </dl>
            </x-owner.card>

            <x-owner.card>
                <x-owner.card-header title="Bukti transfer" />
                <div x-show="order.proof" class="flex flex-col gap-4 border-t border-line px-4 py-4 sm:flex-row sm:px-5">
                    @if ($order['proof'])
                        <button type="button" @click="openDialog('proof')" class="group relative h-44 w-28 shrink-0 overflow-hidden rounded-xl border border-ink/[0.07] bg-surface" aria-label="Perbesar bukti transfer">
                            <img src="{{ route('owner.orders.proof', $order['number']) }}" alt="" class="h-full w-full object-cover object-top transition-transform duration-300 group-hover:scale-105">
                        </button>
                        <div class="flex-1">
                        <dl class="grid grid-cols-2 content-start gap-x-4 gap-y-3 text-sm">
                            <div>
                                <dt class="text-ink-muted">Nominal</dt>
                                <dd class="mt-0.5 font-medium tabular-nums text-ink">@rupiah($order['proof']['amount'])</dd>
                            </div>
                            <div>
                                <dt class="text-ink-muted">Diunggah</dt>
                                <dd class="mt-0.5 text-ink" x-text="dateTime(order.proof?.uploaded_at)"></dd>
                            </div>
                        </dl>
                        <p class="mt-3 flex items-center gap-1.5 text-sm font-medium text-success">
                            <x-icon name="check" class="h-4 w-4" />Sama dengan total pesanan
                        </p>
                        </div>
                    @endif
                </div>
                <div x-show="!order.proof" class="border-t border-line">
                    <x-owner.empty icon="receipt" title="Belum ada bukti transfer" description="Pembeli belum mengunggah bukti atau buktinya ditolak." />
                </div>
            </x-owner.card>

            @if ($order['fulfillment'] === 'delivery')
                <x-owner.card class="overflow-hidden">
                    <x-owner.card-header title="Pengiriman">
                        <a href="https://www.google.com/maps/search/?api=1&query={{ $order['latitude'] }},{{ $order['longitude'] }}" target="_blank" rel="noopener" class="group inline-flex min-h-11 items-center gap-1.5 text-sm font-medium text-ink-muted transition-colors hover:text-ink">
                            Buka di Google Maps
                            <x-icon name="arrow-up-right" class="h-4 w-4 motion-safe:transition-transform group-hover:-translate-y-0.5 group-hover:translate-x-0.5" />
                        </a>
                    </x-owner.card-header>
                    <div class="h-56 border-y border-line bg-surface" x-data="storeMap(@js(['lat' => $order['latitude'], 'lng' => $order['longitude']]))"></div>
                    <dl class="grid gap-x-6 gap-y-4 px-4 py-4 text-sm sm:grid-cols-2 sm:px-5">
                        <div class="sm:col-span-2">
                            <dt class="text-ink-muted">Alamat</dt>
                            <dd class="mt-0.5 text-ink">{{ $order['address'] }}</dd>
                        </div>
                        <div>
                            <dt class="text-ink-muted">Penerima</dt>
                            <dd class="mt-0.5 text-ink">{{ $order['recipient_name'] }}</dd>
                            <dd class="text-ink-muted tabular-nums">{{ $order['recipient_phone'] }}</dd>
                        </div>
                        <div>
                            <dt class="text-ink-muted">Jarak</dt>
                            <dd class="mt-0.5 tabular-nums text-ink">{{ \App\Support\Kilometer::format((float) $order['distance_km']) }} km dari toko</dd>
                        </div>
                        <div>
                            <dt class="text-ink-muted">Estimasi tiba</dt>
                            <dd class="mt-0.5 text-ink" x-text="order.estimated_arrival ? longDate(order.estimated_arrival) : 'Diisi saat pesanan dikirim'"></dd>
                        </div>
                        @if ($order['note'])
                            <div>
                                <dt class="text-ink-muted">Catatan pembeli</dt>
                                <dd class="mt-0.5 text-ink">{{ $order['note'] }}</dd>
                            </div>
                        @endif
                    </dl>
                </x-owner.card>
            @else
                <x-owner.card>
                    <x-owner.card-header title="Ambil di toko">
                        <button type="button" x-show="['awaiting_payment', 'awaiting_confirmation', 'processing', 'ready_for_pickup'].includes(order.status)" @click="openPickupDate()" class="inline-flex min-h-11 items-center gap-1.5 text-sm font-medium text-ink-muted transition-colors hover:text-ink">
                            <x-icon name="pencil" class="h-4 w-4" />Ubah tanggal
                        </button>
                    </x-owner.card-header>
                    <dl class="grid gap-x-6 gap-y-4 border-t border-line px-4 py-4 text-sm sm:grid-cols-2 sm:px-5">
                        <div>
                            <dt class="text-ink-muted">Pengambil</dt>
                            <dd class="mt-0.5 text-ink">{{ $order['recipient_name'] }}</dd>
                        </div>
                        <div>
                            <dt class="text-ink-muted">Telepon</dt>
                            <dd class="mt-0.5 text-ink">{{ $order['recipient_phone'] }}</dd>
                        </div>
                        <div>
                            <dt class="text-ink-muted">Tanggal ambil</dt>
                            <dd class="mt-0.5" :class="isOverdue ? 'font-medium text-warning' : 'text-ink'" x-text="longDate(order.pickup_date)"></dd>
                        </div>
                        @if ($order['note'])
                            <div>
                                <dt class="text-ink-muted">Catatan pembeli</dt>
                                <dd class="mt-0.5 text-ink">{{ $order['note'] }}</dd>
                            </div>
                        @endif
                    </dl>
                </x-owner.card>
            @endif

            <x-owner.card>
                <x-owner.card-header title="Jejak status" />
                <ol class="border-t border-line px-4 py-5 sm:px-5">
                    <template x-for="(log, index) in logs" :key="log.at + log.status">
                        <li class="relative grid grid-cols-[1rem_minmax(0,1fr)] gap-3 pb-5 last:pb-0">
                            <span class="relative z-10 mt-1.5 h-2.5 w-2.5 rounded-full" :class="index === 0 ? 'bg-accent' : 'bg-control/50'" aria-hidden="true"></span>
                            <span x-show="index < logs.length - 1" class="absolute left-[4.5px] top-5 bottom-0 w-px bg-line" aria-hidden="true"></span>
                            <div class="min-w-0">
                                <p class="text-sm" :class="index === 0 ? 'font-medium text-ink' : 'text-ink'" x-text="statusLabel(log.status)"></p>
                                <p class="mt-0.5 text-sm text-ink-muted" x-text="logText(log, index)"></p>
                                <p class="mt-1 flex flex-wrap gap-x-3 text-xs text-ink-muted tabular-nums">
                                    <span x-text="dateTime(log.at)"></span>
                                    <span x-text="log.actor"></span>
                                </p>
                            </div>
                        </li>
                    </template>
                </ol>
            </x-owner.card>
        </div>

        @if ($order['proof'])
            <x-owner.dialog name="proof" title="Bukti transfer" :description="$order['number']" :meta="\App\Support\Rupiah::format($order['proof']['amount'])">
                <img src="{{ route('owner.orders.proof', $order['number']) }}" alt="Bukti transfer {{ $order['number'] }}" class="mx-auto w-full max-w-xs rounded-2xl border border-ink/[0.07]">
            </x-owner.dialog>
        @endif

        <x-owner.dialog name="reject" title="Tolak bukti transfer" description="Pesanan kembali ke Menunggu Pembayaran dan pembeli bisa mengunggah ulang sebelum batas bayar.">
            <div class="flex flex-wrap gap-2">
                <template x-for="option in rejectReasons" :key="option">
                    <button type="button" @click="reason = option; error = ''" :class="reason === option ? 'border-ink bg-ink text-white' : 'border-ink/15 text-ink hover:border-ink/40'" class="min-h-10 rounded-full border px-3.5 text-sm transition-colors" x-text="option"></button>
                </template>
            </div>
            <label for="reject-reason" class="mt-4 block text-sm font-medium text-ink">Alasan</label>
            <textarea id="reject-reason" x-model="reason" @input="error = ''" rows="3" :aria-invalid="error !== ''" aria-describedby="reject-reason-error" class="form-control mt-1.5 p-3.5" placeholder="Tulis alasan penolakan"></textarea>
            <p id="reject-reason-error" x-show="error" x-text="error" class="error-text mt-1.5"></p>
            <x-slot:footer>
                <x-button variant="outline" x-on:click="closeDialog()">Batal</x-button>
                <x-button variant="danger" x-on:click="submitReject()">Tolak bukti</x-button>
            </x-slot:footer>
        </x-owner.dialog>

        <x-owner.dialog name="cancel" title="Batalkan pesanan" description="Stok dikembalikan otomatis. Refund ditangani di luar sistem.">
            <div class="flex flex-wrap gap-2">
                <template x-for="option in cancelReasons" :key="option">
                    <button type="button" @click="reason = option; error = ''" :class="reason === option ? 'border-ink bg-ink text-white' : 'border-ink/15 text-ink hover:border-ink/40'" class="min-h-10 rounded-full border px-3.5 text-sm transition-colors" x-text="option"></button>
                </template>
            </div>
            <label for="cancel-reason" class="mt-4 block text-sm font-medium text-ink">Alasan</label>
            <textarea id="cancel-reason" x-model="reason" @input="error = ''" rows="3" :aria-invalid="error !== ''" aria-describedby="cancel-reason-error" class="form-control mt-1.5 p-3.5" placeholder="Tulis alasan pembatalan"></textarea>
            <p id="cancel-reason-error" x-show="error" x-text="error" class="error-text mt-1.5"></p>
            <x-slot:footer>
                <x-button variant="outline" x-on:click="closeDialog()">Kembali</x-button>
                <x-button variant="danger" x-on:click="submitCancel()">Batalkan pesanan</x-button>
            </x-slot:footer>
        </x-owner.dialog>

        <x-owner.dialog name="ship" title="Kirim pesanan" description="Pilih perkiraan tanggal barang tiba. Pembeli melihat tanggal ini di detail pesanannya.">
            <div class="{{ $dateChips }}" role="group" aria-label="Estimasi tiba">
                <template x-for="option in dateOptions" :key="option.key">
                    <button type="button" @click="chosenDate = option.key" :aria-pressed="(chosenDate === option.key).toString()" :class="chosenDate === option.key ? 'border-ink bg-ink text-white' : 'border-ink/15 text-ink hover:border-ink/40'" class="{{ $dateChip }}" x-text="option.label"></button>
                </template>
            </div>
            <x-slot:footer>
                <x-button variant="outline" x-on:click="closeDialog()">Batal</x-button>
                <x-button x-on:click="submitShip()">Tandai dikirim</x-button>
            </x-slot:footer>
        </x-owner.dialog>

        <x-owner.dialog name="pickup-date" title="Ubah tanggal ambil" description="Ubah hanya setelah sepakat dengan pembeli. Hari toko tutup tidak bisa dipilih.">
            <div class="{{ $dateChips }}" role="group" aria-label="Tanggal ambil">
                <template x-for="option in dateOptions" :key="option.key">
                    <button type="button" @click="chosenDate = option.key" :aria-pressed="(chosenDate === option.key).toString()" :class="chosenDate === option.key ? 'border-ink bg-ink text-white' : 'border-ink/15 text-ink hover:border-ink/40'" class="{{ $dateChip }}" x-text="option.label"></button>
                </template>
            </div>
            <x-slot:footer>
                <x-button variant="outline" x-on:click="closeDialog()">Batal</x-button>
                <x-button x-on:click="submitPickupDate()">Simpan tanggal</x-button>
            </x-slot:footer>
        </x-owner.dialog>

        <x-owner.dialog name="complete" title="Tandai pesanan selesai?" description="{{ $order['fulfillment'] === 'pickup' ? 'Pastikan nomor pesanan dan nama pengambil cocok sebelum barang diserahkan.' : 'Pakai ini kalau pembeli lupa menekan Pesanan Diterima.' }}">
            <dl class="space-y-2 rounded-2xl bg-surface p-4 text-sm">
                <div class="flex justify-between gap-4">
                    <dt class="text-ink-muted">Nomor pesanan</dt>
                    <dd class="font-medium tabular-nums text-ink">{{ $order['number'] }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-ink-muted">{{ $order['fulfillment'] === 'pickup' ? 'Pengambil' : 'Penerima' }}</dt>
                    <dd class="font-medium text-ink">{{ $order['recipient_name'] }}</dd>
                </div>
            </dl>
            <x-slot:footer>
                <x-button variant="outline" x-on:click="closeDialog()">Batal</x-button>
                <x-button x-on:click="submitComplete()">Tandai selesai</x-button>
            </x-slot:footer>
        </x-owner.dialog>
    </div>
</x-layouts.owner>
