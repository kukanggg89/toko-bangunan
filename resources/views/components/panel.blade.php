<div {{ $attributes->merge(['class' => 'flex flex-col rounded-[1.875rem] bg-surface p-2 ring-1 ring-line shadow-float']) }}>
    <div class="flex-1 rounded-[1.375rem] bg-canvas p-5 sm:p-6 shadow-float">
        {{ $slot }}
    </div>
</div>
