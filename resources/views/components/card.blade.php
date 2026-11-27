@props(['title' => null, 'tag' => 'div'])

<{{ $tag }} {{ $attributes->merge(['class' => 'card-float rounded-3xl p-5 sm:p-6']) }}>
    @if ($title)
        <h2 class="heading-card mb-5">{{ $title }}</h2>
    @endif
    {{ $slot }}
</{{ $tag }}>
