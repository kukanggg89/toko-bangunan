@props(['href' => null, 'active' => false])

@php
    $classes = 'transition-control inline-flex min-h-11 shrink-0 items-center rounded-full border border-ink/25 bg-canvas px-5 text-sm font-medium text-ink hover:border-ink hover:bg-surface aria-pressed:border-ink aria-pressed:bg-ink aria-pressed:text-white aria-[current=page]:border-ink aria-[current=page]:bg-ink aria-[current=page]:text-white';
@endphp

@if ($href)
    <a href="{{ $href }}" @if ($active) aria-current="page" @endif {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button type="button" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</button>
@endif
