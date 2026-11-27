@use('App\Enums\PaymentStatus')

@php
    $dueCarbon = \Carbon\Carbon::parse($order['payment_due_at'])->timezone('Asia/Jakarta');
    $windowMs = max(1, (int) \Carbon\Carbon::parse($order['created_at'])->diffInMilliseconds($dueCarbon));
    $latestRejected = collect($payments)->firstWhere('status', PaymentStatus::Rejected->value);
@endphp

<x-layouts.store :title="'Pembayaran '.$order['order_number']">
    <x-page>
        <x-page-header title="Pembayaran">
            <x-slot:meta>
                <p class="mt-1 flex flex-wrap items-center gap-x-2 text-sm">
                    <span class="font-medium text-ink tabular-nums">{{ $order['order_number'] }}</span>
                    <span aria-hidden="true" class="text-ink-muted">·</span>
                    <x-status-badge :status="$order['status']" />
                </p>
            </x-slot:meta>
            <x-subtle-link :href="route('account.orders.show', $order['order_number'])" trailingIcon="arrow-up-right">Detail pesanan</x-subtle-link>
        </x-page-header>

        <x-checkout-steps :current="3" class="mb-8" />

        @if ($latestRejected)
            <x-notice class="mb-6">
                <p class="font-semibold">Bukti sebelumnya ditolak</p>
                @if (! empty($latestRejected['owner_note']))
                    <p class="mt-1">Alasan: {{ $latestRejected['owner_note'] }}</p>
                @endif
            </x-notice>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8">
            <x-panel class="lg:col-span-5">
                <h2 class="heading-card">Transfer</h2>

                <div class="mt-6 flex items-end justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-sm text-ink-muted">Total</p>
                        <p class="mt-1 font-display text-3xl sm:text-4xl font-semibold text-ink tabular-nums">@rupiah($order['total'])</p>
                    </div>
                    <x-copy-button :text="$order['total']" label="Salin total" />
                </div>

                <div class="mt-6">
                    <div class="flex items-baseline justify-between gap-3 text-sm">
                        <p class="text-ink-muted tabular-nums">Batas {{ $dueCarbon->format('d M, H:i') }} WIB</p>
                        <p class="font-medium text-accent tabular-nums">
                            <span class="sr-only">Sisa waktu</span>
                            <span data-countdown-iso="{{ $dueCarbon->toIso8601String() }}">--:--:--</span>
                        </p>
                    </div>
                    <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-surface" aria-hidden="true">
                        <div
                            data-countdown-progress="{{ $dueCarbon->toIso8601String() }}"
                            data-window-ms="{{ $windowMs }}"
                            class="h-full w-full rounded-full bg-accent"
                        ></div>
                    </div>
                </div>

                <div class="mt-6 border-t border-line pt-6">
                    <p class="text-sm text-ink-muted">{{ $storeSettings['bank_name'] }}</p>
                    <div class="mt-1 flex items-center justify-between gap-3">
                        <p class="font-display text-xl sm:text-2xl font-semibold tracking-wide whitespace-nowrap text-ink tabular-nums">
                            {{ $storeSettings['bank_account_number'] }}
                        </p>
                        <x-copy-button :text="str_replace(' ', '', $storeSettings['bank_account_number'])" label="Salin nomor rekening" />
                    </div>
                    <p class="mt-1 text-sm text-ink-muted">a.n. {{ $storeSettings['bank_account_holder'] }}</p>
                </div>
            </x-panel>

            <x-card title="Unggah bukti" class="lg:col-span-7 flex flex-col">
                <form action="{{ route('orders.payment.upload', $order['order_number']) }}" method="POST" enctype="multipart/form-data" data-prevent-double class="flex flex-1 flex-col gap-5">
                    @csrf

                    <x-form.field label="Nama pengirim" for="sender_name">
                        <x-form.input name="sender_name" :value="old('sender_name', $currentUser['name'] ?? '')" required autocomplete="name" placeholder="Sesuai mutasi rekening" />
                    </x-form.field>

                    <div class="flex flex-1 flex-col">
                        <label
                            for="proof"
                            data-proof-drop
                            class="relative flex flex-1 min-h-40 flex-col items-center justify-center rounded-2xl border-2 border-dashed {{ $errors->has('proof') ? 'border-danger/60' : 'border-ink/20' }} bg-surface/50 p-5 text-center hover:border-ink/40 has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-accent transition-colors"
                        >
                            <input
                                id="proof"
                                type="file"
                                name="proof"
                                accept="image/jpeg,image/png,image/webp"
                                data-proof-input
                                required
                                class="sr-only"
                            >
                            <span data-proof-empty class="flex flex-col items-center gap-3">
                                <x-icon-circle name="upload" tone="canvas" size="lg" class="shadow-float" />
                                <span class="text-sm font-medium text-ink">Pilih foto bukti transfer</span>
                                <span class="text-xs text-ink-muted">JPG, PNG, atau WebP. Maks. 2 MB</span>
                            </span>
                            <span data-proof-preview-wrap class="hidden absolute inset-0">
                                <span class="flex h-full items-center gap-4 p-4 text-left">
                                    <img data-proof-preview-img src="" alt="Pratinjau bukti transfer" class="h-full max-w-[45%] rounded-xl object-contain">
                                    <span class="min-w-0 flex-1">
                                        <span data-proof-preview-name class="block truncate text-xs text-ink-muted"></span>
                                        <span class="mt-1 block text-xs font-medium text-ink underline underline-offset-2">Ganti foto</span>
                                    </span>
                                </span>
                            </span>
                        </label>
                        <x-form.error name="proof" class="mt-1.5" />
                    </div>

                    <x-button type="submit" size="lg" data-loading-text="Mengunggah..." class="w-full">Kirim Bukti</x-button>
                </form>
            </x-card>
        </div>

        <div class="mt-6">
            <x-cancel-order :orderNumber="$order['order_number']" label="Batalkan pesanan" triggerVariant="danger-text" triggerSize="bare" />
        </div>
    </x-page>
</x-layouts.store>
