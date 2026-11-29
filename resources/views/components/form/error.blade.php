@props(['name'])

<p
    id="{{ $name }}-error"
    data-error-for="{{ $name }}"
    @unless ($errors->has($name)) hidden @endunless
    {{ $attributes->merge(['class' => 'text-xs font-medium text-danger']) }}
>{{ $errors->first($name) }}</p>
