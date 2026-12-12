@props(['icon', 'title', 'subject', 'at', 'href', 'tone' => 'muted', 'amount' => null])

<li class="group/item relative">
    <span aria-hidden="true" class="absolute top-10 -bottom-2 left-4 w-px bg-line group-last/item:hidden"></span>
    <a href="{{ $href }}" class="-mx-2 flex items-start gap-3 rounded-xl p-2 transition-colors duration-200 hover:bg-ink/[0.035] focus-visible:bg-ink/[0.035]">
        <span class="tone-{{ $tone }} grid size-8 shrink-0 place-items-center rounded-full bg-(--tone)/10 text-(--tone-ink)">
            <x-icon :name="$icon" class="h-4 w-4" />
        </span>
        <span class="min-w-0 flex-1">
            <span class="block truncate text-sm font-medium text-ink">{{ $subject }}</span>
            <span class="block truncate text-xs text-ink-muted">
                {{ $title }},
                <time datetime="{{ $at }}" x-relative-time class="tabular-nums">{{ \App\Support\Elapsed::since($at) }}</time>
            </span>
        </span>
        @if ($amount !== null)
            <span class="shrink-0 text-sm font-medium tabular-nums text-ink">{{ \App\Support\Rupiah::short($amount) }}</span>
        @endif
    </a>
</li>
