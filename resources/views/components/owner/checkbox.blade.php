@props(['label' => null, 'inverse' => false])

<label class="group -m-2.5 inline-flex shrink-0 cursor-pointer items-center justify-center p-2.5">
    <input type="checkbox" {{ $attributes }} class="peer sr-only">
    <span @class([
        'flex h-[18px] w-[18px] items-center justify-center rounded-[5px] border transition-colors duration-100 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2',
        'border-control bg-canvas text-white group-has-checked:border-ink group-has-checked:bg-ink group-has-indeterminate:border-ink group-has-indeterminate:bg-ink peer-focus-visible:outline-ink' => ! $inverse,
        'border-white/70 bg-transparent text-accent group-has-checked:border-white group-has-checked:bg-white group-has-indeterminate:border-white group-has-indeterminate:bg-white peer-focus-visible:outline-white' => $inverse,
    ])>
        <x-icon name="check" class="hidden h-3 w-3 group-has-checked:block" stroke-width="3" />
        <x-icon name="minus" class="hidden h-3 w-3 group-has-indeterminate:block group-has-checked:hidden" stroke-width="3" />
    </span>
    @if ($label)
        <span class="sr-only">{{ $label }}</span>
    @endif
</label>
