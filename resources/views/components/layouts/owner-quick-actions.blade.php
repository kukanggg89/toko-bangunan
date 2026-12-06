@php
    $shortcuts = [
        ['label' => 'Catat penjualan', 'route' => 'owner.store-sales.index', 'icon' => 'storefront'],
        ['label' => 'Stok masuk', 'route' => 'owner.stock.index', 'icon' => 'stack'],
        ['label' => 'Tambah produk', 'route' => 'owner.products.index', 'icon' => 'package'],
        ['label' => 'Cek pesanan', 'route' => 'owner.orders.index', 'icon' => 'receipt'],
    ];
@endphp

<div x-data="quickActions" @keydown.escape.window="close(true)" @focusout="closeWhenFocusLeaves($event)">
    <div x-ref="backdrop" @click="close()" class="invisible fixed inset-0 z-40 bg-ink/10 opacity-0"></div>

    <div class="fixed bottom-5 right-5 z-40 flex flex-col items-end gap-3 sm:bottom-6 sm:right-6 lg:bottom-8 lg:right-8">
        <button
            x-ref="trigger"
            type="button"
            @click="toggle()"
            :aria-expanded="open.toString()"
            aria-expanded="false"
            aria-controls="owner-quick-actions"
            :aria-label="open ? 'Tutup shortcut' : 'Buka shortcut'"
            aria-label="Buka shortcut"
            class="grid h-14 w-14 place-items-center rounded-full bg-accent text-white shadow-overlay transition-[transform,background-color] duration-200 hover:bg-accent-hover active:scale-95 motion-reduce:transition-none"
        >
            <span x-ref="icon" class="grid place-items-center">
                <x-icon name="plus" class="h-6 w-6" />
            </span>
        </button>

        <ul id="owner-quick-actions" x-ref="menu" aria-label="Shortcut" :inert="!open" inert class="invisible order-first flex flex-col-reverse items-end gap-2">
            @foreach ($shortcuts as $shortcut)
                <li data-quick-action>
                    <a
                        href="{{ route($shortcut['route']) }}"
                        class="group flex h-11 items-center gap-3 rounded-full border border-ink/[0.07] bg-canvas pl-4 pr-1.5 text-sm font-medium text-ink shadow-card transition-colors duration-200 hover:border-accent hover:bg-accent hover:text-white focus-visible:bg-accent focus-visible:text-white"
                    >
                        {{ $shortcut['label'] }}
                        <span class="grid h-8 w-8 place-items-center rounded-full bg-accent text-white transition-colors duration-200 group-hover:bg-white/15 group-focus-visible:bg-white/15">
                            <x-icon :name="$shortcut['icon']" class="h-4 w-4" />
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
</div>
