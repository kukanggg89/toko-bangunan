@props(['key', 'align' => 'left', 'sort' => 'created_at', 'dir' => 'desc'])

@php
    $nextDir = $sort === $key && $dir === 'desc' ? 'asc' : 'desc';
    $query = array_merge(request()->query(), ['sort' => $key, 'dir' => $nextDir]);
    unset($query['page']);
    $href = url()->current().'?'.http_build_query($query);
@endphp

<th scope="col" {{ $attributes }} aria-sort="{{ $sort === $key ? ($dir === 'asc' ? 'ascending' : 'descending') : 'none' }}">
    <a href="{{ $href }}" @class(['inline-flex min-h-8 items-center gap-1 rounded-md px-1 transition-colors hover:text-white/80', '-ml-1' => $align === 'left', '-mr-1' => $align === 'right'])>
        {{ $slot }} <x-icon name="sort" class="h-3.5 w-3.5 {{ $sort === $key ? 'opacity-100' : 'opacity-50' }}" />
    </a>
</th>
