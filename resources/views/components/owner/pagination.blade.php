<div class="flex items-center justify-between gap-3 border-t border-line px-4 py-2 sm:px-5">
    <p class="text-xs text-ink-muted tabular-nums" x-text="pageSummary"></p>
    <div class="flex items-center gap-1">
        <button type="button" @click="goTo(page - 1)" :disabled="page === 1" aria-label="Halaman sebelumnya" class="grid h-11 w-11 place-items-center rounded-full text-ink-muted hover:bg-surface hover:text-ink disabled:pointer-events-none disabled:opacity-30 lg:h-9 lg:w-9">
            <x-icon name="chevron-left" class="h-4 w-4" />
        </button>
        <span class="px-1 text-xs text-ink-muted tabular-nums" x-text="`${page} / ${totalPages}`"></span>
        <button type="button" @click="goTo(page + 1)" :disabled="page === totalPages" aria-label="Halaman berikutnya" class="grid h-11 w-11 place-items-center rounded-full text-ink-muted hover:bg-surface hover:text-ink disabled:pointer-events-none disabled:opacity-30 lg:h-9 lg:w-9">
            <x-icon name="chevron-right" class="h-4 w-4" />
        </button>
    </div>
</div>
