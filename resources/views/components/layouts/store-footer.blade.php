<footer class="scroll-bleed mt-20 bg-night text-night-ink">
    <div class="page-gutter max-w-7xl py-14 sm:py-16">
        <div class="grid grid-cols-1 gap-10 md:grid-cols-12 items-start">
            <div class="md:col-span-4 grid grid-cols-2 gap-6 text-sm">
                <div>
                    <h2 class="heading-footer">Katalog</h2>
                    <ul class="mt-1 text-night-muted">
                        <li><x-layouts.footer-link href="{{ route('catalog.index') }}">Semua Produk</x-layouts.footer-link></li>
                        @foreach (array_slice($globalCategories, 0, 3) as $category)
                            <li><x-layouts.footer-link href="{{ route('catalog.index', ['kategori' => $category['slug']]) }}">{{ $category['name'] }}</x-layouts.footer-link></li>
                        @endforeach
                    </ul>
                </div>
                <div>
                    <h2 class="heading-footer">Layanan</h2>
                    <ul class="mt-1 text-night-muted">
                        <li><x-layouts.footer-link href="{{ route('contact') }}#ongkir">Ongkos Kirim</x-layouts.footer-link></li>
                        <li><x-layouts.footer-link href="{{ route('privacy') }}">Privasi</x-layouts.footer-link></li>
                        @if ($currentUser?->isOwner())
                            <li><x-layouts.footer-link href="{{ route('owner.dashboard') }}">Dashboard Owner</x-layouts.footer-link></li>
                        @elseif ($currentUser)
                            <li><x-layouts.footer-link href="{{ route('account.orders.index') }}">Pesanan Saya</x-layouts.footer-link></li>
                        @else
                            <li><x-layouts.footer-link href="{{ route('login') }}">Masuk</x-layouts.footer-link></li>
                            <li><x-layouts.footer-link href="{{ route('register') }}">Daftar</x-layouts.footer-link></li>
                        @endif
                    </ul>
                </div>
            </div>

            <div class="md:col-span-4 flex items-center md:justify-center self-center">
                <x-media.brand-logo :name="$storeSettings['store_name']" :inverse="true" />
            </div>

            <div class="md:col-span-4 md:text-right text-sm text-night-muted">
                <h2 class="heading-footer">Kontak Toko</h2>
                <div class="mt-1">
                    <p class="flex min-h-11 items-center md:justify-end">{{ $storeSettings['store_address'] }}</p>
                    <p class="flex min-h-11 items-center md:justify-end"><x-layouts.footer-link href="tel:{{ preg_replace('/\D/', '', $storeSettings['store_phone']) }}" class="tabular-nums">{{ $storeSettings['store_phone'] }}</x-layouts.footer-link></p>
                    <p class="flex min-h-11 items-center md:justify-end">{{ $storeSettings['opening_hours'] }}</p>
                </div>
            </div>
        </div>

        <div class="mt-12 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 border-t border-white/10 pt-6 text-xs text-night-muted">
            <p>&copy; {{ date('Y') }} {{ $storeSettings['store_name'] }}.</p>
            <x-layouts.footer-link href="{{ route('privacy') }}">Kebijakan Privasi</x-layouts.footer-link>
        </div>
    </div>
</footer>
