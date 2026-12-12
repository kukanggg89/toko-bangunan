@props(['href'])

<a href="{{ $href }}" {{ $attributes->merge(['class' => 'transition-control group inline-flex min-h-11 sm:min-h-12 items-center gap-3 rounded-full bg-ink pl-5 sm:pl-6 pr-2 py-1.5 text-sm font-medium text-white hover:bg-ink-hover']) }}>
    <span>{{ $slot }}</span>
    <span class="flex h-8 w-8 sm:h-9 sm:w-9 items-center justify-center rounded-full bg-white text-ink transition-transform duration-200 group-hover:translate-x-0.5 group-hover:-translate-y-0.5">
        <x-icon name="arrow-up-right" class="w-4 h-4" />
    </span>
</a>
