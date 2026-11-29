<div x-data="materialCalculator()" class="rounded-3xl bg-surface p-6 sm:p-9">
    <div class="pb-5 border-b border-line/80">
        <h2 class="font-display text-2xl sm:text-title font-medium text-ink">
            Hitung Kebutuhan
        </h2>
    </div>

    <div class="mt-6 flex flex-wrap gap-2">
        @foreach (['granit' => 'Granit 60x60', 'hebel' => 'Bata Hebel', 'cat' => 'Cat 5 kg', 'semen' => 'Semen 50 kg'] as $key => $label)
            <x-chip
                x-on:click="activeKey = '{{ $key }}'"
                x-bind:aria-pressed="activeKey === '{{ $key }}'"
                :aria-pressed="$loop->first ? 'true' : 'false'"
            >{{ $label }}</x-chip>
        @endforeach
    </div>

    <div class="mt-7">
        <div class="flex items-baseline justify-between gap-4">
            <label for="calc-area-range" class="text-sm text-ink-muted">Luas bidang</label>
            <span class="font-display text-2xl font-medium text-ink tabular-nums" x-text="`${area} m²`">20 m²</span>
        </div>
        <input
            id="calc-area-range"
            x-model.number="area"
            type="range"
            min="5"
            max="150"
            step="1"
            value="20"
            class="range-input mt-1 w-full"
        >
    </div>

    <div class="mt-7 rounded-2xl bg-canvas p-5 sm:p-6 shadow-float">
        <p class="text-xs font-medium text-ink-muted" x-text="preset.name">Granit Lantai Abu Matte 60 x 60 cm</p>
        <div class="mt-2.5 flex items-baseline justify-between gap-3">
            <p class="font-display text-3xl font-medium text-ink tabular-nums" x-text="formattedQty">16 dus</p>
            <p class="font-display text-xl font-semibold text-accent tabular-nums" x-text="formattedCost">Rp 2.688.000</p>
        </div>
        <p class="mt-3 text-xs text-ink-muted leading-relaxed" x-text="preset.note">
            1 dus untuk 1,44 m². Sudah ditambah 10% untuk potongan.
        </p>
        <x-button href="/produk/granit-lantai-60x60-matte" x-bind:href="preset.slug" trailingIcon="arrow-up-right" class="mt-5">Lihat Produk</x-button>
    </div>
</div>
