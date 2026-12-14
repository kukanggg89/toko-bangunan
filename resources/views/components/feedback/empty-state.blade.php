@props(['icon' => 'package', 'title', 'description' => null, 'actionLabel' => null, 'actionHref' => null, 'framed' => false])

<div {{ $attributes->class(['flex flex-col items-center px-6 py-14 text-center', 'rounded-3xl bg-surface' => $framed]) }}>
    <span @class(['grid h-12 w-12 place-items-center rounded-full text-ink-muted', 'bg-canvas' => $framed, 'bg-surface' => ! $framed])>
        <x-icon :name="$icon" class="h-5 w-5" />
    </span>
    <h2 class="heading-section mt-4">{{ $title }}</h2>
    @if ($description)
        <p class="mt-1 max-w-sm text-sm text-ink-muted">{{ $description }}</p>
    @endif
    @if ($actionLabel && $actionHref)
        <x-button :href="$actionHref" class="mt-5">{{ $actionLabel }}</x-button>
    @endif
    {{ $slot }}
</div>
