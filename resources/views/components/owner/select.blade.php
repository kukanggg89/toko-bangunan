@props(['model', 'options' => [], 'optionsExpr' => null, 'id' => null, 'placeholder' => 'Pilih', 'invalidExpr' => 'false'])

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
        :aria-invalid="({{ $invalidExpr }}).toString()"
        class="form-control flex h-11 items-center justify-between gap-2 px-3.5 text-left transition-colors hover:border-ink/40"
    >
        <span class="truncate" :class="current ? 'text-ink' : 'text-ink-muted'" x-text="current ? current.label : @js($placeholder)"></span>
        <x-icon name="chevron-down" class="h-4 w-4 shrink-0 text-ink-muted transition-transform duration-150" x-bind:class="open && 'rotate-180'" />
    </button>
    <ul
        x-show="open"
        x-cloak
        x-transition.opacity.duration.120ms
        role="listbox"
        class="absolute inset-x-0 z-40 mt-2 max-h-64 overflow-y-auto rounded-2xl bg-canvas p-1.5 shadow-overlay ring-1 ring-ink/5"
    >
        <template x-for="choice in choices" :key="choice.value">
            <li role="presentation">
                <button
                    type="button"
                    role="option"
                    :aria-selected="(current === choice).toString()"
                    @click="{{ $model }} = choice.value; open = false; $refs.trigger.focus()"
                    :class="current === choice ? 'font-medium text-accent' : 'text-ink hover:bg-surface'"
                    class="flex min-h-10 w-full items-center justify-between gap-2 rounded-xl px-3 py-2 text-left text-sm transition-colors"
                >
                    <span class="truncate" x-text="choice.label"></span>
                    <x-icon name="check" class="h-4 w-4 shrink-0" x-show="current === choice" />
                </button>
            </li>
        </template>
    </ul>
</div>
