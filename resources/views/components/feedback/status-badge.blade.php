@props(['tone' => 'idle', 'icon' => null])

<span {{ $attributes->class('status-badge')->merge(['data-tone' => $tone, 'data-icon' => $icon]) }}>{{ $slot }}</span>
