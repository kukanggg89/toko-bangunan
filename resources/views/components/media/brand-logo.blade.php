@props(['name', 'inverse' => false])

<a href="{{ route('home') }}" {{ $attributes->merge(['class' => 'flex items-center gap-2.5 py-1']) }}>
    <x-media.brand-mark :class="$inverse ? 'h-8 w-auto text-white' : 'h-8 w-auto text-ink'" />
    <span @class(['font-display text-base sm:text-lg font-semibold tracking-tight', 'text-white' => $inverse, 'text-ink' => ! $inverse])>{{ $name }}</span>
</a>
