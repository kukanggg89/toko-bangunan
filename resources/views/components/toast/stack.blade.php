@props(['owner' => false])

<div id="toast-root" @class(['fixed inset-x-5 z-50 mx-auto flex flex-col sm:items-center gap-2.5 sm:max-w-md pointer-events-none', 'top-2 lg:left-65' => $owner, 'top-21 sm:top-23' => ! $owner])>
    @if (session('success'))
        <x-toast tone="success" icon="check">{{ session('success') }}</x-toast>
    @endif

    @if (session('cart_removed'))
        <x-toast icon="trash" :duration="7000">
            Produk dihapus dari keranjang.
            <x-slot:action>
                <form action="{{ route('cart.store') }}" method="POST">
                    @csrf
                    <input type="hidden" name="variant_id" value="{{ session('cart_removed.variant_id') }}">
                    <input type="hidden" name="quantity" value="{{ session('cart_removed.quantity') }}">
                    <x-toast.action>Urungkan</x-toast.action>
                </form>
            </x-slot:action>
        </x-toast>
    @endif

    @if (session('error'))
        <x-toast tone="error" icon="alert" :duration="5200">{{ session('error') }}</x-toast>
    @endif

    @if (session('info'))
        <x-toast tone="notice" icon="alert" :duration="4000">{{ session('info') }}</x-toast>
    @endif
</div>

<template data-toast-template="success">
    <x-toast tone="success" icon="check" :duration="3000">
        <x-slot:action>
            <x-toast.action href="" data-toast-action hidden></x-toast.action>
        </x-slot:action>
    </x-toast>
</template>

<template data-toast-template="error">
    <x-toast tone="error" icon="alert" :duration="4600" />
</template>
