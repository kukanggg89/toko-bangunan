@props(['materials'])

<div x-data="materialCalculator(@js($materials))" class="rounded-3xl bg-surface p-6 sm:p-9">
    <h2 class="pb-5 border-b border-line/80 font-display text-2xl sm:text-title font-medium text-ink">Hitung kebutuhan</h2>

    <x-navigation.chip-row class="mt-6" role="group" aria-label="Bahan">
        @foreach ($materials as $index => $material)
            <x-navigation.chip
                x-on:click="selectMaterial({{ $index }})"
                x-bind:aria-pressed="materialIndex === {{ $index }}"
                :aria-pressed="$loop->first ? 'true' : 'false'"
            >{{ $material['name'] }}</x-navigation.chip>
        @endforeach
    </x-navigation.chip-row>

    <x-calculator.amount-field id="home-calc-amount" class="mt-7" />

    <div class="mt-7 rounded-2xl bg-canvas p-5 sm:p-6 shadow-float">
        <x-calculator.estimate />
        <x-button :href="route('calculator')" trailingIcon="arrow-right" class="mt-5">Hitung bahan lain</x-button>
    </div>
</div>
