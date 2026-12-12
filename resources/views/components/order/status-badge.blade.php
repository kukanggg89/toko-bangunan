@props(['status', 'short' => false])

<x-feedback.status-badge :tone="$status->badgeTone()" :icon="$status instanceof \App\Enums\OrderStatus ? $status->badgeIcon() : null" {{ $attributes }}>{{ $short ? $status->shortLabel() : $status->label() }}</x-feedback.status-badge>
