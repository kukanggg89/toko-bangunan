@php
    $label = 'mb-1.5 block text-sm font-medium text-ink';
    $input = 'form-control h-11 px-3.5';
@endphp

<x-layouts.owner :title="$product ? $product['name'] : 'Tambah produk'" :back="['href' => route('owner.products.index'), 'label' => 'Produk']">
    <div x-data="productForm(@js($product), @js($context))" class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem] lg:items-start">
        <aside class="order-last lg:sticky lg:top-20">
            <x-owner.card class="p-5">
                <x-owner.switch model="form.is_active" label="Tampil di katalog" description="Produk tersembunyi tidak bisa dibeli dan tidak muncul di kasir." />

                <dl class="mt-5 space-y-3 border-t border-line pt-4 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="text-ink-muted">Varian dijual</dt>
                        <dd class="tabular-nums text-ink" x-text="`${activeVariants} dari ${form.variants.length}`"></dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-ink-muted">Total stok</dt>
                        <dd class="tabular-nums text-ink" x-text="totalStock"></dd>
                    </div>
                </dl>

                <x-button x-on:click="save()" x-bind:disabled="saving" size="lg" class="mt-5 w-full disabled:opacity-60">
                    <span x-text="saving ? 'Menyimpan...' : (isNew ? 'Simpan produk' : 'Simpan perubahan')"></span>
                </x-button>
                @if ($product)
                    <x-button variant="outline" :href="route('catalog.show', $product['slug'])" target="_blank" class="mt-2 w-full">
                        <span>Lihat di toko</span>
                        <x-icon name="arrow-up-right" class="h-4 w-4" />
                    </x-button>
                @endif
            </x-owner.card>
        </aside>

        <div class="flex min-w-0 flex-col gap-6">
            <x-owner.card>
                <x-owner.card-header title="Info produk" />
                <div class="grid gap-4 border-t border-line px-4 py-4 sm:grid-cols-2 sm:px-5">
                    <x-owner.field label="Nama produk" for="product-name" error="error('name')" class="sm:col-span-2">
                        <input id="product-name" type="text" x-model="form.name" @input="clearError('name')" :aria-invalid="Boolean(error('name')).toString()" aria-describedby="product-name-error" maxlength="100" class="{{ $input }}" placeholder="Misal: Semen Portland">
                    </x-owner.field>
                    <x-owner.field label="Kategori" for="product-category" error="error('category_id')">
                        <x-owner.select id="product-category" model="form.category_id" options-expr="categoryOptions" placeholder="Pilih kategori" invalid-expr="Boolean(error('category_id'))" x-effect="form.category_id !== '' && clearError('category_id')" />
                    </x-owner.field>
                    <x-owner.field label="Deskripsi" for="product-description" optional class="sm:col-span-2">
                        <textarea id="product-description" x-model="form.description" rows="3" maxlength="1000" class="form-control p-3.5" placeholder="Kegunaan, ukuran, atau tips pemakaian"></textarea>
                    </x-owner.field>
                </div>
            </x-owner.card>

            <x-owner.card>
                <x-owner.card-header title="Foto" count-expr="`${form.images.length}/5`" />
                <div class="border-t border-line px-4 py-4 sm:px-5">
                    <ul class="grid grid-cols-3 gap-3 sm:grid-cols-5">
                        <template x-for="(image, index) in form.images" :key="image.url">
                            <li class="group relative aspect-square overflow-hidden rounded-xl bg-surface">
                                <img :src="image.url" alt="" class="h-full w-full object-cover">
                                <span x-show="index === 0" class="absolute left-1.5 top-1.5 rounded-full bg-canvas/90 px-2 py-0.5 text-[11px] font-medium text-ink">Sampul</span>
                                <div class="absolute inset-x-1.5 bottom-1.5 flex justify-end gap-1">
                                    <button type="button" x-show="index !== 0" @click="makeCover(image)" class="min-h-8 rounded-full bg-canvas/90 px-2.5 text-[11px] font-medium text-ink hover:bg-canvas">Jadikan sampul</button>
                                    <button type="button" @click="removeImage(image)" aria-label="Hapus foto" class="grid h-8 w-8 place-items-center rounded-full bg-canvas/90 text-ink hover:bg-canvas hover:text-danger">
                                        <x-icon name="trash" class="h-4 w-4" />
                                    </button>
                                </div>
                            </li>
                        </template>
                        <li x-show="form.images.length < 5">
                            <label class="flex aspect-square cursor-pointer flex-col items-center justify-center gap-1.5 rounded-xl border border-dashed border-ink/20 text-ink-muted transition-colors hover:border-ink/40 hover:text-ink focus-ring-within">
                                <x-icon name="upload" class="h-5 w-5" />
                                <span class="text-xs font-medium">Tambah foto</span>
                                <input type="file" accept="image/jpeg,image/png,image/webp" multiple @change="addImages($event)" class="sr-only">
                            </label>
                        </li>
                    </ul>
                    <p x-show="imageError" x-text="imageError" class="error-text mt-3"></p>
                    <p x-show="!imageError" class="mt-3 text-xs text-ink-muted">JPG, PNG, atau WebP, maksimal 2 MB. Foto pertama jadi sampul di katalog.</p>
                </div>
            </x-owner.card>

            <x-owner.card>
                <x-owner.card-header title="Varian" count-expr="form.variants.length">
                    <x-button variant="soft" size="sm" x-on:click="addVariant()">
                        <x-icon name="plus" class="h-4 w-4" />
                        <span>Tambah varian</span>
                    </x-button>
                </x-owner.card-header>

                <div x-ref="variants">
                    <template x-for="(variant, index) in form.variants" :key="variant.key">
                        <div data-variant class="border-t border-line px-4 py-4 sm:px-5">
                            <div class="flex items-center justify-between gap-3">
                                <p class="min-w-0 truncate text-sm font-medium" :class="variant.is_active ? 'text-ink' : 'text-ink-muted'" x-text="variantTitle(variant, index)"></p>
                                <button type="button" x-show="!variant.id && form.variants.length > 1" @click="removeVariant(variant)" class="-mr-2 inline-flex min-h-9 shrink-0 items-center gap-1.5 rounded-full px-3 text-xs font-medium text-ink-muted hover:bg-surface hover:text-danger">
                                    <x-icon name="trash" class="h-4 w-4" />
                                    <span>Hapus</span>
                                </button>
                            </div>

                            <div class="mt-3 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                                <div>
                                    <label :for="`${variant.key}-brand`" class="{{ $label }}">Merek</label>
                                    <input :id="`${variant.key}-brand`" type="text" x-model="variant.brand" maxlength="60" class="{{ $input }}" placeholder="Kosongkan kalau tanpa merek">
                                </div>
                                <div>
                                    <label :for="`${variant.key}-name`" class="{{ $label }}">Nama varian</label>
                                    <input :id="`${variant.key}-name`" type="text" x-model="variant.variant_name" @input="clearError(`variants.${index}.variant_name`)" :aria-invalid="Boolean(error(`variants.${index}.variant_name`)).toString()" maxlength="60" class="{{ $input }}" placeholder="Misal: 50 kg, Putih">
                                    <p x-show="error(`variants.${index}.variant_name`)" x-text="error(`variants.${index}.variant_name`)" class="error-text mt-1.5"></p>
                                </div>
                                <div>
                                    <p class="{{ $label }}">Satuan</p>
                                    <x-owner.select model="variant.unit" options-expr="unitOptions" placeholder="Pilih satuan" invalid-expr="Boolean(error(`variants.${index}.unit`))" x-effect="variant.unit !== '' && clearError(`variants.${index}.unit`)" />
                                    <p x-show="error(`variants.${index}.unit`)" x-text="error(`variants.${index}.unit`)" class="error-text mt-1.5"></p>
                                </div>
                                <div>
                                    <label :for="`${variant.key}-price`" class="{{ $label }}">Harga per satuan</label>
                                    <div class="relative">
                                        <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-sm text-ink-muted">Rp</span>
                                        <input :id="`${variant.key}-price`" type="text" inputmode="numeric" x-model="variant.price" @input="clearError(`variants.${index}.price`)" :aria-invalid="Boolean(error(`variants.${index}.price`)).toString()" class="{{ $input }} pl-10 tabular-nums" placeholder="65000">
                                    </div>
                                    <p x-show="error(`variants.${index}.price`)" x-text="error(`variants.${index}.price`)" class="error-text mt-1.5"></p>
                                </div>
                                <div>
                                    <label :for="`${variant.key}-min`" class="{{ $label }}">Stok minimum</label>
                                    <input :id="`${variant.key}-min`" type="text" inputmode="numeric" x-model="variant.min_stock" @input="clearError(`variants.${index}.min_stock`)" :aria-invalid="Boolean(error(`variants.${index}.min_stock`)).toString()" class="{{ $input }} tabular-nums" placeholder="10">
                                    <p x-show="error(`variants.${index}.min_stock`)" x-text="error(`variants.${index}.min_stock`)" class="error-text mt-1.5"></p>
                                </div>
                                <div x-show="!variant.id">
                                    <label :for="`${variant.key}-stock`" class="{{ $label }}">Stok awal</label>
                                    <input :id="`${variant.key}-stock`" type="text" inputmode="numeric" x-model="variant.initial_stock" @input="clearError(`variants.${index}.initial_stock`)" :aria-invalid="Boolean(error(`variants.${index}.initial_stock`)).toString()" class="{{ $input }} tabular-nums" placeholder="0">
                                    <p x-show="error(`variants.${index}.initial_stock`)" x-text="error(`variants.${index}.initial_stock`)" class="error-text mt-1.5"></p>
                                </div>
                                <div x-show="variant.id">
                                    <p class="{{ $label }}">Stok sekarang</p>
                                    <div class="flex h-11 items-center justify-between gap-2 rounded-xl bg-surface px-3.5 text-sm">
                                        <span class="tabular-nums text-ink" x-text="`${variant.stock} ${variant.unit}`"></span>
                                        <a href="{{ route('owner.stock.index') }}" class="text-xs font-medium text-ink-muted underline-offset-4 hover:text-ink hover:underline">Atur di Stok</a>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                <x-owner.switch model="variant.is_active" label="Dijual" class="sm:w-auto sm:justify-start" />
                                <button type="button" @click="variant.showCalculator = !variant.showCalculator" :aria-expanded="variant.showCalculator.toString()" class="-mx-2 inline-flex min-h-9 items-center gap-1.5 self-start rounded-full px-2 text-sm text-ink-muted hover:text-ink sm:self-auto">
                                    <x-icon name="ruler" class="h-4 w-4" />
                                    <span x-text="variant.calculator_basis ? `Kalkulator: ${basisOptions.find((option) => option.value === variant.calculator_basis).label}` : 'Atur kalkulator material'"></span>
                                    <x-icon name="chevron-down" class="h-4 w-4 transition-transform" x-bind:class="variant.showCalculator && 'rotate-180'" />
                                </button>
                            </div>

                            <div x-show="variant.showCalculator" x-collapse.duration.200ms>
                            <div class="mt-3 grid gap-3 rounded-xl bg-surface/60 p-3 sm:grid-cols-3">
                                <div>
                                    <p class="{{ $label }}">Cara hitung</p>
                                    <x-owner.select model="variant.calculator_basis" options-expr="basisOptions" />
                                </div>
                                <div x-show="variant.calculator_basis">
                                    <label :for="`${variant.key}-capacity`" class="{{ $label }}">Isi per satuan</label>
                                    <div class="relative">
                                        <input :id="`${variant.key}-capacity`" type="text" inputmode="decimal" x-model="variant.capacity_per_unit" @input="clearError(`variants.${index}.capacity_per_unit`)" :aria-invalid="Boolean(error(`variants.${index}.capacity_per_unit`)).toString()" class="{{ $input }} pr-24 tabular-nums" placeholder="12">
                                        <span class="pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-xs text-ink-muted" x-text="`${measure(variant)} / ${variant.unit || 'satuan'}`"></span>
                                    </div>
                                    <p x-show="error(`variants.${index}.capacity_per_unit`)" x-text="error(`variants.${index}.capacity_per_unit`)" class="error-text mt-1.5"></p>
                                </div>
                                <div x-show="variant.calculator_basis">
                                    <label :for="`${variant.key}-waste`" class="{{ $label }}">Cadangan</label>
                                    <div class="relative">
                                        <input :id="`${variant.key}-waste`" type="text" inputmode="numeric" x-model="variant.waste_percent" @input="clearError(`variants.${index}.waste_percent`)" :aria-invalid="Boolean(error(`variants.${index}.waste_percent`)).toString()" class="{{ $input }} pr-9 tabular-nums" placeholder="10">
                                        <span class="pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-sm text-ink-muted">%</span>
                                    </div>
                                    <p x-show="error(`variants.${index}.waste_percent`)" x-text="error(`variants.${index}.waste_percent`)" class="error-text mt-1.5"></p>
                                </div>
                                <p x-show="!variant.calculator_basis" class="self-center text-xs text-ink-muted sm:col-span-2">Varian ini tidak muncul di kalkulator material.</p>
                            </div>
                            </div>
                        </div>
                    </template>
                </div>
            </x-owner.card>
        </div>
    </div>
</x-layouts.owner>
