@props(['title', 'subtitle', 'storeName'])

<div class="flex min-h-dvh items-center justify-center px-4 py-10 sm:py-16">
    <div class="w-full max-w-[26rem] card-float rounded-3xl px-6 py-8 sm:px-10 sm:py-10">
        <div class="flex flex-col items-center text-center">
            <x-brand-logo :name="$storeName" />
            <h1 class="mt-6 font-display text-2xl sm:text-[1.75rem] font-semibold tracking-tight text-ink">{{ $title }}</h1>
            <p class="mt-2 text-sm text-ink-muted">{{ $subtitle }}</p>
        </div>

        {{ $slot }}

        @isset($footer)
            <p class="mt-7 text-center text-sm text-ink-muted">{{ $footer }}</p>
        @endisset
    </div>
</div>
