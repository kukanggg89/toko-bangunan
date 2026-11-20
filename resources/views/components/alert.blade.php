<div id="toast-root" class="fixed bottom-5 right-5 left-5 sm:left-auto z-50 flex flex-col gap-2.5 sm:max-w-sm pointer-events-none">
    @if (session('success'))
        <div data-toast data-toast-ms="3200" role="status" class="toast-enter pointer-events-auto flex items-center gap-3 rounded-2xl bg-ink px-4 py-3.5 text-sm text-white shadow-[0_12px_32px_rgba(24,24,27,0.22)]">
            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#166534] text-white">
                <x-icon name="check" class="w-3.5 h-3.5" />
            </span>
            <p class="flex-1 font-medium leading-snug">{{ session('success') }}</p>
            <button type="button" data-toast-close aria-label="Tutup notifikasi" class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-[#A1A1AA] hover:bg-white/10 hover:text-white">
                <x-icon name="x" class="w-4 h-4" />
            </button>
        </div>
    @endif

    @if (session('cart_removed'))
        <div data-toast data-toast-ms="7000" role="status" class="toast-enter pointer-events-auto flex items-center gap-3 rounded-2xl bg-ink px-4 py-2.5 text-sm text-white shadow-[0_12px_32px_rgba(24,24,27,0.22)]">
            <x-icon name="trash" class="w-5 h-5 shrink-0 text-[#A1A1AA]" />
            <p class="flex-1 font-medium leading-snug">Produk dihapus dari keranjang.</p>
            <form action="{{ route('cart.store') }}" method="POST">
                @csrf
                <input type="hidden" name="product_id" value="{{ session('cart_removed.product_id') }}">
                <input type="hidden" name="quantity" value="{{ session('cart_removed.quantity') }}">
                <button type="submit" class="inline-flex min-h-11 items-center rounded-full px-3 font-semibold text-white underline underline-offset-4 hover:bg-white/10">
                    Urungkan
                </button>
            </form>
            <button type="button" data-toast-close aria-label="Tutup notifikasi" class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-[#A1A1AA] hover:bg-white/10 hover:text-white">
                <x-icon name="x" class="w-4 h-4" />
            </button>
        </div>
    @endif

    @if (session('error'))
        <div data-toast data-toast-ms="5200" role="alert" class="toast-enter pointer-events-auto flex items-center gap-3 rounded-2xl bg-[#991B1B] px-4 py-3.5 text-sm text-white shadow-[0_12px_32px_rgba(153,27,27,0.28)]">
            <x-icon name="alert" class="w-5 h-5 shrink-0 text-white" />
            <p class="flex-1 font-medium leading-snug">{{ session('error') }}</p>
            <button type="button" data-toast-close aria-label="Tutup notifikasi" class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-white/80 hover:bg-white/15 hover:text-white">
                <x-icon name="x" class="w-4 h-4" />
            </button>
        </div>
    @endif

    @if (session('info'))
        <div data-toast data-toast-ms="4000" role="status" class="toast-enter pointer-events-auto flex items-center gap-3 rounded-2xl bg-ink px-4 py-3.5 text-sm text-white shadow-[0_12px_32px_rgba(24,24,27,0.22)]">
            <x-icon name="alert" class="w-5 h-5 shrink-0 text-[#FDBA74]" />
            <p class="flex-1 font-medium leading-snug">{{ session('info') }}</p>
            <button type="button" data-toast-close aria-label="Tutup notifikasi" class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-[#A1A1AA] hover:bg-white/10 hover:text-white">
                <x-icon name="x" class="w-4 h-4" />
            </button>
        </div>
    @endif
</div>
