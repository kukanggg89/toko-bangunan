@props([
    'action',
    'label',
    'title',
    'description',
    'confirmLabel',
    'danger' => false,
    'triggerVariant' => 'primary',
    'triggerSize' => 'md',
])

@php
    $dialogId = 'confirm-'.\Illuminate\Support\Str::random(8);
@endphp

<div x-data="confirmDialog" @keydown.escape.window="open && hide()">
    <x-button :variant="$triggerVariant" :size="$triggerSize" x-on:click="show()">{{ $label }}</x-button>

    <template x-teleport="body">
        <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="{{ $dialogId }}" aria-describedby="{{ $dialogId }}-desc">
            <div @click="hide()" x-transition.opacity class="fixed inset-0 bg-ink/45"></div>
            <div x-transition class="relative w-full max-w-md rounded-3xl bg-canvas px-6 pb-6 pt-10 sm:px-8 sm:pb-8 text-center shadow-dialog">
                <x-icon-button icon="x" label="Tutup" variant="ghost" x-on:click="hide()" class="absolute right-3 top-3" />

                <h2 id="{{ $dialogId }}" class="font-display text-xl sm:text-2xl font-semibold text-ink">{{ $title }}</h2>
                <p id="{{ $dialogId }}-desc" class="mx-auto mt-2 max-w-sm text-sm text-ink-muted leading-relaxed">{{ $description }}</p>

                <div class="mt-7 grid grid-cols-2 gap-3">
                    <x-button variant="outline" size="lg" x-on:click="hide()" data-autofocus>Kembali</x-button>
                    <form action="{{ $action }}" method="POST" data-prevent-double class="contents">
                        @csrf
                        <x-button type="submit" size="lg" :variant="$danger ? 'danger' : 'primary'">{{ $confirmLabel }}</x-button>
                    </form>
                </div>
            </div>
        </div>
    </template>
</div>
