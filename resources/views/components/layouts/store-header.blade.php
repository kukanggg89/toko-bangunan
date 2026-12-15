@php
    $role = $currentUser?->role;
    $link = fn (string $label, string $route, string $pattern, ?string $short = null, bool $badge = false): array => [
        'label' => $label,
        'short' => $short ?? $label,
        'href' => route($route),
        'active' => request()->routeIs($pattern),
        'badge' => $badge,
    ];
    $accountLink = match ($role) {
        'owner' => $link('Dashboard Owner', 'owner.dashboard', 'owner.*', 'Owner'),
        'buyer' => $link('Pesanan Saya', 'account.orders.index', 'account.orders.*', 'Pesanan'),
        default => null,
    };
    $profileLink = $role === 'buyer' ? $link('Profil', 'account.profile.edit', 'account.profile.*') : null;
    $homeLink = $link('Beranda', 'home', 'home');
    $catalogLink = $link('Katalog', 'catalog.index', 'catalog.*');
    $calculatorLink = $link('Kalkulator', 'calculator', 'calculator');
    $contactLink = $link('Pengiriman & Kontak', 'contact', 'contact');
    $primaryLinks = array_filter([$homeLink, $catalogLink, $accountLink, $calculatorLink, $contactLink]);
    $drawerLinks = array_filter([
        $homeLink,
        $catalogLink,
        $canShop ? $link('Keranjang', 'cart.index', 'cart.*', badge: true) : null,
        $accountLink,
        $profileLink,
        $calculatorLink,
        $contactLink,
        $link('Privasi', 'privacy', 'privacy'),
    ]);
@endphp

<div x-data="headerNav" @keydown.escape.window="closeAll()">
    <header class="site-header scroll-bleed sticky top-0 z-40 bg-canvas border-b border-line/60">
        <div class="page-gutter max-w-7xl">
            <div class="flex items-center justify-between h-18 sm:h-20 gap-3 lg:grid lg:grid-cols-12">
                <div class="col-span-6 lg:col-span-3 flex items-center">
                    <x-media.brand-logo :name="$storeSettings['store_name']" />
                </div>

                <nav aria-label="Navigasi utama" class="hidden lg:flex lg:col-span-6 items-center justify-center gap-1 xl:gap-2">
                    @foreach ($primaryLinks as $link)
                        <a href="{{ $link['href'] }}" @class(['inline-flex min-h-11 items-center whitespace-nowrap rounded-full px-2.5 xl:px-4 text-sm font-medium transition-colors', 'text-ink' => $link['active'], 'text-ink-muted hover:text-ink' => ! $link['active']])>
                            <span class="grid justify-items-center">
                                <span @class(['col-start-1 row-start-1', 'font-semibold' => $link['active']])>{{ $link['short'] }}</span>
                                <span class="col-start-1 row-start-1 invisible font-semibold" aria-hidden="true">{{ $link['short'] }}</span>
                            </span>
                        </a>
                    @endforeach
                </nav>

                <div class="col-span-6 lg:col-span-3 flex items-center justify-end gap-1.5 sm:gap-2">
                    <button
                        type="button"
                        @click="toggleSearch()"
                        :aria-expanded="searchOpen"
                        aria-controls="header-search-bar"
                        aria-label="Cari produk"
                        class="transition-control hidden sm:inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full text-ink hover:bg-surface"
                    >
                        <x-icon name="search" class="w-5 h-5" />
                    </button>

                    @if ($canShop)
                    <a
                        href="{{ route('cart.index') }}"
                        aria-label="Keranjang belanja"
                        data-cart-link
                        class="transition-control relative inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full text-ink hover:bg-surface"
                    >
                        <x-icon name="bag" class="w-5 h-5" />
                        <span data-cart-badge class="{{ $cartCount > 0 ? 'inline-flex' : 'hidden' }} absolute right-1 top-1 min-w-4.5 h-4.5 items-center justify-center rounded-full bg-accent px-1 text-[10px] font-bold text-white tabular-nums">
                            {{ $cartCount }}
                        </span>
                    </a>
                    @endif

                    @if ($currentUser)
                        <div class="hidden sm:block relative" @click.outside="accountOpen = false">
                            <button
                                type="button"
                                @click="toggleAccount()"
                                :aria-expanded="accountOpen"
                                aria-haspopup="menu"
                                aria-label="Menu akun {{ $currentUser->name }}"
                                class="transition-control inline-flex h-11 items-center gap-2 rounded-full bg-surface pl-1.5 pr-3.5 text-sm font-medium text-ink hover:bg-surface-alt"
                            >
                                <x-media.avatar :initials="$currentUser->initials" class="h-8 w-8" />
                                <span class="hidden xl:inline max-w-[100px] truncate">{{ $currentUser->first_name }}</span>
                            </button>

                            <div
                                x-show="accountOpen"
                                x-cloak
                                x-transition.opacity.duration.150ms
                                role="menu"
                                class="absolute right-0 mt-2 w-56 rounded-2xl bg-canvas p-2 shadow-overlay"
                            >
                                <x-layouts.user-summary :user="$currentUser" class="px-3 py-2.5 border-b border-line/70" />
                                <div class="pt-1.5 space-y-0.5">
                                    @if ($accountLink)
                                        <a href="{{ $accountLink['href'] }}" role="menuitem" class="flex min-h-10 items-center gap-2.5 rounded-xl px-3 text-sm font-medium text-ink hover:bg-surface">
                                            <x-icon :name="$role === 'owner' ? 'package' : 'receipt'" class="w-4 h-4 text-ink-muted" />
                                            <span>{{ $accountLink['label'] }}</span>
                                        </a>
                                    @endif
                                    @if ($profileLink)
                                        <a href="{{ $profileLink['href'] }}" role="menuitem" class="flex min-h-10 items-center gap-2.5 rounded-xl px-3 text-sm font-medium text-ink hover:bg-surface">
                                            <x-icon name="user" class="w-4 h-4 text-ink-muted" />
                                            <span>{{ $profileLink['label'] }}</span>
                                        </a>
                                    @endif
                                    <form action="{{ route('logout') }}" method="POST">
                                        @csrf
                                        <button type="submit" role="menuitem" class="flex w-full min-h-10 items-center gap-2.5 rounded-xl px-3 text-sm font-medium text-danger hover:bg-danger-soft/60">
                                            <x-icon name="logout" class="w-4 h-4" />
                                            <span>Keluar</span>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="hidden sm:contents">
                            <x-button :href="route('login')">Masuk</x-button>
                        </div>
                    @endif

                    <button
                        type="button"
                        @click="openDrawer()"
                        :aria-expanded="drawerOpen"
                        aria-controls="mobile-nav-drawer"
                        class="lg:hidden inline-flex min-h-11 shrink-0 items-center gap-1.5 rounded-full bg-surface px-3.5 text-sm font-medium text-ink hover:bg-surface-alt"
                    >
                        <x-icon name="menu" class="w-5 h-5" />
                        <span>Menu</span>
                    </button>
                </div>
            </div>
        </div>

        <div id="header-search-bar" x-show="searchOpen" x-cloak x-transition.opacity.duration.150ms class="border-t border-line/60 bg-canvas">
            <div class="max-w-3xl mx-auto px-4 sm:px-6 py-4">
                <x-product.search-suggest id="global-search-input" placeholder="Cari semen, besi, cat, kayu..." inputRef="searchInput">
                    <x-button.icon icon="x" label="Tutup pencarian" x-on:click="closeSearch()" />
                </x-product.search-suggest>
            </div>
        </div>
    </header>

    <div id="mobile-nav-drawer" x-show="drawerOpen" x-cloak class="fixed inset-0 z-50 lg:hidden" role="dialog" aria-modal="true" aria-label="Menu navigasi">
        <div @click="closeDrawer()" x-transition.opacity class="fixed inset-0 bg-ink/45"></div>
        <div x-transition class="fixed inset-y-0 right-0 flex w-full max-w-xs flex-col bg-canvas p-5 shadow-dialog overflow-y-auto">
            <div class="flex items-center justify-between pb-4 border-b border-line">
                <span class="font-display text-base font-semibold text-ink">{{ $storeSettings['store_name'] }}</span>
                <x-button.icon icon="x" label="Tutup menu" x-on:click="closeDrawer()" />
            </div>

            <x-product.search-suggest id="drawer-search-input" placeholder="Cari semen, besi, cat..." class="mt-4 sm:hidden" />

            <nav aria-label="Navigasi seluler" class="mt-4 flex flex-col gap-1">
                @foreach ($drawerLinks as $link)
                    <a href="{{ $link['href'] }}" @class(['flex min-h-11 items-center justify-between rounded-xl px-3.5 text-sm font-medium', 'bg-surface text-ink font-semibold' => $link['active'], 'text-ink-muted hover:bg-surface hover:text-ink' => ! $link['active']])>
                        <span>{{ $link['label'] }}</span>
                        @if ($link['badge'] ?? false)
                            <span data-cart-badge-text class="tabular-nums font-semibold">{{ $cartCount }}</span>
                        @endif
                    </a>
                @endforeach
            </nav>

            <div class="mt-auto pt-5 border-t border-line">
                @if ($currentUser)
                    <div class="flex items-center gap-3 mb-3">
                        <x-media.avatar :initials="$currentUser->initials" class="h-9 w-9" />
                        <x-layouts.user-summary :user="$currentUser" />
                    </div>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <x-button type="submit" variant="outline" class="w-full">Keluar</x-button>
                    </form>
                @else
                    <div class="flex flex-col gap-2">
                        <x-button :href="route('login')">Masuk</x-button>
                        <x-button variant="outline" :href="route('register')">Daftar</x-button>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
