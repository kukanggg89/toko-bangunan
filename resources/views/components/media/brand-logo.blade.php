@props(['name', 'inverse' => false])

<a href="{{ route('home') }}" {{ $attributes->merge(['class' => 'flex items-center gap-2.5 py-1']) }}>
    <x-media.avatar initials="SJ" :inverse="$inverse" class="h-9 w-9 tracking-tight" />
    <span @class(['font-display text-base sm:text-lg font-semibold tracking-tight', 'text-white' => $inverse, 'text-ink' => ! $inverse])>{{ $name }}</span>
</a>
