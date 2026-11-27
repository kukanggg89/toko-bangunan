@php
    $userInitials = '';
    if ($currentUser) {
        $parts = preg_split('/\s+/', trim((string) $currentUser['name'])) ?: [];
        $userInitials = mb_strtoupper(mb_substr($parts[0] ?? 'U', 0, 1).mb_substr($parts[1] ?? '', 0, 1));
    }
@endphp

<div x-data="headerNav" @keydown.escape.window="closeAll()">
    <header class="site-header scroll-bleed sticky top-0 z-40 bg-canvas border-b border-line/60">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-18 sm:h-20 gap-3 lg:grid lg:grid-cols-12">
                <div class="col-span-6 lg:col-span-3 flex items-center">
                    <a href="{{ route('home') }}" class="flex items-center gap-2.5 py-1">
                        <span class="flex h-9 w-9 items-center justify-center rounded-full bg-ink text-white font-display text-xs font-semibold tracking-tight">SJ</span>
                        <span class="font-display text-base sm:text-lg font-semibold tracking-tight text-ink">{{ $storeSettings['store_name'] }}</span>
                    </a>
                </div>

                <nav aria-label="Navigasi utama" class="hidden lg:flex lg:col-span-6 items-center justify-center gap-2">
                    <a href="{{ route('home') }}" class="inline-flex min-h-11 items-center rounded-full px-4 text-sm font-medium transition-colors {{ request()->routeIs('home') ? 'text-ink font-semibold' : 'text-ink-muted hover:text-ink' }}">
                        Beranda
                    </a>
                    <a href="{{ route('catalog.index') }}" class="inline-flex min-h-11 items-center rounded-full px-4 text-sm font-medium transition-colors {{ request()->routeIs('catalog.*') ? 'text-ink font-semibold' : 'text-ink-muted hover:text-ink' }}">
                        Katalog
                    </a>
                    @if ($currentUser)
                        @if ($currentUser['role'] === 'owner')
                            <a href="{{ route('owner.dashboard') }}" class="inline-flex min-h-11 items-center rounded-full px-4 text-sm font-medium transition-colors {{ request()->routeIs('owner.*') ? 'text-ink font-semibold' : 'text-ink-muted hover:text-ink' }}">
                                Owner
                            </a>
                        @else
                            <a href="{{ route('account.orders.index') }}" class="inline-flex min-h-11 items-center rounded-full px-4 text-sm font-medium transition-colors {{ request()->routeIs('account.orders.*') ? 'text-ink font-semibold' : 'text-ink-muted hover:text-ink' }}">
                                Pesanan
                            </a>
                        @endif
                    @endif
                    <a href="{{ route('contact') }}" class="inline-flex min-h-11 items-center rounded-full px-4 text-sm font-medium transition-colors {{ request()->routeIs('contact') ? 'text-ink font-semibold' : 'text-ink-muted hover:text-ink' }}">
                        Pengiriman & Kontak
                    </a>
                </nav>

                <div class="col-span-6 lg:col-span-3 flex items-center justify-end gap-1.5 sm:gap-2">
                    <button
                        type="button"
                        @click="toggleSearch()"
                        :aria-expanded="searchOpen"
                        aria-controls="header-search-bar"
                        aria-label="Cari produk"
                        class="btn-press hidden sm:inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full text-ink hover:bg-surface"
                    >
                        <x-icon name="search" class="w-5 h-5" />
                    </button>

                    <a
                        href="{{ route('cart.index') }}"
                        aria-label="Keranjang belanja"
                        class="btn-press relative inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full text-ink hover:bg-surface"
                    >
                        <x-icon name="bag" class="w-5 h-5" />
                        <span data-cart-badge class="{{ $cartCount > 0 ? 'inline-flex' : 'hidden' }} absolute right-1 top-1 min-w-[18px] h-[18px] items-center justify-center rounded-full bg-accent px-1 text-[10px] font-bold text-white tabular-nums">
                            {{ $cartCount }}
                        </span>
                    </a>

                    @if ($currentUser)
                        <div class="hidden sm:block relative" @click.outside="accountOpen = false">
                            <button
                                type="button"
                                @click="toggleAccount()"
                                :aria-expanded="accountOpen"
                                aria-haspopup="menu"
                                aria-label="Menu akun {{ $currentUser['name'] }}"
                                class="btn-press inline-flex h-11 items-center gap-2 rounded-full bg-surface pl-1.5 pr-3.5 text-sm font-medium text-ink hover:bg-surface-alt"
                            >
                                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-ink text-white font-display text-xs font-semibold">
                                    {{ $userInitials }}
                                </span>
                                <span class="hidden xl:inline max-w-[100px] truncate">{{ explode(' ', $currentUser['name'])[0] }}</span>
                            </button>

                            <div
                                x-show="accountOpen"
                                x-cloak
                                x-transition.opacity.duration.150ms
                                role="menu"
                                class="absolute right-0 mt-2 w-56 rounded-2xl bg-canvas p-2 shadow-[0_14px_36px_rgba(24,24,27,0.14),0_0_0_1px_rgba(24,24,27,0.06)]"
                            >
                                <div class="px-3 py-2.5 border-b border-line/70">
                                    <p class="text-sm font-semibold text-ink truncate">{{ $currentUser['name'] }}</p>
                                    <p class="text-xs text-ink-muted truncate">{{ $currentUser['email'] }}</p>
                                </div>
                                <div class="pt-1.5 space-y-0.5">
                                    @if ($currentUser['role'] === 'owner')
                                        <a href="{{ route('owner.dashboard') }}" role="menuitem" class="flex min-h-10 items-center gap-2.5 rounded-xl px-3 text-sm font-medium text-ink hover:bg-surface">
                                            <x-icon name="package" class="w-4 h-4 text-ink-muted" />
                                            <span>Dashboard Owner</span>
                                        </a>
                                    @else
                                        <a href="{{ route('account.orders.index') }}" role="menuitem" class="flex min-h-10 items-center gap-2.5 rounded-xl px-3 text-sm font-medium text-ink hover:bg-surface">
                                            <x-icon name="receipt" class="w-4 h-4 text-ink-muted" />
                                            <span>Pesanan Saya</span>
                                        </a>
                                    @endif
                                    <form action="{{ route('logout') }}" method="POST">
                                        @csrf
                                        <button type="submit" role="menuitem" class="flex w-full min-h-10 items-center gap-2.5 rounded-xl px-3 text-sm font-medium text-[#991B1B] hover:bg-[#FEE2E2]/60">
                                            <x-icon name="logout" class="w-4 h-4" />
                                            <span>Keluar</span>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @else
                        <a href="{{ route('login') }}" class="btn-press hidden sm:inline-flex min-h-11 items-center rounded-full bg-ink px-5 text-sm font-medium text-white hover:bg-[#27272A]">
                            Masuk
                        </a>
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
                <form action="{{ route('catalog.index') }}" method="GET" role="search" class="flex items-center gap-2">
                    <label for="global-search-input" class="sr-only">Cari bahan bangunan</label>
                    <div class="relative flex-1">
                        <x-icon name="search" class="w-4 h-4 text-ink-muted absolute left-4 top-3.5 pointer-events-none" />
                        <input
                            id="global-search-input"
                            x-ref="searchInput"
                            type="search"
                            name="q"
                            value="{{ request('q') }}"
                            placeholder="Cari semen, bata ringan, besi, cat, granit..."
                            class="w-full h-11 rounded-full bg-surface pl-10 pr-4 text-sm text-ink placeholder:text-ink-muted focus:bg-canvas focus:ring-2 focus:ring-ink focus:outline-none"
                        >
                    </div>
                    <button type="submit" class="btn-press min-h-11 rounded-full bg-ink px-5 text-sm font-medium text-white hover:bg-[#27272A]">
                        Cari
                    </button>
                    <button type="button" @click="closeSearch()" aria-label="Tutup pencarian" class="inline-flex h-11 w-11 items-center justify-center rounded-full bg-surface text-ink hover:bg-surface-alt">
                        <x-icon name="x" class="w-4 h-4" />
                    </button>
                </form>
            </div>
        </div>
    </header>

    <div id="mobile-nav-drawer" x-show="drawerOpen" x-cloak class="fixed inset-0 z-50 lg:hidden" role="dialog" aria-modal="true" aria-label="Menu navigasi">
        <div @click="closeDrawer()" x-transition.opacity class="fixed inset-0 bg-ink/45"></div>
        <div x-transition class="fixed inset-y-0 right-0 flex w-full max-w-xs flex-col bg-canvas p-5 shadow-2xl overflow-y-auto" data-lenis-prevent>
            <div class="flex items-center justify-between pb-4 border-b border-line">
                <span class="font-display text-base font-semibold text-ink">{{ $storeSettings['store_name'] }}</span>
                <button type="button" @click="closeDrawer()" aria-label="Tutup menu" class="inline-flex h-11 w-11 items-center justify-center rounded-full bg-surface text-ink hover:bg-surface-alt">
                    <x-icon name="x" class="w-5 h-5" />
                </button>
            </div>

            <form action="{{ route('catalog.index') }}" method="GET" role="search" class="mt-4 flex items-center gap-2 sm:hidden">
                <label for="drawer-search-input" class="sr-only">Cari bahan bangunan</label>
                <div class="relative flex-1">
                    <x-icon name="search" class="w-4 h-4 text-ink-muted absolute left-4 top-3.5 pointer-events-none" />
                    <input
                        id="drawer-search-input"
                        type="search"
                        name="q"
                        value="{{ request('q') }}"
                        placeholder="Cari semen, besi, cat..."
                        class="w-full h-11 rounded-full bg-surface pl-10 pr-4 text-sm text-ink placeholder:text-ink-muted focus:bg-canvas focus:ring-2 focus:ring-ink focus:outline-none"
                    >
                </div>
                <button type="submit" class="btn-press min-h-11 rounded-full bg-ink px-4 text-sm font-medium text-white hover:bg-[#27272A]">
                    Cari
                </button>
            </form>

            <nav aria-label="Navigasi seluler" class="mt-4 flex flex-col gap-1">
                <a href="{{ route('home') }}" class="flex min-h-11 items-center rounded-xl px-3.5 text-sm font-medium {{ request()->routeIs('home') ? 'bg-surface text-ink font-semibold' : 'text-ink-muted hover:bg-surface hover:text-ink' }}">Beranda</a>
                <a href="{{ route('catalog.index') }}" class="flex min-h-11 items-center rounded-xl px-3.5 text-sm font-medium {{ request()->routeIs('catalog.*') ? 'bg-surface text-ink font-semibold' : 'text-ink-muted hover:bg-surface hover:text-ink' }}">Katalog</a>
                <a href="{{ route('cart.index') }}" class="flex min-h-11 items-center justify-between rounded-xl px-3.5 text-sm font-medium {{ request()->routeIs('cart.*') ? 'bg-surface text-ink font-semibold' : 'text-ink-muted hover:bg-surface hover:text-ink' }}">
                    <span>Keranjang</span>
                    <span data-cart-badge-text class="tabular-nums font-semibold">{{ $cartCount }}</span>
                </a>
                @if ($currentUser && $currentUser['role'] === 'buyer')
                    <a href="{{ route('account.orders.index') }}" class="flex min-h-11 items-center rounded-xl px-3.5 text-sm font-medium {{ request()->routeIs('account.orders.*') ? 'bg-surface text-ink font-semibold' : 'text-ink-muted hover:bg-surface hover:text-ink' }}">Pesanan Saya</a>
                @elseif ($currentUser && $currentUser['role'] === 'owner')
                    <a href="{{ route('owner.dashboard') }}" class="flex min-h-11 items-center rounded-xl px-3.5 text-sm font-medium {{ request()->routeIs('owner.*') ? 'bg-surface text-ink font-semibold' : 'text-ink-muted hover:bg-surface hover:text-ink' }}">Dashboard Owner</a>
                @endif
                <a href="{{ route('contact') }}" class="flex min-h-11 items-center rounded-xl px-3.5 text-sm font-medium {{ request()->routeIs('contact') ? 'bg-surface text-ink font-semibold' : 'text-ink-muted hover:bg-surface hover:text-ink' }}">Pengiriman & Kontak</a>
                <a href="{{ route('privacy') }}" class="flex min-h-11 items-center rounded-xl px-3.5 text-sm font-medium {{ request()->routeIs('privacy') ? 'bg-surface text-ink font-semibold' : 'text-ink-muted hover:bg-surface hover:text-ink' }}">Privasi</a>
            </nav>

            <div class="mt-auto pt-5 border-t border-line">
                @if ($currentUser)
                    <div class="flex items-center gap-3 mb-3">
                        <span class="flex h-9 w-9 items-center justify-center rounded-full bg-ink text-white font-display text-xs font-semibold">{{ $userInitials }}</span>
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-ink truncate">{{ $currentUser['name'] }}</p>
                            <p class="text-xs text-ink-muted truncate">{{ $currentUser['email'] }}</p>
                        </div>
                    </div>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="w-full min-h-11 rounded-full bg-surface text-sm font-medium text-[#991B1B] hover:bg-[#FEE2E2]/70">
                            Keluar
                        </button>
                    </form>
                @else
                    <div class="flex flex-col gap-2">
                        <a href="{{ route('login') }}" class="flex min-h-11 items-center justify-center rounded-full bg-ink text-sm font-medium text-white hover:bg-[#27272A]">
                            Masuk
                        </a>
                        <a href="{{ route('register') }}" class="flex min-h-11 items-center justify-center rounded-full bg-surface text-sm font-medium text-ink hover:bg-surface-alt">
                            Daftar
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
