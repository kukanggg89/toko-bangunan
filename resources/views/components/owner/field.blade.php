@props(['label', 'for', 'optional' => false, 'error' => null, 'hint' => null])

<div {{ $attributes }}>
    <label for="{{ $for }}" class="mb-1.5 block text-sm font-medium text-ink">
        {{ $label }}
        @if ($optional)
            <span class="font-normal text-ink-muted">(opsional)</span>
        @endif
    </label>
    {{ $slot }}
    @if ($error)
        <p id="{{ $for }}-error" x-show="{{ $error }}" x-text="{{ $error }}" class="error-text mt-1.5"></p>
    @endif
    @if ($hint)
        <p class="mt-1.5 text-xs text-ink-muted">{{ $hint }}</p>
    @endif
</div>
