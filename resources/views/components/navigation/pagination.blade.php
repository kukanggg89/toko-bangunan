<nav x-show="filtered.length > 0" aria-label="Halaman" class="flex items-center justify-between gap-3 px-1">
    <p class="text-sm text-ink-muted tabular-nums"><span class="hidden sm:inline">Menampilkan </span><span x-text="pageRange"></span><span class="hidden sm:inline" x-text="` ${pageNoun}`"></span></p>
    <div class="flex items-center gap-1">
        <button type="button" @click="goTo(page - 1)" :disabled="page === 1" aria-label="Halaman sebelumnya" class="page-step">
            <x-icon name="chevron-left" class="h-4 w-4" />
            <span class="hidden sm:inline">Sebelumnya</span>
        </button>
        <template x-for="item in pageItems" :key="item">
            <span class="contents">
                <span x-show="typeof item === 'string'" aria-hidden="true" class="hidden h-9 w-6 place-items-center text-sm text-ink-muted sm:grid">...</span>
                <button type="button" x-show="typeof item === 'number'" @click="goTo(item)" :aria-current="item === page ? 'page' : null" :aria-label="`Halaman ${item}`" x-text="item" :class="item === page ? 'bg-accent text-white' : 'text-ink-muted hover:bg-ink/5 hover:text-ink'" class="hidden h-11 min-w-11 place-items-center rounded-xl px-2 text-sm font-medium tabular-nums transition-colors sm:grid lg:h-9 lg:min-w-9"></button>
            </span>
        </template>
        <button type="button" @click="goTo(page + 1)" :disabled="page === totalPages" aria-label="Halaman berikutnya" class="page-step">
            <span class="hidden sm:inline">Berikutnya</span>
            <x-icon name="chevron-right" class="h-4 w-4" />
        </button>
    </div>
</nav>
