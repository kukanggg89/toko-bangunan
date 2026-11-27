<x-layouts.store :title="'Dashboard Owner'">
    <x-page size="medium">
        <div class="rounded-2xl border border-line bg-surface p-8">
            <p class="text-xs font-semibold uppercase tracking-wide text-accent">Akun Pemilik Toko</p>
            <h1 class="mt-2 font-display text-2xl sm:text-3xl font-extrabold tracking-tight text-ink">
                Halo, {{ $currentUser['name'] ?? 'Owner' }}
            </h1>
            <p class="mt-3 text-sm sm:text-base leading-relaxed text-ink-muted">
                Anda berhasil masuk sebagai pemilik toko (<span class="font-semibold text-ink">owner</span>). Halaman Dashboard Owner lengkap (kelola produk, stok, verifikasi pembayaran, dan pengaturan toko) sedang disiapkan pada tahap pengerjaan berikutnya.
            </p>
            <div class="mt-6 flex flex-wrap items-center gap-3">
                <x-button :href="route('catalog.index')">Lihat Katalog Publik</x-button>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <x-button type="submit" variant="outline">Keluar Akun</x-button>
                </form>
            </div>
        </div>
    </x-page>
</x-layouts.store>
