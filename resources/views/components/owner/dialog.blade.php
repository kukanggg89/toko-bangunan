@props(['name', 'title' => null, 'titleExpr' => null, 'description' => null, 'descriptionExpr' => null, 'meta' => null, 'metaExpr' => null, 'wide' => false])

<template x-teleport="body">
    <div
        x-show="dialog === @js($name)"
        x-cloak
        class="fixed inset-0 z-[60] flex items-end justify-center sm:items-center sm:p-4"
        role="dialog"
        aria-modal="true"
        aria-labelledby="dialog-{{ $name }}-title"
        @keydown.escape.prevent.stop="closeDialog()"
    >
        <div x-show="dialog === @js($name)" x-transition.opacity.duration.200ms @click="closeDialog()" class="fixed inset-0 bg-ink/45"></div>
        <div
            x-show="dialog === @js($name)"
            x-trap="dialog === @js($name)"
            x-transition:enter="transition duration-300 ease-out-quint motion-reduce:transition-none"
            x-transition:enter-start="translate-y-8 opacity-0 sm:translate-y-3 sm:scale-[0.98]"
            x-transition:enter-end="translate-y-0 opacity-100 sm:scale-100"
            x-transition:leave="transition duration-150 ease-in motion-reduce:transition-none"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="translate-y-4 opacity-0"
            @class([
                'relative flex max-h-[92dvh] w-full flex-col overflow-hidden rounded-t-3xl bg-canvas shadow-dialog sm:rounded-3xl',
                'sm:max-w-md' => ! $wide,
                'sm:max-w-2xl' => $wide,
            ])
        >
            <div class="flex items-start justify-between gap-4 px-5 pt-5 sm:px-6 sm:pt-6">
                <div class="min-w-0">
                    <h2 id="dialog-{{ $name }}-title" class="font-display text-lg font-semibold text-ink" @if ($titleExpr) x-text="{{ $titleExpr }}" @endif>{{ $title }}</h2>
                    @if ($descriptionExpr || $description)
                        <p class="mt-1 flex flex-wrap gap-x-3 text-sm text-ink-muted">
                            <span @if ($descriptionExpr) x-text="{{ $descriptionExpr }}" @endif>{{ $description }}</span>
                            @if ($metaExpr || $meta)
                                <span class="tabular-nums" @if ($metaExpr) x-text="{{ $metaExpr }}" @endif>{{ $meta }}</span>
                            @endif
                        </p>
                    @endif
                </div>
                <x-icon-button icon="x" label="Tutup" variant="ghost" x-on:click="closeDialog()" class="-mr-2 -mt-2" />
            </div>
            @if ($slot->isNotEmpty())
                <div class="overflow-y-auto px-5 py-5 sm:px-6">
                    {{ $slot }}
                </div>
            @else
                <div class="pb-5"></div>
            @endif
            @isset($footer)
                <div class="flex flex-col-reverse gap-2 border-t border-line px-5 py-4 sm:flex-row sm:justify-end sm:px-6">
                    {{ $footer }}
                </div>
            @endisset
        </div>
    </div>
</template>
