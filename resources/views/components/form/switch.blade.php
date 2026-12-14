@props(['model', 'label' => null, 'labelExpr' => null, 'description' => null, 'srOnly' => false])

<label {{ $attributes->class(['inline-flex cursor-pointer', '-m-2 p-2' => $srOnly, 'w-full items-center justify-between gap-4' => ! $srOnly]) }}>
    <span @class(['sr-only' => $srOnly, 'min-w-0' => ! $srOnly])>
        <span class="block text-sm font-medium text-ink" @if ($labelExpr) x-text="{{ $labelExpr }}" @endif>{{ $label }}</span>
        @if ($description)
            <span class="mt-0.5 block text-xs text-ink-muted">{{ $description }}</span>
        @endif
    </span>
    <input type="checkbox" role="switch" x-model="{{ $model }}" class="peer sr-only">
    <span aria-hidden="true" class="relative inline-flex h-6 w-10 shrink-0 items-center rounded-full bg-control/50 transition-colors peer-checked:bg-ink peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-accent after:absolute after:left-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow-sm after:transition-transform after:duration-200 peer-checked:after:translate-x-4"></span>
</label>
