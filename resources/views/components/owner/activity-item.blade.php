@props(['icon', 'title', 'subject', 'at', 'href', 'amount' => null])

<li class="group/item relative">
    <span aria-hidden="true" class="absolute top-10 -bottom-2 left-4 w-px bg-line group-last/item:hidden"></span>
    <a href="{{ $href }}" class="-mx-2 flex items-start gap-3 rounded-xl p-2 transition-colors duration-200 hover:bg-ink/[0.035] focus-visible:bg-ink/[0.035]">
        <span class="grid size-8 shrink-0 place-items-center rounded-full bg-surface text-ink-muted">
            <x-icon :name="$icon" class="h-4 w-4" />
        </span>
        <span class="min-w-0 flex-1 pt-0.5">
            <span class="block truncate text-sm text-ink"><span class="font-medium">{{ $title }}</span></span>
            <span class="block truncate text-xs text-ink-muted">{{ $subject }}</span>
        </span>
        <span class="flex shrink-0 flex-col items-end pt-0.5 text-right">
            @if ($amount !== null)
                <span class="text-sm font-medium tabular-nums text-ink">{{ \App\Support\Rupiah::short($amount) }}</span>
            @endif
            <time datetime="{{ $at }}" x-relative-time class="text-xs tabular-nums text-ink-muted">{{ \Carbon\CarbonImmutable::parse($at)->diffForHumans() }}</time>
        </span>
    </a>
</li>
