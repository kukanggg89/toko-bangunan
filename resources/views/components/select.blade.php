@props([
    'id',
    'name',
    'options' => [],
    'selected' => '',
    'placeholder' => 'Pilih opsi',
    'variant' => 'field',
    'autoSubmit' => false,
    'selectAttr' => '',
    'required' => false,
    'hasError' => false,
])

@php
    $selectedLabel = $placeholder;
    foreach ($options as $opt) {
        if ((string) ($opt['value'] ?? '') === (string) $selected) {
            $selectedLabel = $opt['label'];
            break;
        }
    }
    $triggerClasses = $variant === 'pill'
        ? 'h-11 rounded-full border border-ink/20 bg-canvas px-4 pr-10 text-sm font-medium text-ink hover:border-ink'
        : 'h-11 rounded-xl border '.($hasError ? 'border-[#991B1B]' : 'border-ink/20').' bg-canvas px-3.5 pr-10 text-sm font-medium text-ink hover:border-ink';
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
        {!! $selectAttr !!}
        class="sr-only"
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
                @if(isset($opt['fee'])) data-fee="{{ $opt['fee'] }}" @endif
                @if(isset($opt['days'])) data-days="{{ $opt['days'] }}" @endif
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
        class="btn-press relative flex w-full items-center justify-between text-left transition-colors {{ $triggerClasses }}"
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
        data-lenis-prevent
        class="absolute left-0 right-0 z-40 mt-2 max-h-64 overflow-y-auto rounded-2xl bg-canvas p-1.5 shadow-[0_14px_36px_rgba(24,24,27,0.14),0_0_0_1px_rgba(24,24,27,0.06)]"
    >
        @foreach ($options as $opt)
            <li role="presentation">
                <button
                    type="button"
                    role="option"
                    :aria-selected="value === @js((string) $opt['value'])"
                    @click="choose(@js((string) $opt['value']), @js($opt['label']))"
                    :class="value === @js((string) $opt['value']) ? 'bg-surface font-semibold text-ink' : 'text-ink hover:bg-surface/80'"
                    class="flex w-full min-h-10 items-center justify-between gap-3 rounded-xl px-3 py-2 text-left text-sm transition-colors"
                >
                    <div class="min-w-0">
                        <span class="block truncate">{{ $opt['title'] ?? $opt['label'] }}</span>
                        @if (! empty($opt['meta']))
                            <span class="block text-xs text-ink-muted tabular-nums">{{ $opt['meta'] }}</span>
                        @endif
                    </div>
                    <span x-show="value === @js((string) $opt['value'])" class="shrink-0 text-accent">
                        <x-icon name="check" class="w-4 h-4" />
                    </span>
                </button>
            </li>
        @endforeach
    </ul>
</div>
