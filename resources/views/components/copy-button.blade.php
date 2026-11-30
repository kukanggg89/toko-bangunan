@props(['text', 'label'])

<x-button variant="outline" size="sm" :data-copy-text="$text" :aria-label="$label" class="group">
    <span class="grid">
        <span class="col-start-1 row-start-1 inline-flex items-center justify-center gap-1.5 transition duration-100 ease-out delay-75 group-data-copied:-translate-y-0.5 group-data-copied:opacity-0 group-data-copied:delay-0 motion-reduce:transition-none">
            <x-icon name="copy" class="h-3.5 w-3.5" />
            Salin
        </span>
        <span aria-hidden="true" class="col-start-1 row-start-1 inline-flex translate-y-0.5 items-center justify-center gap-1.5 text-success opacity-0 transition duration-100 ease-out group-data-copied:translate-y-0 group-data-copied:opacity-100 group-data-copied:delay-75 motion-reduce:transition-none">
            <x-icon name="check" class="h-3.5 w-3.5" />
            Tersalin
        </span>
    </span>
    <span data-copy-status role="status" class="sr-only"></span>
</x-button>
