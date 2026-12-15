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
    $triggerShape = $variant === 'pill' ? 'rounded-full! px-4' : 'px-3.5';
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
        class="form-control relative flex h-11 items-center justify-between pr-10 text-left transition-colors hover:border-ink/40 {{ $triggerShape }} peer-aria-[invalid=true]:border-danger"
    >
        <span class="truncate" :class="value === '' && @js($placeholder !== '') ? 'text-ink-muted' : @js($variant === 'pill' ? 'text-accent' : 'text-ink')" x-text="label">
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
        class="absolute inset-x-0 z-40 mt-2 max-h-64 overflow-y-auto rounded-2xl bg-canvas p-1.5 shadow-overlay ring-1 ring-ink/5"
    >
        @foreach ($options as $opt)
            <li role="presentation">
                <button
                    type="button"
                    role="option"
                    :aria-selected="value === @js((string) $opt['value'])"
                    @click="choose(@js((string) $opt['value']), @js($opt['label']))"
                    :class="value === @js((string) $opt['value']) ? 'bg-surface font-medium text-accent' : 'text-ink hover:bg-surface'"
                    class="menu-option py-2"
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
