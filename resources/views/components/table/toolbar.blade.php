@props(['search', 'label', 'placeholder'])

<div {{ $attributes->class(['flex flex-col gap-3 md:flex-row md:flex-wrap md:items-center']) }}>
    <x-form.search id="owner-search" :model="$search" :label="$label" :placeholder="$placeholder" variant="toolbar" class="md:w-72" />
    @if ($slot->isNotEmpty())
        <div class="grid gap-2 sm:flex sm:flex-wrap sm:items-center md:ml-auto">{{ $slot }}</div>
    @endif
</div>
