@props(['user'])

<div {{ $attributes->merge(['class' => 'min-w-0']) }}>
    <p class="text-sm font-semibold text-ink truncate">{{ $user['name'] }}</p>
    <p class="text-xs text-ink-muted truncate">{{ $user['email'] }}</p>
</div>
