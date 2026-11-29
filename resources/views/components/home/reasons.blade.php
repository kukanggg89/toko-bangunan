@props(['paymentDeadlineHours'])

@php
    $reasons = [
        [
            'title' => 'Stok terkunci saat checkout',
            'body' => 'Begitu pesanan dibuat, stok langsung dikurangi dan diamankan agar tidak terbeli orang lain selama menunggu transfer.',
        ],
        [
            'title' => 'Armada toko satu kota',
            'body' => 'Material berat seperti semen, besi, dan granit diantar langsung oleh armada toko dengan ongkir sesuai jarak yang tampil sebelum bayar.',
        ],
        [
            'title' => 'Batas transfer '.$paymentDeadlineHours.' jam',
            'body' => 'Transfer ke rekening resmi toko dan unggah bukti dari halaman pesanan. Lewat batas waktu, pesanan batal otomatis dan stok kembali.',
        ],
        [
            'title' => 'Batal mudah sebelum bayar',
            'body' => 'Berubah pikiran sebelum transfer? Batalkan pesanan langsung dari Detail Pesanan dalam satu klik.',
        ],
    ];
@endphp

<div x-data="accordion(null)" class="mt-8 border-y border-line divide-y divide-line">
    @foreach ($reasons as $index => $reason)
        <div>
            <button
                type="button"
                @click="toggle({{ $index }})"
                :aria-expanded="isOpen({{ $index }})"
                aria-controls="reason-panel-{{ $index }}"
                class="flex w-full items-center justify-between gap-4 py-6 sm:py-7 text-left font-display text-lg sm:text-[1.2rem] font-medium text-ink hover:text-accent transition-colors"
            >
                <span>{{ $reason['title'] }}</span>
                <x-icon name="plus" class="w-4 h-4 shrink-0 text-ink transition-transform duration-200" x-bind:class="isOpen({{ $index }}) ? 'rotate-45' : ''" />
            </button>
            <div id="reason-panel-{{ $index }}" class="accordion-panel" :class="isOpen({{ $index }}) ? 'is-open' : ''">
                <div class="accordion-panel-inner">
                    <p class="pb-7 text-sm sm:text-md leading-relaxed text-ink-muted max-w-lg">
                        {{ $reason['body'] }}
                    </p>
                </div>
            </div>
        </div>
    @endforeach
</div>
