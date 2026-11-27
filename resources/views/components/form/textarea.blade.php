@props(['name', 'value' => ''])

<textarea
    name="{{ $name }}"
    id="{{ $attributes->get('id', $name) }}"
    {{ $attributes->except('id')->class([
        'w-full rounded-xl border bg-canvas p-3.5 text-sm text-ink placeholder:text-ink-muted focus:border-ink focus:outline-none',
        'border-danger' => $errors->has($name),
        'border-ink/20' => ! $errors->has($name),
    ]) }}
>{{ $value }}</textarea>
