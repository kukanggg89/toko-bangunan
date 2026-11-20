@php
    $created = \Carbon\Carbon::parse($order['created_at'])->timezone('Asia/Jakarta');
    $due = \Carbon\Carbon::parse($order['payment_due_at'])->timezone('Asia/Jakarta');
@endphp

<x-layouts.store :title="'Pesanan '.$order['order_number']">
    <section x-data="cancelModal" @keydown.escape.window="hide()" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12">
        <div class="mb-5">
            <a href="{{ route('account.orders.index') }}" class="inline-flex min-h-11 items-center gap-1.5 text-sm font-medium text-ink-muted hover:text-ink transition-colors">
                <x-icon name="arrow-left" class="w-4 h-4" />
                <span>Kembali ke Pesanan Saya</span>
            </a>
        </div>

        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-7">
            <div>
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="font-display text-2xl sm:text-3xl font-medium tracking-tight text-ink tabular-nums">
                        {{ $order['order_number'] }}
                    </h1>
                    <x-status-badge :status="$order['status']" />
                </div>
                <p class="mt-1.5 text-sm text-ink-muted tabular-nums">
                    Dibuat pada {{ $created->format('d M Y, H:i') }} WIB
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                @if ($order['status'] === 'menunggu_pembayaran')
                    <a href="{{ route('orders.payment', $order['order_number']) }}" class="btn-press inline-flex min-h-11 items-center rounded-full bg-accent px-5 text-sm font-medium text-white hover:bg-accent-hover">
                        Bayar & Unggah Bukti
                    </a>
                    <button type="button" @click="show()" class="btn-press inline-flex min-h-11 items-center rounded-full border border-[#991B1B]/30 bg-canvas px-5 text-sm font-medium text-[#991B1B] hover:border-[#991B1B] hover:bg-[#FEE2E2]/50">
                        Batalkan Pesanan
                    </button>
                @elseif ($order['status'] === 'dikirim')
                    <form action="{{ route('account.orders.receive', $order['order_number']) }}" method="POST">
                        @csrf
                        <button type="submit" class="btn-press inline-flex min-h-11 items-center rounded-full bg-ink px-6 text-sm font-medium text-white hover:bg-[#27272A]">
                            Pesanan Diterima
                        </button>
                    </form>
                @elseif ($order['status'] === 'selesai')
                    <form action="{{ route('account.orders.reorder', $order['order_number']) }}" method="POST">
                        @csrf
                        <button type="submit" class="btn-press inline-flex min-h-11 items-center rounded-full bg-ink px-6 text-sm font-medium text-white hover:bg-[#27272A]">
                            Pesan Ulang Material Ini
                        </button>
                    </form>
                @endif
            </div>
        </div>

        <div class="mt-2 grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            <div class="lg:col-span-7 space-y-6">
                <div class="card-float rounded-3xl p-6 sm:p-7">
                    <h2 class="font-display text-lg font-medium text-ink">Daftar Material Dipesan</h2>
                    <ul class="mt-4 divide-y divide-line/70">
                        @foreach ($items as $item)
                            <li class="py-4 flex items-center gap-4">
                                @if (! empty($item['image']))
                                    <div class="h-16 w-16 shrink-0 overflow-hidden rounded-2xl bg-surface">
                                        <x-picture :src="$item['image']" :alt="$item['product_name']" width="96" height="96" loading="lazy" class="h-full w-full object-cover" />
                                    </div>
                                @endif
                                <div class="flex-1 min-w-0">
                                    @if (! empty($item['slug']))
                                        <a href="{{ route('catalog.show', $item['slug']) }}" class="font-display text-sm sm:text-base font-medium text-ink hover:text-accent transition-colors">
                                            {{ $item['product_name'] }}
                                        </a>
                                    @else
                                        <p class="font-display text-sm sm:text-base font-medium text-ink">{{ $item['product_name'] }}</p>
                                    @endif
                                    <p class="mt-0.5 text-xs sm:text-sm text-ink-muted tabular-nums">
                                        {{ $item['quantity'] }} {{ $item['unit'] }} &times; Rp {{ number_format((int) $item['price'], 0, ',', '.') }}
                                    </p>
                                </div>
                                <p class="font-display text-sm sm:text-base font-semibold text-ink tabular-nums shrink-0">
                                    Rp {{ number_format((int) $item['subtotal'], 0, ',', '.') }}
                                </p>
                            </li>
                        @endforeach
                    </ul>

                    <dl class="mt-4 space-y-2 border-t border-line pt-4 text-sm">
                        <div class="flex justify-between">
                            <dt class="text-ink-muted">Subtotal material</dt>
                            <dd class="font-medium text-ink tabular-nums">Rp {{ number_format((int) $order['subtotal'], 0, ',', '.') }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-ink-muted">Ongkos kirim ({{ $order['shipping_zone_name'] }})</dt>
                            <dd class="font-medium text-ink tabular-nums">Rp {{ number_format((int) $order['shipping_fee'], 0, ',', '.') }}</dd>
                        </div>
                        <div class="flex justify-between border-t border-line pt-3 text-base">
                            <dt class="font-display font-medium text-ink">Total Pembayaran</dt>
                            <dd class="font-display text-lg font-semibold text-ink tabular-nums">Rp {{ number_format((int) $order['total'], 0, ',', '.') }}</dd>
                        </div>
                    </dl>
                </div>

                <div class="card-float rounded-3xl p-6 sm:p-7">
                    <h2 class="font-display text-lg font-medium text-ink">Alamat & Informasi Pengiriman</h2>
                    <dl class="mt-4 space-y-3.5 text-sm">
                        <div>
                            <dt class="text-xs text-ink-muted">Penerima</dt>
                            <dd class="mt-0.5 font-medium text-ink">{{ $order['recipient_name'] }} · {{ $order['recipient_phone'] }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-ink-muted">Alamat tujuan</dt>
                            <dd class="mt-0.5 text-ink">{{ $order['shipping_address'] }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-ink-muted">Zona layanan</dt>
                            <dd class="mt-0.5 font-medium text-ink">{{ $order['shipping_zone_name'] }}</dd>
                        </div>
                        @if (! empty($order['note']))
                            <div>
                                <dt class="text-xs text-ink-muted">Catatan pembeli</dt>
                                <dd class="mt-0.5 text-ink">{{ $order['note'] }}</dd>
                            </div>
                        @endif
                    </dl>

                    @if ($shipment)
                        <div class="mt-5 rounded-2xl bg-surface p-4 text-sm space-y-1.5">
                            <p class="font-display font-medium text-ink">Armada Toko</p>
                            @if (! empty($shipment['driver_name']))
                                <p class="text-ink-muted">Pengantar: <span class="font-medium text-ink">{{ $shipment['driver_name'] }}</span></p>
                            @endif
                            @if (! empty($shipment['vehicle_note']))
                                <p class="text-ink-muted">Kendaraan: <span class="font-medium text-ink">{{ $shipment['vehicle_note'] }}</span></p>
                            @endif
                            @if (! empty($shipment['estimated_arrival']))
                                <p class="text-ink-muted">Estimasi tiba: <span class="font-medium text-ink">{{ \Carbon\Carbon::parse($shipment['estimated_arrival'])->format('d M Y') }}</span></p>
                            @endif
                            @if (! empty($shipment['notes']))
                                <p class="text-ink-muted">{{ $shipment['notes'] }}</p>
                            @endif
                        </div>
                    @endif
                </div>
            </div>

            <div class="lg:col-span-5 space-y-6">
                <div class="rounded-3xl bg-surface p-6 sm:p-7">
                    <h2 class="font-display text-lg font-medium text-ink">Status Pembayaran</h2>

                    @if ($order['status'] === 'menunggu_pembayaran')
                        <p class="mt-2 text-sm text-ink-muted leading-relaxed">
                            Selesaikan transfer sebelum <span class="font-medium text-ink tabular-nums">{{ $due->format('d M Y, H:i') }} WIB</span> agar pesanan tidak dibatalkan otomatis.
                        </p>
                    @endif

                    @if ($payments === [])
                        <p class="mt-3 text-sm text-ink-muted">Belum ada bukti transfer yang diunggah.</p>
                    @else
                        <div class="mt-4 space-y-3">
                            @foreach ($payments as $payment)
                                <div class="rounded-2xl bg-canvas p-4 text-sm space-y-2 shadow-[0_1px_4px_rgba(24,24,27,0.05)]">
                                    <div class="flex items-center justify-between gap-2">
                                        <x-status-badge :status="$payment['status']" />
                                        <span class="text-xs text-ink-muted tabular-nums">
                                            {{ \Carbon\Carbon::parse($payment['created_at'])->timezone('Asia/Jakarta')->format('d M Y, H:i') }}
                                        </span>
                                    </div>
                                    <p class="text-ink">Pengirim: <span class="font-medium">{{ $payment['sender_name'] ?: '-' }}</span></p>
                                    <p class="text-ink tabular-nums">Nominal: <span class="font-semibold">Rp {{ number_format((int) $payment['amount'], 0, ',', '.') }}</span></p>
                                    @if (! empty($payment['owner_note']))
                                        <p class="text-xs text-ink-muted">Catatan toko: {{ $payment['owner_note'] }}</p>
                                    @endif
                                    @if (! empty($payment['proof_path']))
                                        <a
                                            href="{{ route('orders.payment.proof', ['nomor' => $order['order_number'], 'paymentId' => $payment['id']]) }}"
                                            target="_blank"
                                            rel="noopener"
                                            class="inline-flex min-h-10 items-center text-xs font-medium text-accent hover:underline"
                                        >
                                            Lihat bukti transfer yang diunggah
                                        </a>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="card-float rounded-3xl p-6 sm:p-7">
                    <h2 class="font-display text-lg font-medium text-ink">Jejak Status Pesanan</h2>
                    <ol class="mt-4 space-y-4">
                        @foreach ($logs as $log)
                            <li class="relative pl-5 border-l-2 {{ $loop->first ? 'border-accent' : 'border-line' }}">
                                <p class="text-sm font-medium text-ink">{{ \App\Services\OrderStatusService::label($log['to_status']) }}</p>
                                @if (! empty($log['note']))
                                    <p class="mt-0.5 text-xs text-ink-muted leading-relaxed">{{ $log['note'] }}</p>
                                @endif
                                <p class="mt-1 text-[11px] text-ink-muted tabular-nums">
                                    {{ \Carbon\Carbon::parse($log['created_at'])->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                                </p>
                            </li>
                        @endforeach
                    </ol>
                </div>
            </div>
        </div>

        <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="cancel-detail-title">
            <div @click="hide()" x-transition.opacity class="fixed inset-0 bg-ink/45"></div>
            <div x-transition class="relative w-full max-w-md rounded-3xl bg-canvas p-6 sm:p-7 shadow-2xl">
                <h2 id="cancel-detail-title" class="font-display text-xl font-medium text-ink">Batalkan pesanan ini?</h2>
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
