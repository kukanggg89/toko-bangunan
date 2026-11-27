<footer class="scroll-bleed mt-20 bg-[#141416] text-[#D4D4D8]">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 sm:py-16">
        <div class="grid grid-cols-1 gap-10 md:grid-cols-12 items-start">
            <div class="md:col-span-4 grid grid-cols-2 gap-6 text-sm">
                <div>
                    <h2 class="font-display text-sm font-medium text-white">Katalog</h2>
                    <ul class="mt-1 text-[#A1A1AA]">
                        <li><a href="{{ route('catalog.index') }}" class="inline-flex min-h-11 items-center hover:text-white transition-colors">Semua Produk</a></li>
                        @foreach (array_slice($globalCategories, 0, 3) as $cat)
                            <li><a href="{{ route('catalog.index', ['kategori' => $cat['slug']]) }}" class="inline-flex min-h-11 items-center hover:text-white transition-colors">{{ $cat['name'] }}</a></li>
                        @endforeach
                    </ul>
                </div>
                <div>
                    <h2 class="font-display text-sm font-medium text-white">Layanan</h2>
                    <ul class="mt-1 text-[#A1A1AA]">
                        <li><a href="{{ route('contact') }}#zona" class="inline-flex min-h-11 items-center hover:text-white transition-colors">Ongkos Kirim</a></li>
                        <li><a href="{{ route('privacy') }}" class="inline-flex min-h-11 items-center hover:text-white transition-colors">Privasi</a></li>
                        @if ($currentUser)
                            <li><a href="{{ route('account.orders.index') }}" class="inline-flex min-h-11 items-center hover:text-white transition-colors">Pesanan Saya</a></li>
                        @else
                            <li><a href="{{ route('login') }}" class="inline-flex min-h-11 items-center hover:text-white transition-colors">Masuk</a></li>
                            <li><a href="{{ route('register') }}" class="inline-flex min-h-11 items-center hover:text-white transition-colors">Daftar</a></li>
                        @endif
                    </ul>
                </div>
            </div>

            <div class="md:col-span-4 flex items-center md:justify-center self-center">
                <a href="{{ route('home') }}" class="flex items-center gap-2.5">
                    <span class="flex h-9 w-9 items-center justify-center rounded-full bg-white text-ink font-display text-xs font-semibold">SJ</span>
                    <span class="font-display text-lg font-semibold text-white">{{ $storeSettings['store_name'] }}</span>
                </a>
            </div>

            <div class="md:col-span-4 md:text-right text-sm text-[#A1A1AA]">
                <h2 class="font-display text-sm font-medium text-white">Kontak Toko</h2>
                <div class="mt-1">
                    <p class="flex min-h-11 items-center md:justify-end">{{ $storeSettings['store_address'] }}</p>
                    <p class="flex min-h-11 items-center md:justify-end"><a href="tel:{{ preg_replace('/\D/', '', $storeSettings['store_phone']) }}" class="inline-flex min-h-11 items-center tabular-nums hover:text-white transition-colors">{{ $storeSettings['store_phone'] }}</a></p>
                    <p class="flex min-h-11 items-center md:justify-end">{{ $storeSettings['opening_hours'] }}</p>
                </div>
            </div>
        </div>

        <div class="mt-12 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 border-t border-white/10 pt-6 text-xs text-[#A1A1AA]">
            <p>&copy; {{ date('Y') }} {{ $storeSettings['store_name'] }}.</p>
            <a href="{{ route('privacy') }}" class="inline-flex min-h-11 items-center hover:text-white transition-colors">Kebijakan Privasi</a>
        </div>
    </div>
</footer>
