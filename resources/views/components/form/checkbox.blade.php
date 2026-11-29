@props(['name', 'value' => '1', 'checked' => false])

<label {{ $attributes->class('inline-flex min-h-11 cursor-pointer items-center gap-2.5 text-sm text-ink') }}>
    <input type="checkbox" name="{{ $name }}" value="{{ $value }}" @checked($checked) class="peer sr-only">
    <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-md border border-control bg-canvas text-white transition-colors peer-checked:border-ink peer-checked:bg-ink peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-accent [&>svg]:opacity-0 peer-checked:[&>svg]:opacity-100" aria-hidden="true">
        <x-icon name="check" class="h-3.5 w-3.5" stroke-width="2.5" />
    </span>
    <span>{{ $slot }}</span>
</label>
