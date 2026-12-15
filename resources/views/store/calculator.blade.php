@php
    $materialOptions = collect($materials)
        ->map(fn (array $material, int $index): array => [
            'value' => $index,
            'label' => $material['name'],
            'meta' => $material['category'],
        ])
        ->all();
@endphp

<x-layouts.store :title="'Kalkulator Bahan'">
    <x-layouts.page>
        <h1 class="heading-page pb-8">Kalkulator Bahan</h1>

        @if ($materials === [])
            <x-feedback.empty-state
                framed
                icon="ruler"
                title="Kalkulator belum tersedia"
                description="Belum ada bahan yang bisa dihitung."
                actionLabel="Lihat katalog"
                :actionHref="route('catalog.index')"
            />
        @else
            <div x-data="materialCalculator(@js($materials), {{ $selectedIndex }})" class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start">
                <div class="lg:col-span-7 space-y-7">
                    <x-form.field label="Bahan" for="calc-material" x-on:change="selectMaterial($event.target.value)">
                        <x-form.select id="calc-material" name="material" :options="$materialOptions" :selected="$selectedIndex" placeholder="" />
                    </x-form.field>

                    <div x-show="material.variants.length > 1" x-cloak>
                        <p id="calc-variant-label" class="mb-1.5 text-sm font-medium text-ink">Varian</p>
                        <div class="flex flex-wrap gap-2" role="group" aria-labelledby="calc-variant-label">
                            <template x-for="(option, index) in material.variants" :key="option.id">
                                <x-navigation.chip x-on:click="variantIndex = index" x-bind:aria-pressed="variantIndex === index" x-text="option.label"></x-navigation.chip>
                            </template>
                        </div>
                    </div>

                    <x-calculator.amount-field id="calc-amount" />
                </div>

                <x-card.panel class="lg:col-span-5 lg:sticky lg:top-28">
                    <x-calculator.estimate />
                    <p x-show="hasAmount && isShort" x-cloak class="mt-3 text-xs font-medium text-danger" x-text="stockText"></p>

                    <form action="{{ route('cart.store') }}" method="POST" data-ajax-cart-add class="mt-6 flex flex-col gap-2.5">
                        @csrf
                        <input type="hidden" name="variant_id" x-bind:value="variant.id">
                        <input type="hidden" name="quantity" x-bind:value="units">
                        @if ($canShop)
                            <x-button type="submit" class="w-full" x-bind:disabled="! hasAmount || isShort">Masukkan ke keranjang</x-button>
                        @endif
                        <x-button variant="outline" :href="$materials[$selectedIndex]['url']" x-bind:href="productUrl" class="w-full">Lihat produk</x-button>
                    </form>
                </x-card.panel>
            </div>
        @endif
    </x-layouts.page>
</x-layouts.store>
