<x-layouts.store :title="'Akses Ditolak'">
    <section class="max-w-xl mx-auto px-4 sm:px-6 lg:px-8 py-16 text-center">
        <p class="font-display text-5xl font-extrabold text-accent tabular-nums">403</p>
        <h1 class="mt-3 font-display text-2xl font-extrabold text-ink">Akses tidak diizinkan</h1>
        <p class="mt-2 text-sm text-ink-muted">
            Anda tidak memiliki hak akses untuk membuka halaman atau pesanan ini.
        </p>
        <div class="mt-6">
            <a href="{{ route('home') }}" class="btn-press inline-flex min-h-11 items-center rounded-full bg-ink px-6 text-sm font-semibold text-white hover:bg-[#27272A]">
                Kembali ke Beranda
            </a>
        </div>
    </section>
</x-layouts.store>
