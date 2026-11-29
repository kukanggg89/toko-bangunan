@props(['href' => null])

@php
    $classes = 'inline-flex min-h-11 shrink-0 items-center rounded-full px-3 font-semibold text-white underline underline-offset-4 hover:bg-white/10';
@endphp

@if ($href !== null)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button type="submit" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</button>
@endif
