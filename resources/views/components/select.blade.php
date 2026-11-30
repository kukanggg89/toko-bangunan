@props([
    'id',
    'name',
    'options' => [],
    'selected' => '',
    'placeholder' => 'Pilih opsi',
    'variant' => 'field',
    'autoSubmit' => false,
    'required' => false,
])

@php
    $selectedLabel = collect($options)->first(fn (array $option): bool => (string) $option['value'] === (string) $selected)['label'] ?? $placeholder;
    $triggerShape = $variant === 'pill' ? 'rounded-full px-4' : 'rounded-xl px-3.5';
@endphp

<div
    class="relative w-full"
    x-data="customSelect(@js((string) $selected), @js($selectedLabel), @js((bool) $autoSubmit))"
    @click.outside="open = false"
    @keydown.escape.window="open = false"
>
    <select
        x-ref="native"
        id="{{ $id }}"
        name="{{ $name }}"
        @if($required) required @endif
        @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror
        class="peer sr-only"
        tabindex="-1"
        aria-hidden="true"
    >
        @if ($placeholder !== '')
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach ($options as $opt)
            <option
                value="{{ $opt['value'] }}"
                @selected((string) $selected === (string) $opt['value'])
            >
                {{ $opt['label'] }}
            </option>
        @endforeach
    </select>

    <button
        type="button"
        @click="open = !open"
        aria-haspopup="listbox"
        :aria-expanded="open"
        aria-controls="{{ $id }}-listbox"
        class="transition-control relative flex w-full items-center justify-between text-left h-11 border border-ink/20 bg-canvas pr-10 text-sm font-medium text-ink hover:border-ink hover:bg-surface {{ $triggerShape }} peer-aria-[invalid=true]:border-danger"
    >
        <span class="truncate" :class="value === '' && @js($placeholder !== '') ? 'text-ink-muted' : 'text-ink'" x-text="label">
            {{ $selectedLabel }}
        </span>
        <x-icon name="chevron-down" class="w-4 h-4 text-ink-muted absolute right-3.5 transition-transform duration-150" x-bind:class="open ? 'rotate-180' : ''" />
    </button>

    <ul
        id="{{ $id }}-listbox"
        x-show="open"
        x-cloak
        x-transition.opacity.duration.120ms
        role="listbox"
        tabindex="-1"
       
        class="absolute left-0 right-0 z-40 mt-2 max-h-64 overflow-y-auto rounded-2xl bg-canvas p-1.5 shadow-overlay"
    >
        @foreach ($options as $opt)
            <li role="presentation">
                <button
                    type="button"
                    role="option"
                    :aria-selected="value === @js((string) $opt['value'])"
                    @click="choose(@js((string) $opt['value']), @js($opt['label']))"
                    :class="value === @js((string) $opt['value']) ? 'bg-surface font-semibold text-ink' : 'text-ink hover:bg-surface/80'"
                    class="flex w-full min-h-10 items-center rounded-xl px-3 py-2 text-left text-sm transition-colors"
                >
                    <div class="min-w-0">
                        <span class="block truncate">{{ $opt['title'] ?? $opt['label'] }}</span>
                        @if (! empty($opt['meta']))
                            <span class="block text-xs text-ink-muted tabular-nums">{{ $opt['meta'] }}</span>
                        @endif
                    </div>
                </button>
            </li>
        @endforeach
    </ul>
</div>
