@props(['model', 'label', 'placeholder'])

<div {{ $attributes->merge(['class' => 'relative']) }}>
    <label class="sr-only" for="{{ $attributes->get('id', 'owner-search') }}">{{ $label }}</label>
    <x-icon name="search" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-muted" />
    <input
        id="{{ $attributes->get('id', 'owner-search') }}"
        type="search"
        x-model.debounce.150ms="{{ $model }}"
        placeholder="{{ $placeholder }}"
        autocomplete="off"
        class="h-11 w-full rounded-full border border-ink/20 bg-canvas pl-10 pr-4 text-sm text-ink placeholder:text-ink-muted transition-colors hover:border-ink/40 focus:border-ink focus:outline-none"
    >
</div>
