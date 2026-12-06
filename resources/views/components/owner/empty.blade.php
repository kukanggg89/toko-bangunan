@props(['icon' => 'search', 'title', 'description' => null])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center px-6 py-14 text-center']) }}>
    <span class="grid h-11 w-11 place-items-center rounded-full bg-surface text-ink-muted">
        <x-icon :name="$icon" class="h-5 w-5" />
    </span>
    <p class="mt-4 text-sm font-medium text-ink">{{ $title }}</p>
    @if ($description)
        <p class="mt-1 max-w-xs text-sm text-ink-muted">{{ $description }}</p>
    @endif
    {{ $slot }}
</div>
