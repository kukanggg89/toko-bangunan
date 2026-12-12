<div role="alert" {{ $attributes->merge(['class' => 'flex items-start gap-3 rounded-2xl bg-danger-soft p-4 text-sm text-danger']) }}>
    <x-icon name="alert" class="w-5 h-5 shrink-0 mt-0.5" />
    <div class="min-w-0">{{ $slot }}</div>
</div>
