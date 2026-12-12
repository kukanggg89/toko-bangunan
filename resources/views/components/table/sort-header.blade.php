@props(['key', 'align' => 'left'])
<th scope="col" {{ $attributes }} :aria-sort="ariaSort('{{ $key }}')">
    <button type="button" @click="sortBy('{{ $key }}')" @class(['inline-flex min-h-8 items-center gap-1 rounded-md px-1 transition-colors hover:text-white/80', '-ml-1' => $align === 'left', '-mr-1' => $align === 'right'])>
        {{ $slot }} <x-icon name="sort" class="h-3.5 w-3.5" x-bind:class="sortKey === '{{ $key }}' ? 'opacity-100' : 'opacity-50'" />
    </button>
</th>
