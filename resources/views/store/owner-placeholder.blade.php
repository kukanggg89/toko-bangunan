<x-layouts.store :title="'Dashboard Owner'">
    <x-page size="medium">
        <div class="rounded-2xl border border-line bg-surface p-8">
            <h1 class="font-display text-2xl sm:text-3xl font-extrabold tracking-tight text-ink">
                Halo, {{ $currentUser->name }}
            </h1>
            <p class="mt-3 text-sm sm:text-base text-ink-muted">Dashboard owner sedang disiapkan.</p>
            <div class="mt-6 flex flex-wrap items-center gap-3">
                <x-button :href="route('catalog.index')">Lihat Katalog</x-button>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <x-button type="submit" variant="outline">Keluar</x-button>
                </form>
            </div>
        </div>
    </x-page>
</x-layouts.store>
