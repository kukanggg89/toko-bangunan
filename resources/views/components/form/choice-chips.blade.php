@props(['options', 'model', 'then' => null])

<div {{ $attributes->class(['flex flex-wrap gap-2']) }}>
    <template x-for="option in {{ $options }}" :key="option">
        <button type="button" @click="{{ $model }} = option{{ $then ? '; '.$then : '' }}" :aria-pressed="({{ $model }} === option).toString()" :class="{{ $model }} === option ? 'border-ink bg-ink text-white' : 'border-ink/15 text-ink hover:border-ink/40'" class="min-h-10 rounded-full border px-3.5 text-sm transition-colors" x-text="option"></button>
    </template>
</div>
