@props(['model', 'options' => [], 'optionsExpr' => null, 'id' => null, 'placeholder' => 'Pilih', 'invalidExpr' => 'false', 'filter' => null])

@php
    $items = $optionsExpr ?? \Illuminate\Support\Js::from(collect($options)->map(fn ($label, $value) => ['value' => $value, 'label' => $label])->values());
@endphp

<div
    x-data="{ open: false, get choices() { return {{ $items }} }, get current() { return this.choices.find((choice) => String(choice.value) === String({{ $model }})) } }"
    @click.outside="open = false"
    @keydown.escape="if (open) { open = false; $event.stopPropagation(); $refs.trigger.focus() }"
    {{ $attributes->merge(['class' => 'relative']) }}
>
    <button
        type="button"
        x-ref="trigger"
        @if ($id) id="{{ $id }}" @endif
        @click="open = !open"
        aria-haspopup="listbox"
        :aria-expanded="open.toString()"
        @if ($filter)
            class="toolbar-control flex w-full items-center gap-2 px-4 whitespace-nowrap sm:w-auto"
        @else
            :aria-invalid="({{ $invalidExpr }}).toString()"
            class="form-control flex h-11 items-center justify-between gap-2 px-3.5 text-left transition-colors hover:border-ink/40"
        @endif
    >
        @if ($filter)
            <span class="text-ink-muted">{{ $filter }}</span>
            <span class="flex-1 truncate text-left font-medium" :class="current && current.value !== '' ? 'text-accent' : 'text-ink'" x-text="current?.label ?? ''"></span>
        @else
            <span class="truncate" :class="current ? 'text-ink' : 'text-ink-muted'" x-text="current ? current.label : @js($placeholder)"></span>
        @endif
        <x-icon name="chevron-down" class="h-4 w-4 shrink-0 text-ink-muted transition-transform duration-150" x-bind:class="open && 'rotate-180'" />
    </button>
    <ul
        x-show="open"
        x-cloak
        x-transition.opacity.duration.120ms
        role="listbox"
        @class(['absolute z-40 mt-2 max-h-96 overflow-y-auto rounded-2xl bg-canvas p-1.5 shadow-overlay ring-1 ring-ink/5', 'right-0 w-max min-w-full max-w-[calc(100vw-2rem)]' => $filter, 'inset-x-0' => ! $filter])
    >
        <template x-for="choice in choices" :key="choice.value">
            <li role="presentation">
                <button
                    type="button"
                    role="option"
                    :aria-selected="(current?.value === choice.value).toString()"
                    @click="{{ $model }} = choice.value; open = false; $refs.trigger.focus({ focusVisible: $event.detail === 0 })"
                    :class="current?.value === choice.value ? 'bg-surface font-medium text-accent' : 'text-ink hover:bg-surface'"
                    class="menu-option"
                >
                    <span class="truncate" x-text="choice.label"></span>
                    <span x-show="choice.count !== undefined" class="ml-auto shrink-0 text-xs tabular-nums text-ink-muted" x-text="choice.count"></span>
                </button>
            </li>
        </template>
    </ul>
</div>
