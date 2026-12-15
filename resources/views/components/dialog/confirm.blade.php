@props([
    'action',
    'method' => 'POST',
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

<div x-data="confirmDialog">
    <x-button :variant="$triggerVariant" :size="$triggerSize" x-on:click="show()">{{ $label }}</x-button>

    <x-dialog show="open" close="hide()" :label-id="$dialogId" :title="$title" :description="$description">
        <x-slot:footer>
            <x-button variant="outline" x-on:click="hide()">Kembali</x-button>
            <form action="{{ $action }}" method="POST" data-prevent-double class="contents">
                @csrf
                @unless ($method === 'POST')
                    @method($method)
                @endunless
                <x-button type="submit" :variant="$danger ? 'danger' : 'primary'">{{ $confirmLabel }}</x-button>
            </form>
        </x-slot:footer>
    </x-dialog>
</div>
