@props(['title', 'subtitle'])

<x-page>
    <div class="mx-auto max-w-md card-float rounded-3xl p-7 sm:p-9">
        <h1 class="font-display text-2xl sm:text-3xl font-medium tracking-tight text-ink">{{ $title }}</h1>
        <p class="mt-1.5 text-sm text-ink-muted">{{ $subtitle }}</p>

        {{ $slot }}

        @isset($footer)
            <p class="mt-6 text-center text-sm text-ink-muted">{{ $footer }}</p>
        @endisset
    </div>
</x-page>
