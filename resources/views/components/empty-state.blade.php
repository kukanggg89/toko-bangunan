@props(['icon' => 'package', 'title', 'description', 'actionLabel' => null, 'actionHref' => null])

<div class="rounded-3xl bg-surface px-6 py-12 text-center">
    <div class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-canvas text-ink-muted shadow-[0_2px_8px_rgba(24,24,27,0.06)]">
        <x-icon :name="$icon" class="w-6 h-6" />
    </div>
    <h2 class="font-display text-lg font-medium text-ink">{{ $title }}</h2>
    <p class="mx-auto mt-2 max-w-md text-sm leading-relaxed text-ink-muted">{{ $description }}</p>
    @if ($actionLabel && $actionHref)
        <div class="mt-6">
            <a href="{{ $actionHref }}" class="btn-press inline-flex min-h-11 items-center justify-center rounded-full bg-ink px-6 py-2.5 text-sm font-medium text-white hover:bg-[#27272A]">
                {{ $actionLabel }}
            </a>
        </div>
    @endif
</div>
