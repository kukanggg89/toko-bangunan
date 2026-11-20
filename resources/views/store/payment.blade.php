@php
    $dueCarbon = \Carbon\Carbon::parse($order['payment_due_at'])->timezone('Asia/Jakarta');
    $rejectedPayments = array_values(array_filter($payments, fn (array $p): bool => $p['status'] === 'ditolak'));
    $latestRejected = $rejectedPayments[0] ?? null;
@endphp

<x-layouts.store :title="'Pembayaran '.$order['order_number']">
    <section x-data="cancelModal" @keydown.escape.window="hide()" class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12">
        <div class="flex flex-wrap items-center justify-between gap-3 pb-7">
            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-ink-muted">Instruksi Pembayaran</p>
                <h1 class="mt-1 font-display text-2xl sm:text-3xl font-medium tracking-tight text-ink tabular-nums">
                    {{ $order['order_number'] }}
                </h1>
            </div>
            <x-status-badge :status="$order['status']" />
        </div>

        @if ($latestRejected)
            <div role="alert" class="mb-6 rounded-2xl bg-[#FEE2E2] p-4 text-sm text-[#991B1B]">
                <p class="font-semibold">Bukti transfer sebelumnya ditolak oleh pemilik toko</p>
                @if (! empty($latestRejected['owner_note']))
                    <p class="mt-1">Alasan: {{ $latestRejected['owner_note'] }}</p>
                @endif
                <p class="mt-1 text-xs">Unggah ulang bukti transfer yang jelas sebelum batas waktu berakhir.</p>
            </div>
        @endif

        <div class="grid grid-cols-1 md:grid-cols-12 gap-6 items-start">
            <div class="md:col-span-6 rounded-3xl bg-surface p-6 sm:p-7 space-y-5">
                <div>
                    <p class="text-xs font-medium text-ink-muted">Total yang harus ditransfer</p>
                    <div class="mt-1.5 flex items-center justify-between gap-3">
                        <p class="font-display text-2xl sm:text-3xl font-semibold text-ink tabular-nums">
                            Rp {{ number_format((int) $order['total'], 0, ',', '.') }}
                        </p>
                        <button
                            type="button"
                            data-copy-text="{{ $order['total'] }}"
                            class="btn-press inline-flex min-h-10 items-center rounded-full border border-ink/20 bg-canvas px-4 text-xs font-medium text-ink hover:border-ink"
                        >
                            Salin nominal
                        </button>
                    </div>
                </div>

                <div class="border-t border-line pt-5">
                    <p class="text-xs font-medium text-ink-muted">Rekening Tujuan</p>
                    <p class="mt-1 font-display text-base font-medium text-ink">{{ $storeSettings['bank_name'] }}</p>
                    <div class="mt-1.5 flex items-center justify-between gap-3">
                        <p class="font-display text-lg font-semibold tracking-wide text-ink tabular-nums">
                            {{ $storeSettings['bank_account_number'] }}
                        </p>
                        <button
                            type="button"
                            data-copy-text="{{ str_replace(' ', '', $storeSettings['bank_account_number']) }}"
                            class="btn-press inline-flex min-h-10 items-center rounded-full border border-ink/20 bg-canvas px-4 text-xs font-medium text-ink hover:border-ink"
                        >
                            Salin rekening
                        </button>
                    </div>
                    <p class="mt-1 text-sm text-ink-muted">a.n. {{ $storeSettings['bank_account_holder'] }}</p>
                </div>

                <div class="border-t border-line pt-5 flex items-center justify-between gap-3">
                    <div>
                        <p class="text-xs font-medium text-ink-muted">Batas waktu transfer</p>
                        <p class="mt-0.5 text-sm font-medium text-ink tabular-nums">{{ $dueCarbon->format('d M Y, H:i') }} WIB</p>
                    </div>
                    <div class="rounded-2xl bg-[#FFEDD5] px-3.5 py-2 text-right">
                        <p class="text-[11px] font-medium text-[#9A3412]">Sisa waktu</p>
                        <p data-countdown-iso="{{ $dueCarbon->toIso8601String() }}" class="font-display text-base font-semibold text-[#9A3412] tabular-nums">--:--:--</p>
                    </div>
                </div>
            </div>

            <div class="md:col-span-6 card-float rounded-3xl p-6 sm:p-7">
                <h2 class="font-display text-xl font-medium text-ink">Unggah Bukti Transfer</h2>
                <p class="mt-1 text-sm text-ink-muted">
                    Format JPG, PNG, atau WebP maksimal 2 MB. Bukti disimpan di penyimpanan privat toko.
                </p>

                <form action="{{ route('orders.payment.upload', $order['order_number']) }}" method="POST" enctype="multipart/form-data" data-prevent-double class="mt-5 space-y-4">
                    @csrf

                    <div>
                        <label for="sender_name" class="block text-sm font-medium text-ink mb-1.5">Nama Pemilik Rekening Pengirim</label>
                        <input
                            id="sender_name"
                            type="text"
                            name="sender_name"
                            value="{{ old('sender_name', $currentUser['name'] ?? '') }}"
                            required
                            placeholder="Sesuai nama pada mutasi rekening"
                            class="w-full h-11 rounded-xl border {{ $errors->has('sender_name') ? 'border-[#991B1B]' : 'border-ink/20' }} bg-canvas px-3.5 text-sm text-ink focus:border-ink focus:outline-none"
                        >
                        @error('sender_name')
                            <p class="mt-1 text-xs font-medium text-[#991B1B]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="proof" class="block text-sm font-medium text-ink mb-1.5">File Bukti Transfer</label>
                        <input
                            id="proof"
                            type="file"
                            name="proof"
                            accept="image/jpeg,image/png,image/webp"
                            data-proof-input
                            required
                            class="block w-full rounded-xl border border-ink/20 bg-canvas px-3 py-2.5 text-sm text-ink file:mr-3 file:rounded-full file:border-0 file:bg-ink file:px-3.5 file:py-1.5 file:text-xs file:font-medium file:text-white"
                        >
                        @error('proof')
                            <p class="mt-1 text-xs font-medium text-[#991B1B]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div data-proof-preview-wrap class="hidden rounded-2xl bg-surface p-3">
                        <p class="text-xs font-medium text-ink-muted mb-2">Pratinjau bukti transfer</p>
                        <img data-proof-preview-img src="" alt="Pratinjau bukti transfer" class="max-h-48 w-full rounded-xl object-contain bg-canvas">
                        <p data-proof-preview-name class="mt-2 text-xs text-ink-muted truncate"></p>
                    </div>

                    <button
                        type="submit"
                        data-loading-text="Mengunggah Bukti..."
                        class="btn-press w-full min-h-11 inline-flex items-center justify-center gap-2 rounded-full bg-ink px-6 py-3 text-sm font-medium text-white hover:bg-[#27272A]"
                    >
                        <x-icon name="upload" class="w-4 h-4" />
                        <span>Kirim Bukti Transfer</span>
                    </button>
                </form>

                <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-line/70 pt-4">
                    <a href="{{ route('account.orders.show', $order['order_number']) }}" class="text-sm font-medium text-ink hover:text-accent transition-colors">
                        Lihat Detail Pesanan
                    </a>

                    <button type="button" @click="show()" class="text-sm font-medium text-[#991B1B] hover:underline">
                        Batalkan Pesanan
                    </button>
                </div>
            </div>
        </div>

        <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="cancel-pay-title">
            <div @click="hide()" x-transition.opacity class="fixed inset-0 bg-ink/45"></div>
            <div x-transition class="relative w-full max-w-md rounded-3xl bg-canvas p-6 sm:p-7 shadow-2xl">
                <h2 id="cancel-pay-title" class="font-display text-xl font-medium text-ink">Batalkan pesanan ini?</h2>
                <p class="mt-2 text-sm text-ink-muted leading-relaxed">
                    Stok material pada pesanan {{ $order['order_number'] }} akan langsung dikembalikan ke katalog.
                </p>
                <div class="mt-6 flex items-center justify-end gap-2.5">
                    <button type="button" @click="hide()" class="btn-press inline-flex min-h-11 items-center rounded-full border border-ink/25 bg-canvas px-5 text-sm font-medium text-ink hover:border-ink">
                        Kembali
                    </button>
                    <form action="{{ route('account.orders.cancel', $order['order_number']) }}" method="POST">
                        @csrf
                        <button type="submit" class="btn-press inline-flex min-h-11 items-center rounded-full bg-[#991B1B] px-5 text-sm font-medium text-white hover:bg-[#7F1D1D]">
                            Ya, Batalkan
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </section>
</x-layouts.store>
