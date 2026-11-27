@props(['title'])

<div {{ $attributes->merge(['class' => 'pb-7 flex flex-col sm:flex-row sm:items-end justify-between gap-3']) }}>
    <div>
        <h1 class="heading-page">{{ $title }}</h1>
        {{ $meta ?? '' }}
    </div>
    @if ($slot->isNotEmpty())
        <div class="flex flex-wrap items-center gap-2.5 self-start sm:self-auto">
            {{ $slot }}
        </div>
    @endif
</div>
