@props(['name', 'value' => ''])

<textarea
    name="{{ $name }}"
    id="{{ $attributes->get('id', $name) }}"
    @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror
    {{ $attributes->except('id')->class('form-control p-3.5') }}
>{{ $value }}</textarea>
