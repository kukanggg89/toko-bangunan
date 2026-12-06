@props(['section', 'title', 'description' => null, 'message'])

<x-owner.card :id="'pengaturan-'.strtolower($section)" data-section="{{ $section }}" class="scroll-mt-20">
    <div class="px-4 pb-1 pt-4 sm:px-5">
        <h2 class="font-display text-md font-medium text-ink">{{ $title }}</h2>
        @if ($description)
            <p class="mt-0.5 text-sm text-ink-muted">{{ $description }}</p>
        @endif
    </div>
    <div class="px-4 py-4 sm:px-5">
        {{ $slot }}
    </div>
    <div class="flex justify-end border-t border-line px-4 py-3 sm:px-5">
        <x-button size="sm" x-on:click="save({{ \Illuminate\Support\Js::from($section) }}, {{ \Illuminate\Support\Js::from($message) }})" x-bind:disabled="saving !== null" class="disabled:opacity-60">
            <span x-text="saving === {{ \Illuminate\Support\Js::from($section) }} ? 'Menyimpan...' : 'Simpan'"></span>
        </x-button>
    </div>
</x-owner.card>
