@props(['label', 'for', 'error' => null, 'errorExpr' => null, 'hint' => null, 'optional' => false])

<div data-field {{ $attributes }}>
    <label for="{{ $for }}" class="mb-1.5 block text-sm font-medium text-ink">
        {{ $label }}
        @if ($optional)
            <span class="font-normal text-ink-muted">(opsional)</span>
        @endif
    </label>
    {{ $slot }}
    @if ($errorExpr)
        <p id="{{ $for }}-error" x-show="{{ $errorExpr }}" x-text="{{ $errorExpr }}" class="error-text mt-1.5"></p>
    @else
        <x-form.error :name="$error ?? $for" class="mt-1.5" />
    @endif
    @if ($hint)
        <p class="mt-1.5 text-xs text-ink-muted">{{ $hint }}</p>
    @endif
</div>
