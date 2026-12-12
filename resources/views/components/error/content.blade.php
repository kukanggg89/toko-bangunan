@props(['code', 'title', 'message'])

<div {{ $attributes->class(['py-8 text-center']) }}>
    <p class="font-display text-5xl font-extrabold text-accent tabular-nums">{{ $code }}</p>
    <h1 class="mt-3 font-display text-2xl font-extrabold text-ink">{{ $title }}</h1>
    <p class="mt-2 text-sm text-ink-muted">{{ $message }}</p>
    <a href="{{ url('/') }}" class="transition-control mt-6 inline-flex min-h-11 items-center justify-center rounded-full bg-ink px-5 text-sm font-medium text-white hover:bg-ink-hover">Kembali ke beranda</a>
</div>
