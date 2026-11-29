@props(['name', 'value' => ''])

<textarea
    name="{{ $name }}"
    id="{{ $attributes->get('id', $name) }}"
    @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror
    {{ $attributes->except('id')->class([
        'w-full rounded-xl border bg-canvas p-3.5 text-sm text-ink placeholder:text-ink-muted focus:border-ink focus:outline-none aria-[invalid=true]:border-danger',
        'border-danger' => $errors->has($name),
        'border-ink/20' => ! $errors->has($name),
    ]) }}
>{{ $value }}</textarea>
