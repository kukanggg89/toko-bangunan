@props(['name', 'class' => 'w-5 h-5'])

@php
    $paths = [
        'search' => '<circle cx="11" cy="11" r="7" /><path d="m20 20-3.8-3.8" />',
        'bag' => '<path d="M5 7h14l-1 13H6L5 7Z" /><path d="M9 7V6a3 3 0 0 1 6 0v1" />',
        'truck' => '<path d="M2 6h12v11H2V6Z" /><path d="M14 10h4l3 3v4h-7v-7Z" /><circle cx="6.5" cy="17.5" r="2" /><circle cx="17.5" cy="17.5" r="2" />',
        'package' => '<path d="m12 2 9 5-9 5-9-5 9-5Z" /><path d="M3 7v10l9 5 9-5V7" /><path d="M12 12v10" />',
        'user' => '<circle cx="12" cy="8" r="4" /><path d="M4 20c1.6-3.5 4.5-5 8-5s6.4 1.5 8 5" />',
        'menu' => '<path d="M4 7h16M4 12h16M4 17h16" />',
        'x' => '<path d="M6 6l12 12M18 6 6 18" />',
        'check' => '<path d="m5 12.5 4.5 4.5L19 7.5" />',
        'alert' => '<circle cx="12" cy="12" r="9" /><path d="M12 8v5M12 16.5v.5" />',
        'clock' => '<circle cx="12" cy="12" r="9" /><path d="M12 7v5l3.5 2" />',
        'map-pin' => '<path d="M12 21s-6.5-5.2-6.5-11a6.5 6.5 0 1 1 13 0c0 5.8-6.5 11-6.5 11Z" /><circle cx="12" cy="10" r="2.2" />',
        'phone' => '<path d="M5.5 4h3.2l1.3 3.6-2 1.5a11 11 0 0 0 5.9 5.9l1.5-2L19 14.3v3.2a1.5 1.5 0 0 1-1.6 1.5C10.5 18.5 5 13 4.5 6.1A1.5 1.5 0 0 1 5.5 4Z" />',
        'upload' => '<path d="M12 15V4" /><path d="m7.5 8.5 4.5-4.5 4.5 4.5" /><path d="M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3" />',
        'trash' => '<path d="M4 7h16" /><path d="M9 7V4h6v3" /><path d="M6 7l1 13h10l1-13" />',
        'minus' => '<path d="M5 12h14" />',
        'plus' => '<path d="M12 5v14M5 12h14" />',
        'copy' => '<path d="M9 9h11v11H9V9Z" /><path d="M15 5V4H4v11h1" />',
        'arrow-right' => '<path d="M5 12h14" /><path d="m13 6 6 6-6 6" />',
        'arrow-up-right' => '<path d="M7 17 17 7" /><path d="M9 7h8v8" />',
        'arrow-left' => '<path d="M19 12H5" /><path d="m11 6-6 6 6 6" />',
        'chevron-down' => '<path d="m6 9 6 6 6-6" />',
        'receipt' => '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2V3Z" /><path d="M9 8h6M9 12h6M9 16h4" />',
        'shield' => '<path d="M12 3 5 6v6c0 4.5 3 7.8 7 9 4-1.2 7-4.5 7-9V6l-7-3Z" /><path d="m9 12 2 2 4-4" />',
        'ruler' => '<path d="M3 15 15 3l6 6-12 12-6-6Z" /><path d="m12 6 2 2M9 9l2 2M6 12l2 2" />',
        'eye' => '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z" /><circle cx="12" cy="12" r="3" />',
        'eye-off' => '<path d="m3 3 18 18" /><path d="M10.6 5.1A10.4 10.4 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-3.2 4.1" /><path d="M6.6 6.6C3.8 8.4 2 12 2 12s3.6 7 10 7a9.6 9.6 0 0 0 5.4-1.6" /><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2" />',
        'logout' => '<path d="M10 17l-5-5 5-5" /><path d="M5 12h10" /><path d="M15 4h4a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1h-4" />',
        'squares' => '<path d="M4 4h6.5v6.5H4V4Z" /><path d="M13.5 4H20v6.5h-6.5V4Z" /><path d="M4 13.5h6.5V20H4v-6.5Z" /><path d="M13.5 13.5H20V20h-6.5v-6.5Z" />',
        'storefront' => '<path d="M4 10v10h16V10" /><path d="M3 10 5 4h14l2 6c0 1.4-1.3 2.5-3 2.5s-3-1.1-3-2.5c0 1.4-1.3 2.5-3 2.5s-3-1.1-3-2.5c0 1.4-1.3 2.5-3 2.5S3 11.4 3 10Z" /><path d="M10 20v-5h4v5" />',
        'tag' => '<path d="M3 3h8.5l9.5 9.5-8.5 8.5L3 11.5V3Z" /><circle cx="7.5" cy="7.5" r="1.2" />',
        'stack' => '<path d="m12 3 9 4.5-9 4.5-9-4.5L12 3Z" /><path d="m3 12 9 4.5 9-4.5" /><path d="m3 16.5 9 4.5 9-4.5" />',
        'users' => '<circle cx="9" cy="8" r="3.5" /><path d="M2.5 19.5c1.2-3 3.6-4.5 6.5-4.5s5.3 1.5 6.5 4.5" /><path d="M15.5 4.8a3.5 3.5 0 0 1 0 6.4" /><path d="M17.5 15.3c1.8.6 3.1 2 4 4.2" />',
        'calendar' => '<path d="M4 6h16v14H4V6Z" /><path d="M4 10h16M8 3.5v4M16 3.5v4" />',
        'download' => '<path d="M12 4v11M7 10.5l5 5 5-5" /><path d="M4.5 19.5h15" />',
        'pencil' => '<path d="m4 20 1-4L16.5 4.5l3 3L8 19l-4 1Z" /><path d="m14 7 3 3" />',
        'key' => '<circle cx="8" cy="15" r="4" /><path d="m11 12 8.5-8.5M16 7l2.5 2.5M14 9l2 2" />',
        'ban' => '<circle cx="12" cy="12" r="8.5" /><path d="m6 6 12 12" />',
        'image' => '<path d="M4 5h16v14H4V5Z" /><circle cx="9" cy="10" r="1.75" /><path d="m4 17 5-4.5 3.5 3 3-2.5L20 17" />',
        'sort' => '<path d="m8 9 4-4 4 4M8 15l4 4 4-4" />',
        'chevron-left' => '<path d="m14.5 6-6 6 6 6" />',
        'chevron-right' => '<path d="m9.5 6 6 6-6 6" />',
        'map' => '<path d="m3 6 6-2.5 6 2.5 6-2.5v14.5L15 21l-6-2.5L3 21V6Z" /><path d="M9 3.5v15M15 6v15" />',
        'history' => '<path d="M4 12a8 8 0 1 0 2.4-5.7L4 8.5" /><path d="M4 4v4.5h4.5M12 8v4.5l3 2" />',
        'arrow-down' => '<path d="M12 5v14M6.5 13.5 12 19l5.5-5.5" />',
        'gear' => '<circle cx="12" cy="12" r="3" /><path d="M12 2.5v2.6M12 18.9v2.6M21.5 12h-2.6M5.1 12H2.5M18.7 5.3l-1.8 1.8M7.1 16.9l-1.8 1.8M18.7 18.7l-1.8-1.8M7.1 7.1 5.3 5.3" /><circle cx="12" cy="12" r="6.9" />',
    ];
    $svg = $paths[$name] ?? $paths['package'];
@endphp

<svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="square" stroke-linejoin="miter" aria-hidden="true">
    {!! $svg !!}
</svg>
