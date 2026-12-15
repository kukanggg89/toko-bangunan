<!DOCTYPE html>
<html lang="id" data-type="place" class="{{ $htmlClass ?? '' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="{{ $metaDescription ?? ($storeSettings['store_name'].' menyediakan bahan bangunan lengkap dengan stok tercatat dan pengiriman armada toko satu kota.') }}">
    <title>{{ isset($title) ? $title.' | '.$storeSettings['store_name'] : $storeSettings['store_name'] }}</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="icon" href="/favicon-64.png" type="image/png" sizes="64x64">
    <link rel="apple-touch-icon" href="/favicon-192.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400..600;1,9..40,400..600&family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body @class(['min-h-screen flex flex-col text-ink', 'bg-surface' => $bare ?? false, 'bg-canvas' => ! ($bare ?? false)])>
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-ink focus:px-4 focus:py-2.5 focus:text-sm focus:font-medium focus:text-white">
        Lompat ke konten utama
    </a>

    @unless ($bare ?? false)
        <x-layouts.store-header />
    @endunless

    <x-toast.stack />

    <main id="main-content" class="flex-1">
        {{ $slot }}
    </main>

    @unless ($bare ?? false)
        <x-layouts.store-footer />
    @endunless
</body>
</html>
