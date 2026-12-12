@props(['links', 'current'])

<nav aria-label="Breadcrumb" {{ $attributes->merge(['class' => 'flex flex-wrap items-center gap-2 text-xs sm:text-sm text-ink-muted']) }}>
    @foreach ($links as $label => $href)
        <a href="{{ $href }}" class="-my-3 inline-block py-3 transition-colors hover:text-ink">{{ $label }}</a>
        <span aria-hidden="true">/</span>
    @endforeach
    <span class="text-ink font-medium">{{ $current }}</span>
</nav>
