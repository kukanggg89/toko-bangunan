@php
    $tabs = [
        '' => 'Semua',
        'menunggu_pembayaran' => 'Menunggu Bayar',
        'menunggu_konfirmasi' => 'Konfirmasi',
        'diproses' => 'Diproses',
        'dikirim' => 'Dikirim',
        'selesai' => 'Selesai',
        'dibatalkan' => 'Dibatalkan',
    ];
@endphp

<x-layouts.store :title="'Pesanan Saya'">
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12">
        <div class="pb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <h1 class="font-display text-[clamp(1.85rem,3vw,2.6rem)] font-medium tracking-tight text-ink">
                Pesanan Saya
            </h1>
            <a href="{{ route('catalog.index') }}" class="btn-press inline-flex min-h-11 items-center gap-2 rounded-full bg-ink px-5 text-sm font-medium text-white hover:bg-[#27272A] self-start sm:self-auto">
                <span>Belanja Lagi</span>
                <x-icon name="arrow-up-right" class="w-4 h-4" />
            </a>
        </div>

        <div class="flex items-center gap-2 overflow-x-auto pb-2" role="navigation" aria-label="Filter status pesanan">
            @foreach ($tabs as $key => $label)
                <a
                    href="{{ route('account.orders.index', $key !== '' ? ['status' => $key] : []) }}"
                    class="btn-press inline-flex min-h-11 shrink-0 items-center rounded-full border px-5 text-sm font-medium {{ $statusFilter === $key ? 'bg-ink text-white border-ink' : 'bg-canvas text-ink border-ink/25 hover:border-ink' }}"
                >
                    {{ $label }}
                </a>
            @endforeach
        </div>

        @if ($orders === [])
            <div class="mt-8">
                <x-empty-state
                    icon="receipt"
                    title="Belum ada pesanan"
                    description="{{ $statusFilter !== '' ? 'Tidak ada pesanan dengan status tersebut.' : 'Mulai pilih bahan bangunan dari katalog.' }}"
                    actionLabel="{{ $statusFilter !== '' ? 'Lihat Semua Pesanan' : 'Buka Katalog' }}"
                    :actionHref="$statusFilter !== '' ? route('account.orders.index') : route('catalog.index')"
                />
            </div>
        @else
            <div class="mt-7 space-y-4">
                @foreach ($orders as $order)
                    @php($created = \Carbon\Carbon::parse($order['created_at'])->timezone('Asia/Jakarta'))
                    @php($firstItem = $order['items'][0] ?? null)
                    <article class="card-float-hover rounded-3xl p-5 sm:p-6">
                        <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-line/70">
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                                <a href="{{ route('account.orders.show', $order['order_number']) }}" class="font-display text-base font-medium text-ink hover:text-accent transition-colors tabular-nums">
                                    {{ $order['order_number'] }}
                                </a>
                                <span class="text-xs text-ink-muted tabular-nums">{{ $created->format('d M Y, H:i') }} WIB</span>
                            </div>
                            <x-status-badge :status="$order['status']" />
                        </div>

                        <div class="mt-4 flex flex-col md:flex-row md:items-center justify-between gap-5">
                            <div class="flex items-start gap-4 min-w-0">
                                @if (! empty($firstItem['image']))
                                    <a href="{{ route('account.orders.show', $order['order_number']) }}" class="h-16 w-16 shrink-0 overflow-hidden rounded-2xl bg-surface">
                                        <x-picture
                                            :src="$firstItem['image']"
                                            :alt="$firstItem['product_name']"
                                            width="96"
                                            height="96"
                                            loading="lazy"
                                            class="h-full w-full object-cover"
                                        />
                                    </a>
                                @endif
                                <div class="space-y-1 text-sm min-w-0">
                                    @foreach (array_slice($order['items'], 0, 2) as $item)
                                        <p class="text-ink truncate">
                                            <span class="font-medium">{{ $item['product_name'] }}</span>
                                            <span class="text-ink-muted tabular-nums"> · {{ $item['quantity'] }} {{ $item['unit'] }}</span>
                                        </p>
                                    @endforeach
                                    @if (count($order['items']) > 2)
                                        <p class="text-xs text-ink-muted">+{{ count($order['items']) - 2 }} produk lainnya</p>
                                    @endif
                                    <p class="text-xs text-ink-muted pt-0.5">{{ $order['shipping_zone_name'] }}</p>
                                </div>
                            </div>

                            <div class="flex flex-wrap sm:flex-nowrap items-center justify-between md:justify-end gap-4 pt-3 md:pt-0 border-t md:border-t-0 border-line/60">
                                <div class="text-left md:text-right">
                                    <p class="text-xs text-ink-muted">Total</p>
                                    <p class="font-display text-lg font-semibold text-ink tabular-nums">
                                        Rp {{ number_format((int) $order['total'], 0, ',', '.') }}
                                    </p>
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    @if ($order['status'] === 'menunggu_pembayaran')
                                        <a href="{{ route('orders.payment', $order['order_number']) }}" class="btn-press inline-flex min-h-11 items-center rounded-full bg-accent px-5 text-sm font-medium text-white hover:bg-accent-hover">
                                            Bayar
                                        </a>
                                    @elseif ($order['status'] === 'dikirim')
                                        <form action="{{ route('account.orders.receive', $order['order_number']) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="btn-press inline-flex min-h-11 items-center rounded-full bg-ink px-5 text-sm font-medium text-white hover:bg-[#27272A]">
                                                Pesanan Diterima
                                            </button>
                                        </form>
                                    @elseif ($order['status'] === 'selesai')
                                        <form action="{{ route('account.orders.reorder', $order['order_number']) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="btn-press inline-flex min-h-11 items-center rounded-full border border-ink/25 bg-canvas px-5 text-sm font-medium text-ink hover:border-ink hover:bg-surface">
                                                Pesan Ulang
                                            </button>
                                        </form>
                                    @endif

                                    <a href="{{ route('account.orders.show', $order['order_number']) }}" class="btn-press inline-flex min-h-11 items-center rounded-full border border-ink/25 bg-canvas px-4 text-sm font-medium text-ink hover:border-ink hover:bg-surface">
                                        Detail
                                    </a>
                                </div>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
</x-layouts.store>
