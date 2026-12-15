@props(['preset' => 'all', 'from' => null, 'to' => null])

<div x-data="dateRange(@js($preset), @js($from), @js($to))" class="relative" @reset-filters.window="reset()" @click.outside="open = false; anchor = null" @keydown.escape.stop="if (open) { open = false; anchor = null; $refs.trigger.focus() }">
    <button
        x-ref="trigger"
        type="button"
        @click="toggle()"
        :aria-expanded="open.toString()"
        aria-haspopup="dialog"
        class="toolbar-control flex w-full items-center gap-2 px-4 font-medium whitespace-nowrap sm:w-auto"
    >
        <span class="font-normal text-ink-muted">Waktu</span>
        <span class="flex-1 truncate text-left" :class="preset !== 'all' ? 'text-accent' : 'text-ink'" x-text="triggerLabel"></span>
        <x-icon name="chevron-down" class="h-4 w-4 shrink-0 text-ink-muted transition-transform duration-150" x-bind:class="open ? 'rotate-180' : ''" />
    </button>

    <div
        x-show="open"
        x-cloak
        x-transition:enter="transition duration-200 ease-out-quint motion-reduce:transition-none"
        x-transition:enter-start="-translate-y-1 opacity-0"
        x-transition:enter-end="translate-y-0 opacity-100"
        x-transition:leave="transition duration-100 ease-in motion-reduce:transition-none"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        role="dialog"
        aria-label="Pilih rentang tanggal"
        class="absolute left-0 z-40 mt-2 flex w-[min(34rem,calc(100vw-2rem))] flex-col gap-3 rounded-2xl bg-canvas p-3 shadow-overlay sm:left-auto sm:right-0 sm:flex-row"
    >
        <ul class="grid grid-cols-2 gap-1 sm:flex sm:w-40 sm:shrink-0 sm:flex-col">
            <template x-for="option in presets" :key="option.key">
                <li>
                    <button
                        type="button"
                        @click="choosePreset(option.key, $event)"
                        :class="preset === option.key ? 'bg-surface font-medium text-accent' : 'text-ink hover:bg-surface/80'"
                        class="menu-option"
                        x-text="option.label"
                    ></button>
                </li>
            </template>
        </ul>

        <div class="min-w-0 flex-1 border-t border-line pt-3 sm:border-l sm:border-t-0 sm:pl-3 sm:pt-0">
            <div class="flex items-center justify-between">
                <button type="button" @click="shiftMonth(-1)" aria-label="Bulan sebelumnya" class="grid h-9 w-9 place-items-center rounded-full text-ink-muted hover:bg-surface hover:text-ink">
                    <x-icon name="chevron-left" class="h-4 w-4" />
                </button>
                <p class="text-sm font-medium capitalize text-ink" x-text="monthLabel" aria-live="polite"></p>
                <button type="button" @click="shiftMonth(1)" :disabled="!canGoNext" aria-label="Bulan berikutnya" class="grid h-9 w-9 place-items-center rounded-full text-ink-muted hover:bg-surface hover:text-ink disabled:pointer-events-none disabled:opacity-30">
                    <x-icon name="chevron-right" class="h-4 w-4" />
                </button>
            </div>
            <div class="mt-2 grid grid-cols-7 text-center text-xs text-ink-muted">
                <template x-for="weekday in weekdays" :key="weekday">
                    <span class="py-1" x-text="weekday"></span>
                </template>
            </div>
            <div class="grid grid-cols-7 gap-y-0.5" @mouseleave="hovered = null">
                <template x-for="cell in days" :key="cell.key">
                    <div :class="!cell.blank && isInRange(cell.key) ? 'bg-surface' : ''" class="flex justify-center">
                        <button
                            x-show="!cell.blank"
                            type="button"
                            @click="pick(cell.key, $event)"
                            @mouseenter="hovered = cell.key"
                            :disabled="cell.disabled"
                            :aria-pressed="isEdge(cell.key).toString()"
                            :class="isEdge(cell.key) ? 'bg-ink font-medium text-white' : (cell.isToday ? 'font-semibold text-accent hover:bg-surface' : 'text-ink hover:bg-surface')"
                            class="grid h-9 w-9 place-items-center rounded-full text-sm tabular-nums transition-colors disabled:pointer-events-none disabled:text-ink-muted/40"
                            x-text="cell.day"
                        ></button>
                    </div>
                </template>
            </div>
            <p class="mt-2 text-xs text-ink-muted" x-text="anchor ? 'Pilih tanggal akhir' : 'Pilih tanggal awal dan akhir'"></p>
        </div>
    </div>
</div>
