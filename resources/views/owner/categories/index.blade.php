<x-layouts.owner title="Kategori">
    <x-slot:actions>
        <x-button size="sm" x-data x-on:click="$dispatch('create-category')">
            <x-icon name="plus" class="h-4 w-4" />
            <span>Tambah<span class="sr-only sm:not-sr-only"> kategori</span></span>
        </x-button>
    </x-slot:actions>

    <div x-data="categoryList(@js($categories), @js(['store' => route('owner.categories.store'), 'updateBase' => url('/owner/kategori'), 'destroyBase' => url('/owner/kategori')]))" @create-category.window="openCreate()" class="mx-auto max-w-3xl">
        <x-card.sheet class="overflow-hidden">
            <table x-show="categories.length > 0" class="data-table">
                <x-table.head>
                    <th scope="col" class="pl-5 pr-4">Kategori</th>
                    <th scope="col" class="col-count pr-4 text-right">Produk</th>
                    <th scope="col" class="w-28 pr-5 text-right"><span class="sr-only">Aksi</span></th>
                </x-table.head>
                <tbody>
                    <template x-for="category in sorted" :key="category.id">
                        <tr @click="$event.target.closest('button') || openRename(category)">
                            <td class="pl-5 pr-4 font-medium text-accent" x-text="category.name" :title="category.name"></td>
                            <td class="pr-4 text-right tabular-nums text-ink-muted" x-text="category.products"></td>
                            <td class="pr-3">
                                <div class="flex justify-end">
                                    <button type="button" @click="openRename(category)" :aria-label="`Ubah nama ${category.name}`" title="Ubah nama" class="row-action"><x-icon name="pencil" class="h-4 w-4" /></button>
                                    <button type="button" @click="openDelete(category)" :aria-label="`Hapus ${category.name}`" title="Hapus" data-danger class="row-action"><x-icon name="trash" class="h-4 w-4" /></button>
                                </div>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
            <div x-show="categories.length === 0" x-cloak>
                <x-feedback.empty-state icon="tag" title="Belum ada kategori" />
            </div>
        </x-card.sheet>

        <x-dialog.named name="category" title-expr="target ? 'Ubah nama kategori' : 'Tambah kategori'">
            <x-form.field label="Nama kategori" for="category-name" error-expr="error">
                <input id="category-name" type="text" x-model="name" @input="error = ''" @keydown.enter.prevent="submit()" :aria-invalid="(error !== '').toString()" aria-describedby="category-name-error" maxlength="100" class="form-control h-11 px-3.5" placeholder="Misal: Pipa & Sambungan">
            </x-form.field>
            <x-slot:footer>
                <x-button variant="outline" x-on:click="closeDialog()">Kembali</x-button>
                <x-button x-on:click="submit()"><span x-text="target ? 'Simpan nama' : 'Tambah kategori'"></span></x-button>
            </x-slot:footer>
        </x-dialog.named>

        <x-dialog.named name="delete" title="Hapus kategori" description-expr="target && target.products > 0 ? `${target.name} masih dipakai ${target.products} produk. Pindahkan produknya ke kategori lain dulu.` : `${target?.name ?? ''} akan dihapus permanen.`">
            <x-slot:footer>
                <x-button x-show="target && target.products > 0" x-on:click="closeDialog()">Mengerti</x-button>
                <x-button variant="outline" x-show="target && target.products === 0" x-on:click="closeDialog()">Kembali</x-button>
                <x-button variant="danger" x-show="target && target.products === 0" x-on:click="submitDelete()">Hapus kategori</x-button>
            </x-slot:footer>
        </x-dialog.named>
    </div>
</x-layouts.owner>
