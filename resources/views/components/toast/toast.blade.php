@props(['tone' => 'neutral', 'icon' => 'check', 'duration' => 3200])

@php
    $isError = $tone === 'error';
    $iconTone = match ($tone) {
        'success' => 'bg-success text-white',
        'error' => 'bg-white/15 text-white',
        'notice' => 'text-notice',
        default => 'text-night-muted',
    };
    $hasIconBadge = in_array($tone, ['success', 'error'], true);
@endphp

<div
    data-toast
    data-toast-ms="{{ $duration }}"
    role="{{ $isError ? 'alert' : 'status' }}"
    {{ $attributes->class([
        'toast-enter pointer-events-auto flex items-center gap-3 rounded-2xl px-4 py-3 text-sm text-white shadow-dialog ring-1 ring-white/10',
        'bg-danger' => $isError,
        'bg-ink' => ! $isError,
    ]) }}
>
    <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full {{ $iconTone }}">
        <x-icon :name="$icon" class="{{ $hasIconBadge ? 'w-3.5 h-3.5' : 'w-5 h-5' }}" />
    </span>
    <p data-toast-message class="flex-1 font-medium leading-snug">{{ $slot }}</p>
    {{ $action ?? '' }}
    <button type="button" data-toast-close aria-label="Tutup notifikasi" class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full {{ $isError ? 'text-white/80 hover:bg-white/15' : 'text-night-muted hover:bg-white/10' }} hover:text-white">
        <x-icon name="x" class="w-4 h-4" />
    </button>
</div>
