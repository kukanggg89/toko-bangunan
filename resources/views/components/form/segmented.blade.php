@props(['model', 'options', 'label'])

<div role="group" aria-label="{{ $label }}" x-slide-pill {{ $attributes->merge(['class' => 'inline-flex shrink-0 rounded-full bg-ink/[0.05] p-0.5']) }}>
    @foreach ($options as $value => $optionLabel)
        <button
            type="button"
            @click="{{ $model }} = @js($value)"
            :aria-pressed="({{ $model }} === @js($value)).toString()"
            :class="{{ $model }} === @js($value) ? 'text-accent' : 'text-ink-muted hover:text-ink'"
            class="segment-item"
        >{{ $optionLabel }}</button>
    @endforeach
</div>
