@props(['name'])

<div x-data="{ visible: false }" class="relative">
    <x-form.input
        type="password"
        :name="$name"
        x-bind:type="visible ? 'text' : 'password'"
        {{ $attributes->class('pr-12') }}
    />
    <button
        type="button"
        x-on:click="visible = ! visible"
        x-bind:aria-label="visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
        x-bind:aria-pressed="visible.toString()"
        aria-label="Tampilkan kata sandi"
        aria-pressed="false"
        aria-controls="{{ $name }}"
        class="absolute inset-y-0 right-0 flex w-11 cursor-pointer items-center justify-center rounded-r-xl text-ink-muted transition-colors hover:text-ink"
    >
        <x-icon name="eye" class="h-5 w-5" x-show="! visible" />
        <x-icon name="eye-off" class="h-5 w-5" x-show="visible" x-cloak />
    </button>
</div>
