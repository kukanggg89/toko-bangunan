@props(['paymentDeadlineHours'])

@php
    $reasons = [
        [
            'title' => 'Stok terkunci saat checkout',
            'body' => 'Stok langsung diamankan begitu pesanan dibuat, jadi tidak terbeli orang lain selama Anda transfer.',
        ],
        [
            'title' => 'Armada toko satu kota',
            'body' => 'Semen, besi, dan pasir diantar armada toko. Ongkir dihitung dari jarak dan tampil sebelum bayar.',
        ],
        [
            'title' => 'Batas transfer '.$paymentDeadlineHours.' jam',
            'body' => 'Unggah bukti transfer dari halaman pesanan. Lewat batas waktu, pesanan batal otomatis.',
        ],
        [
            'title' => 'Batal mudah sebelum bayar',
            'body' => 'Selama belum transfer, pesanan bisa dibatalkan sendiri dari detail pesanan.',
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
