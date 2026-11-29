@props(['label', 'for', 'error' => null, 'optional' => false])

<div data-field {{ $attributes }}>
    <label for="{{ $for }}" class="block text-sm font-medium text-ink mb-1.5">
        {{ $label }}
        @if ($optional)
            <span class="font-normal text-ink-muted">(opsional)</span>
        @endif
    </label>
    {{ $slot }}
    <x-form.error :name="$error ?? $for" class="mt-1.5" />
</div>
