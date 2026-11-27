@props(['code', 'title', 'message'])

<x-layouts.store :title="$title">
    <x-page size="narrow">
        <div class="py-8 text-center">
            <p class="font-display text-5xl font-extrabold text-accent tabular-nums">{{ $code }}</p>
            <h1 class="mt-3 font-display text-2xl font-extrabold text-ink">{{ $title }}</h1>
            <p class="mt-2 text-sm text-ink-muted">{{ $message }}</p>
            <x-button :href="route('home')" class="mt-6">Kembali ke Beranda</x-button>
        </div>
    </x-page>
</x-layouts.store>
