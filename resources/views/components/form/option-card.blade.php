@props(['icon', 'align' => 'start', 'dotClass' => 'mt-1'])

@php
    $alignments = ['start' => 'items-start', 'center' => 'items-center'];
@endphp

<label {{ $attributes->class([
    'group flex cursor-pointer gap-4 rounded-2xl border border-line p-4 sm:p-5 transition-colors hover:border-ink/40 has-[:checked]:border-ink has-[:checked]:bg-surface/60 focus-ring-within has-[:disabled]:cursor-not-allowed has-[:disabled]:opacity-60 has-[:disabled]:hover:border-line',
    $alignments[$align],
]) }}>
    <x-icon.circle :name="$icon" class="group-has-[:checked]:bg-canvas" />
    {{ $slot }}
    <x-form.radio-dot :class="$dotClass" />
</label>
