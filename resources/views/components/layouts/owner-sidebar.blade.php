@php
    $menu = [
        ['label' => 'Dashboard', 'route' => 'owner.dashboard', 'icon' => 'squares'],
        ['label' => 'Pesanan', 'route' => 'owner.orders.index', 'icon' => 'receipt'],
        ['label' => 'Penjualan Toko', 'route' => 'owner.store-sales.index', 'icon' => 'storefront'],
        ['label' => 'Produk', 'route' => 'owner.products.index', 'icon' => 'package'],
        ['label' => 'Kategori', 'route' => 'owner.categories.index', 'icon' => 'tag'],
        ['label' => 'Stok', 'route' => 'owner.stock.index', 'icon' => 'stack'],
        ['label' => 'Pembeli', 'route' => 'owner.buyers.index', 'icon' => 'users'],
        ['label' => 'Pengaturan', 'route' => 'owner.settings', 'icon' => 'gear'],
    ];
    $itemClass = 'flex min-h-11 lg:min-h-9 w-full items-center gap-2.5 rounded-lg px-2.5 text-sm transition-colors';
@endphp

<div class="flex min-h-0 flex-1 flex-col">
    <a href="{{ route('owner.dashboard') }}" class="flex min-h-11 items-center gap-2.5 rounded-lg px-2 hover:bg-surface-alt/70">
        <x-media.brand-mark class="h-6 w-auto text-ink" />
        <span class="truncate font-display text-sm font-semibold tracking-tight text-ink">{{ $storeSettings['store_name'] }}</span>
    </a>

    <nav aria-label="Menu owner" class="mt-4 flex flex-col gap-0.5">
        @foreach ($menu as $item)
            @php($active = request()->routeIs($item['route'], str_replace('.index', '.*', $item['route'])))
            <a
                href="{{ route($item['route']) }}"
                @if ($active) aria-current="page" @endif
                @class([$itemClass, 'bg-surface-alt font-medium text-ink' => $active, 'text-ink-muted hover:bg-surface-alt/70 hover:text-ink' => ! $active])
            >
                <x-icon :name="$item['icon']" @class(['h-[18px] w-[18px] shrink-0', 'text-accent' => $active]) />
                <span class="truncate">{{ $item['label'] }}</span>
            </a>
        @endforeach
    </nav>

    <div class="mt-auto flex flex-col gap-0.5 border-t border-line pt-3">
        <a href="{{ route('home') }}" class="{{ $itemClass }} text-ink-muted hover:bg-surface-alt/70 hover:text-ink">
            <x-icon name="arrow-up-right" class="h-[18px] w-[18px] shrink-0" />
            <span>Lihat toko</span>
        </a>
        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="{{ $itemClass }} text-ink-muted hover:bg-surface-alt/70 hover:text-ink">
                <x-icon name="logout" class="h-[18px] w-[18px] shrink-0" />
                <span>Keluar</span>
            </button>
        </form>
        @if ($currentUser)
            <div class="mt-2 flex items-center gap-2.5 px-2 py-1.5">
                <x-media.avatar :initials="$currentUser->initials" class="h-8 w-8" />
                <x-layouts.user-summary :user="$currentUser" />
            </div>
        @endif
    </div>
</div>
