@props(['name'])

@error($name)
    <p {{ $attributes->merge(['class' => 'text-xs font-medium text-danger']) }}>{{ $message }}</p>
@enderror
