@props(['href'])

<a href="{{ $href }}" {{ $attributes->merge(['class' => 'inline-flex min-h-11 items-center hover:text-white transition-colors']) }}>{{ $slot }}</a>
