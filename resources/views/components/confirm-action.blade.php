@props([
    'action',
    'label',
    'title',
    'description',
    'confirmLabel',
    'danger' => false,
    'triggerClass' => 'btn-press inline-flex min-h-11 items-center rounded-full bg-ink px-5 text-sm font-medium text-white hover:bg-[#27272A]',
])

@php
    $dialogId = 'confirm-'.\Illuminate\Support\Str::random(8);
    $confirmClass = $danger ? 'bg-[#991B1B] hover:bg-[#7F1D1D]' : 'bg-ink hover:bg-[#27272A]';
@endphp

<div x-data="confirmDialog" @keydown.escape.window="open && hide()">
    <button type="button" @click="show()" class="{{ $triggerClass }}">
        {{ $label }}
    </button>

    <template x-teleport="body">
        <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="{{ $dialogId }}" aria-describedby="{{ $dialogId }}-desc">
            <div @click="hide()" x-transition.opacity class="fixed inset-0 bg-ink/45"></div>
            <div x-transition class="relative w-full max-w-md rounded-3xl bg-canvas px-6 pb-6 pt-10 sm:px-8 sm:pb-8 text-center shadow-2xl">
                <button type="button" @click="hide()" aria-label="Tutup" class="absolute right-3 top-3 inline-flex h-11 w-11 items-center justify-center rounded-full text-ink-muted hover:bg-surface hover:text-ink transition-colors">
                    <x-icon name="x" class="w-5 h-5" />
                </button>

                <h2 id="{{ $dialogId }}" class="font-display text-xl sm:text-2xl font-semibold text-ink">{{ $title }}</h2>
                <p id="{{ $dialogId }}-desc" class="mx-auto mt-2 max-w-sm text-sm text-ink-muted leading-relaxed">{{ $description }}</p>

                <div class="mt-7 grid grid-cols-2 gap-3">
                    <button type="button" @click="hide()" data-autofocus class="btn-press inline-flex min-h-12 items-center justify-center rounded-full border border-ink/25 bg-canvas px-5 text-sm font-medium text-ink hover:border-ink hover:bg-surface">
                        Kembali
                    </button>
                    <form action="{{ $action }}" method="POST" class="contents">
                        @csrf
                        <button type="submit" class="btn-press inline-flex min-h-12 items-center justify-center rounded-full px-5 text-sm font-medium text-white {{ $confirmClass }}">
                            {{ $confirmLabel }}
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </template>
</div>
