@props(['section', 'title', 'description' => null, 'message'])

<x-card.sheet :id="'pengaturan-'.strtolower($section)" data-section="{{ $section }}" class="scroll-mt-20">
    <x-card.header :title="$title" />
    @if ($description)
        <p class="-mt-1 px-4 text-sm text-ink-muted sm:px-5">{{ $description }}</p>
    @endif
    <div class="px-4 pb-5 pt-3 sm:px-5">
        {{ $slot }}
    </div>
    <div class="flex justify-end border-t border-line px-4 py-3 sm:px-5">
        <x-button size="sm" x-on:click="save({{ \Illuminate\Support\Js::from($section) }}, {{ \Illuminate\Support\Js::from($message) }})" x-bind:disabled="saving !== null" class="disabled:opacity-60">
            <span x-text="saving === {{ \Illuminate\Support\Js::from($section) }} ? 'Menyimpan...' : 'Simpan'"></span>
        </x-button>
    </div>
</x-card.sheet>
