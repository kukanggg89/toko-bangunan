<x-layouts.owner title="Kategori">
    <x-slot:actions>
        <x-button size="sm" x-data x-on:click="$dispatch('create-category')">
            <x-icon name="plus" class="h-4 w-4" />
            <span>Tambah<span class="sr-only sm:not-sr-only"> kategori</span></span>
        </x-button>
    </x-slot:actions>

    <div x-data="categoryList(@js($categories))" @create-category.window="openCreate()" class="max-w-3xl">
        <x-owner.card class="overflow-hidden">
            <x-owner.card-header title="Kategori" count-expr="categories.length" />
            <ul class="border-t border-line">
                <template x-for="category in sorted" :key="category.id">
                    <li class="flex items-center gap-3 border-b border-line px-4 py-2.5 last:border-b-0 sm:px-5">
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-sm font-medium text-ink" x-text="category.name"></span>
                            <span class="mt-0.5 block text-xs text-ink-muted tabular-nums" x-text="category.products === 0 ? 'Belum ada produk' : `${category.products} produk`"></span>
                        </span>
                        <button type="button" @click="openRename(category)" :aria-label="`Ubah nama ${category.name}`" class="grid h-11 w-11 shrink-0 place-items-center rounded-full text-ink-muted transition-colors hover:bg-surface hover:text-ink lg:h-9 lg:w-9">
                            <x-icon name="pencil" class="h-4 w-4" />
                        </button>
                        <button type="button" @click="openDelete(category)" :aria-label="`Hapus ${category.name}`" class="grid h-11 w-11 shrink-0 place-items-center rounded-full text-ink-muted transition-colors hover:bg-surface hover:text-danger lg:h-9 lg:w-9">
                            <x-icon name="trash" class="h-4 w-4" />
                        </button>
                    </li>
                </template>
            </ul>
            <div x-show="categories.length === 0" x-cloak>
                <x-owner.empty icon="tag" title="Belum ada kategori" description="Tambah kategori supaya produk mudah dicari pembeli." />
            </div>
        </x-owner.card>

        <x-owner.dialog name="category" title-expr="target ? 'Ubah nama kategori' : 'Tambah kategori'">
            <x-owner.field label="Nama kategori" for="category-name" error="error">
                <input id="category-name" type="text" x-model="name" @input="error = ''" @keydown.enter.prevent="submit()" :aria-invalid="(error !== '').toString()" aria-describedby="category-name-error" maxlength="50" class="form-control h-11 px-3.5" placeholder="Misal: Pipa & Sambungan">
            </x-owner.field>
            <x-slot:footer>
                <x-button variant="outline" x-on:click="closeDialog()">Batal</x-button>
                <x-button x-on:click="submit()"><span x-text="target ? 'Simpan nama' : 'Tambah kategori'"></span></x-button>
            </x-slot:footer>
        </x-owner.dialog>

        <x-owner.dialog name="delete" title="Hapus kategori" description-expr="target && target.products > 0 ? `${target.name} masih dipakai ${target.products} produk. Pindahkan produknya ke kategori lain dulu.` : `${target?.name ?? ''} akan dihapus permanen.`">
            <x-slot:footer>
                <x-button variant="outline" x-on:click="closeDialog()"><span x-text="target && target.products > 0 ? 'Mengerti' : 'Batal'"></span></x-button>
                <x-button variant="danger" x-show="target && target.products === 0" x-on:click="submitDelete()">Hapus kategori</x-button>
            </x-slot:footer>
        </x-owner.dialog>
    </div>
</x-layouts.owner>
