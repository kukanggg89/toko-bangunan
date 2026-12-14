@php
    $shortcuts = [
        ['label' => 'Catat penjualan', 'href' => route('owner.store-sales.create'), 'icon' => 'storefront'],
        ['label' => 'Stok masuk', 'href' => route('owner.stock.index', ['masuk' => 1]), 'icon' => 'stack'],
        ['label' => 'Tambah produk', 'href' => route('owner.products.create'), 'icon' => 'package'],
        ['label' => 'Cek pesanan', 'href' => route('owner.orders.index'), 'icon' => 'receipt'],
    ];
@endphp

<div x-data="quickActions" @keydown.escape.window="close(true)" @focusout="closeWhenFocusLeaves($event)">
    <div x-ref="backdrop" @click="close()" class="invisible fixed inset-0 z-40 bg-ink/10 opacity-0"></div>

    <div class="pointer-events-none fixed bottom-5 right-5 z-40 flex flex-col items-end gap-3 sm:bottom-6 sm:right-6 lg:bottom-8 lg:right-8">
        <button
            x-ref="trigger"
            type="button"
            @click="toggle()"
            :aria-expanded="open.toString()"
            aria-expanded="false"
            aria-controls="owner-quick-actions"
            :aria-label="open ? 'Tutup shortcut' : 'Buka shortcut'"
            aria-label="Buka shortcut"
            class="pointer-events-auto grid h-14 w-14 place-items-center rounded-full bg-accent text-white shadow-overlay transition-[transform,background-color] duration-150 hover:bg-accent-hover active:scale-95 motion-reduce:transition-none"
        >
            <span x-ref="icon" class="grid place-items-center">
                <x-icon name="plus" class="h-6 w-6" />
            </span>
        </button>

        <ul id="owner-quick-actions" x-ref="menu" aria-label="Shortcut" :inert="!open" inert class="pointer-events-auto invisible order-first flex flex-col-reverse items-end gap-2">
            @foreach ($shortcuts as $shortcut)
                <li data-quick-action>
                    <a
                        href="{{ $shortcut['href'] }}"
                        class="group flex h-11 items-center gap-3 rounded-full bg-canvas pl-4 pr-1.5 text-sm font-medium text-ink shadow-card transition-colors duration-75 hover:bg-accent hover:text-white focus-visible:bg-accent focus-visible:text-white"
                    >
                        {{ $shortcut['label'] }}
                        <span class="grid h-8 w-8 place-items-center rounded-full bg-accent text-white transition-colors duration-75 group-hover:bg-white/15 group-focus-visible:bg-white/15">
                            <x-icon :name="$shortcut['icon']" class="h-4 w-4" />
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
</div>
