<div {{ $attributes->merge(['class' => 'flex flex-col rounded-[1.875rem] bg-surface p-2 ring-1 ring-line shadow-float']) }}>
    <div class="flex-1 rounded-[1.375rem] bg-canvas p-5 sm:p-6 shadow-[0_1px_3px_rgba(24,24,27,0.06)]">
        {{ $slot }}
    </div>
</div>
