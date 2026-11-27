@props(['icon' => 'package', 'title', 'description', 'actionLabel' => null, 'actionHref' => null])

<div {{ $attributes->merge(['class' => 'rounded-3xl bg-surface px-6 py-12 text-center']) }}>
    <div class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-canvas text-ink-muted shadow-[0_2px_8px_rgba(24,24,27,0.06)]">
        <x-icon :name="$icon" class="w-6 h-6" />
    </div>
    <h2 class="heading-section">{{ $title }}</h2>
    <p class="mx-auto mt-2 max-w-md text-sm leading-relaxed text-ink-muted">{{ $description }}</p>
    @if ($actionLabel && $actionHref)
        <x-button :href="$actionHref" class="mt-6">{{ $actionLabel }}</x-button>
    @endif
</div>
