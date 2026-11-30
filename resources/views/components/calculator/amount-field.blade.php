@props(['id'])

<div {{ $attributes }}>
    <label for="{{ $id }}" class="block text-sm font-medium text-ink mb-1.5" x-text="basis.label">Luas bidang</label>
    <div class="relative">
        <input
            id="{{ $id }}"
            x-model="amount"
            type="text"
            inputmode="decimal"
            maxlength="6"
            autocomplete="off"
            class="w-full h-14 rounded-xl border border-ink/20 bg-canvas pl-4 pr-14 font-display text-2xl font-medium text-ink tabular-nums focus:border-ink focus:outline-none"
        >
        <span class="pointer-events-none absolute inset-y-0 right-4 flex items-center text-sm font-medium text-ink-muted" x-text="basis.unit">m²</span>
    </div>
</div>
