@props(['paginator', 'noun'])

@if ($paginator->total() > 0)
    @php
        $page = $paginator->currentPage();
        $last = $paginator->lastPage();
        $pages = collect([1, $page - 1, $page, $page + 1, $last])
            ->filter(fn (int $item): bool => $item >= 1 && $item <= $last)
            ->unique()
            ->sort()
            ->values();
        $items = $pages->flatMap(fn (int $item, int $index) => $index > 0 && $item - $pages[$index - 1] > 1 ? ['gap-'.$item, $item] : [$item]);
    @endphp
    <nav aria-label="Halaman" class="flex items-center justify-between gap-3 px-1">
        <p class="text-sm text-ink-muted tabular-nums"><span class="hidden sm:inline">Menampilkan </span>{{ $paginator->firstItem() }}-{{ $paginator->lastItem() }} dari {{ $paginator->total() }}<span class="hidden sm:inline"> {{ $noun }}</span></p>
        <div class="flex items-center gap-1">
            @if ($paginator->onFirstPage())
                <span aria-disabled="true" class="page-step pointer-events-none opacity-40">
                    <x-icon name="chevron-left" class="h-4 w-4" />
                    <span class="hidden sm:inline">Sebelumnya</span>
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" aria-label="Halaman sebelumnya" class="page-step">
                    <x-icon name="chevron-left" class="h-4 w-4" />
                    <span class="hidden sm:inline">Sebelumnya</span>
                </a>
            @endif
            @foreach ($items as $item)
                @if (is_string($item))
                    <span aria-hidden="true" class="hidden h-9 w-6 place-items-center text-sm text-ink-muted sm:grid">...</span>
                @else
                    <a
                        href="{{ $paginator->url($item) }}"
                        @if ($item === $page) aria-current="page" @endif
                        aria-label="Halaman {{ $item }}"
                        @class([
                            'hidden h-11 min-w-11 place-items-center rounded-xl px-2 text-sm font-medium tabular-nums transition-colors sm:grid lg:h-9 lg:min-w-9',
                            'bg-accent text-white' => $item === $page,
                            'text-ink-muted hover:bg-ink/5 hover:text-ink' => $item !== $page,
                        ])
                    >{{ $item }}</a>
                @endif
            @endforeach
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" aria-label="Halaman berikutnya" class="page-step">
                    <span class="hidden sm:inline">Berikutnya</span>
                    <x-icon name="chevron-right" class="h-4 w-4" />
                </a>
            @else
                <span aria-disabled="true" class="page-step pointer-events-none opacity-40">
                    <span class="hidden sm:inline">Berikutnya</span>
                    <x-icon name="chevron-right" class="h-4 w-4" />
                </span>
            @endif
        </div>
    </nav>
@endif
