<x-layouts.store :title="'Dashboard Owner'">
    <section class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16">
        <div class="rounded-2xl border border-line bg-surface p-8">
            <p class="text-xs font-semibold uppercase tracking-wide text-accent">Akun Pemilik Toko</p>
            <h1 class="mt-2 font-display text-2xl sm:text-3xl font-extrabold tracking-tight text-ink">
                Halo, {{ $currentUser['name'] ?? 'Owner' }}
            </h1>
            <p class="mt-3 text-sm sm:text-base leading-relaxed text-ink-muted">
                Anda berhasil masuk sebagai pemilik toko (<span class="font-semibold text-ink">owner</span>). Halaman Dashboard Owner lengkap (kelola produk, stok, verifikasi pembayaran, dan pengaturan toko) sedang disiapkan pada tahap pengerjaan berikutnya.
            </p>
            <div class="mt-6 flex flex-wrap items-center gap-3">
                <a href="{{ route('catalog.index') }}" class="btn-press inline-flex min-h-11 items-center rounded-full bg-ink px-6 text-sm font-semibold text-white hover:bg-[#27272A]">
                    Lihat Katalog Publik
                </a>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn-press inline-flex min-h-11 items-center rounded-full border border-control bg-canvas px-5 text-sm font-semibold text-ink hover:bg-surface-alt">
                        Keluar Akun
                    </button>
                </form>
            </div>
        </div>
    </section>
</x-layouts.store>
