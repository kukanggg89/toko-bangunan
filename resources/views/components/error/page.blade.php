@props(['code', 'title', 'message'])

<x-layouts.store :title="$title">
    <x-layouts.page size="narrow">
        <x-error.content :code="$code" :title="$title" :message="$message" />
    </x-layouts.page>
</x-layouts.store>
