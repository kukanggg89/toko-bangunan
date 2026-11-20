@php
    $dueCarbon = \Carbon\Carbon::parse($order['payment_due_at'])->timezone('Asia/Jakarta');
    $windowMs = max(1, (int) \Carbon\Carbon::parse($order['created_at'])->diffInMilliseconds($dueCarbon));
    $rejectedPayments = array_values(array_filter($payments, fn (array $p): bool => $p['status'] === 'ditolak'));
    $latestRejected = $rejectedPayments[0] ?? null;
    $copyButton = 'btn-press inline-flex min-h-11 shrink-0 items-center rounded-full border border-ink/20 bg-canvas px-4 text-xs font-medium text-ink hover:border-ink hover:bg-surface';
@endphp

<x-layouts.store :title="'Pembayaran '.$order['order_number']">
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12">
        <div class="pb-7 flex flex-col sm:flex-row sm:items-end justify-between gap-3">
            <div>
                <h1 class="font-display text-[clamp(1.85rem,3vw,2.6rem)] font-medium tracking-tight text-ink">
                    Pembayaran
                </h1>
                <p class="mt-1 flex flex-wrap items-center gap-x-2 text-sm">
                    <span class="font-medium text-ink tabular-nums">{{ $order['order_number'] }}</span>
                    <span aria-hidden="true" class="text-ink-muted">·</span>
                    <x-status-badge :status="$order['status']" />
                </p>
            </div>
            <a href="{{ route('account.orders.show', $order['order_number']) }}" class="inline-flex min-h-11 items-center gap-1.5 text-sm font-medium text-ink-muted hover:text-ink transition-colors self-start sm:self-auto">
                <span>Detail pesanan</span>
                <x-icon name="arrow-up-right" class="w-4 h-4" />
            </a>
        </div>

        <x-checkout-steps :current="3" class="mb-8" />

        @if ($latestRejected)
            <div role="alert" class="mb-6 rounded-2xl bg-[#FEE2E2] p-4 text-sm text-[#991B1B]">
                <p class="font-semibold">Bukti sebelumnya ditolak</p>
                @if (! empty($latestRejected['owner_note']))
                    <p class="mt-1">Alasan: {{ $latestRejected['owner_note'] }}</p>
                @endif
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-start">
            <div class="lg:col-span-5 rounded-[1.875rem] bg-surface p-2 ring-1 ring-line shadow-float">
                <div class="rounded-[1.375rem] bg-canvas p-4 sm:p-5 shadow-[0_1px_3px_rgba(24,24,27,0.06)]">
                    <h2 class="font-display text-base font-medium text-ink">Transfer</h2>

                    <div class="mt-6 flex items-end justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-sm text-ink-muted">Total</p>
                            <p class="mt-1 font-display text-3xl sm:text-4xl font-semibold text-ink tabular-nums">
                                Rp {{ number_format((int) $order['total'], 0, ',', '.') }}
                            </p>
                        </div>
                        <button type="button" data-copy-text="{{ $order['total'] }}" aria-label="Salin total" class="{{ $copyButton }}">Salin</button>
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
                            <button type="button" data-copy-text="{{ str_replace(' ', '', $storeSettings['bank_account_number']) }}" aria-label="Salin nomor rekening" class="{{ $copyButton }}">Salin</button>
                        </div>
                        <p class="mt-1 text-sm text-ink-muted">a.n. {{ $storeSettings['bank_account_holder'] }}</p>
                    </div>
                </div>
            </div>

            <div class="lg:col-span-7 card-float rounded-3xl p-6 sm:p-7">
                <h2 class="font-display text-base font-medium text-ink">Unggah bukti</h2>

                <form action="{{ route('orders.payment.upload', $order['order_number']) }}" method="POST" enctype="multipart/form-data" data-prevent-double class="mt-6 space-y-5">
                    @csrf

                    <div>
                        <label for="sender_name" class="block text-sm text-ink mb-1.5">Nama pengirim</label>
                        <input
                            id="sender_name"
                            type="text"
                            name="sender_name"
                            value="{{ old('sender_name', $currentUser['name'] ?? '') }}"
                            required
                            autocomplete="name"
                            placeholder="Sesuai mutasi rekening"
                            class="w-full h-11 rounded-xl border {{ $errors->has('sender_name') ? 'border-[#991B1B]' : 'border-ink/20' }} bg-canvas px-3.5 text-sm text-ink focus:border-ink focus:outline-none"
                        >
                        @error('sender_name')
                            <p class="mt-1 text-xs font-medium text-[#991B1B]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label
                            for="proof"
                            data-proof-drop
                            class="flex min-h-52 flex-col items-center justify-center rounded-2xl border-2 border-dashed {{ $errors->has('proof') ? 'border-[#991B1B]/60' : 'border-ink/20' }} bg-surface/50 p-5 text-center hover:border-ink/40 has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-accent transition-colors"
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
                                <span class="flex h-12 w-12 items-center justify-center rounded-full bg-canvas text-ink shadow-float">
                                    <x-icon name="upload" class="w-5 h-5" />
                                </span>
                                <span class="text-sm font-medium text-ink">Pilih foto bukti transfer</span>
                                <span class="text-xs text-ink-muted">JPG, PNG, atau WebP. Maks. 2 MB</span>
                            </span>
                            <span data-proof-preview-wrap class="hidden w-full">
                                <img data-proof-preview-img src="" alt="Pratinjau bukti transfer" class="mx-auto max-h-56 rounded-xl object-contain">
                                <span data-proof-preview-name class="mt-3 block truncate text-xs text-ink-muted"></span>
                                <span class="mt-1 block text-xs font-medium text-ink underline underline-offset-2">Ganti foto</span>
                            </span>
                        </label>
                        @error('proof')
                            <p class="mt-1 text-xs font-medium text-[#991B1B]">{{ $message }}</p>
                        @enderror
                    </div>

                    <button
                        type="submit"
                        data-loading-text="Mengunggah..."
                        class="btn-press w-full min-h-12 inline-flex items-center justify-center rounded-full bg-ink px-6 py-3 text-sm font-medium text-white hover:bg-[#27272A]"
                    >
                        Kirim Bukti
                    </button>
                </form>

                <div class="mt-5 border-t border-line pt-4">
                    <x-confirm-action
                        :action="route('account.orders.cancel', $order['order_number'])"
                        label="Batalkan pesanan"
                        title="Batalkan pesanan ini?"
                        description="Stok material pada pesanan ini akan langsung dikembalikan ke katalog."
                        confirmLabel="Ya, Batalkan"
                        :danger="true"
                        triggerClass="inline-flex min-h-11 items-center text-sm font-medium text-[#991B1B] hover:underline"
                    />
                </div>
            </div>
        </div>
    </section>
</x-layouts.store>
