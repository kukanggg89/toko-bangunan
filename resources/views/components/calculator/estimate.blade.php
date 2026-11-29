<div {{ $attributes }} aria-live="polite">
    <p class="text-xs font-medium text-ink-muted" x-text="title"></p>
    <div class="mt-2.5 flex items-baseline justify-between gap-3">
        <p class="font-display text-3xl font-medium text-ink tabular-nums" x-text="quantityText"></p>
        <p class="font-display text-xl font-semibold text-accent tabular-nums" x-text="costText"></p>
    </div>
    <p class="mt-3 text-xs leading-relaxed text-ink-muted" x-text="noteText"></p>
</div>
