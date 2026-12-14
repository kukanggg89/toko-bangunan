@props(['value', 'max', 'label', 'tone' => 'neutral'])

<div role="meter" aria-valuemin="0" aria-valuemax="{{ $max }}" aria-valuenow="{{ min($value, $max) }}" aria-label="{{ $label }}" {{ $attributes->class(["tone-$tone bar-track h-1.5 overflow-hidden rounded-full bg-ink/[0.06]"]) }}>
    <div class="grow-bar h-full rounded-full bg-(--tone)" style="width: {{ $max > 0 ? round(min($value, $max) / $max * 100, 2) : 0 }}%"></div>
</div>
