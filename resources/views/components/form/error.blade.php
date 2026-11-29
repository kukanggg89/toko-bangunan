@props(['name'])

<p
    id="{{ $name }}-error"
    data-error-for="{{ $name }}"
    @unless ($errors->has($name)) hidden @endunless
    {{ $attributes->merge(['class' => 'error-text']) }}
>{{ $errors->first($name) }}</p>
