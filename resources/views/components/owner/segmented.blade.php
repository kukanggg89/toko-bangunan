@props(['model', 'options', 'label'])

<div role="group" aria-label="{{ $label }}" x-slide-pill {{ $attributes->merge(['class' => 'inline-flex shrink-0 rounded-full bg-ink/[0.05] p-0.5']) }}>
    @foreach ($options as $value => $optionLabel)
        <button
            type="button"
            @click="{{ $model }} = @js($value)"
            :aria-pressed="({{ $model }} === @js($value)).toString()"
            :class="{{ $model }} === @js($value) ? 'text-accent' : 'text-ink-muted hover:text-ink'"
            class="min-h-10 rounded-full px-3.5 text-xs font-medium whitespace-nowrap transition-colors duration-150 lg:min-h-9"
        >{{ $optionLabel }}</button>
    @endforeach
</div>
