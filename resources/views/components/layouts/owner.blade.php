@props(['title'])

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex">
    <title>{{ $title }} | {{ $storeSettings['store_name'] }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400..600;1,9..40,400..600&family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh bg-surface text-ink" x-data="ownerShell" @keydown.escape.window="closeDrawer()">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-ink focus:px-4 focus:py-2.5 focus:text-sm focus:font-medium focus:text-white">
        Lompat ke konten utama
    </a>

    <x-toast.stack />

    <div class="lg:flex">
        <aside class="hidden lg:sticky lg:top-0 lg:flex lg:h-dvh lg:w-60 lg:shrink-0 lg:flex-col lg:px-3 lg:py-3">
            <x-layouts.owner-sidebar />
        </aside>

        <div class="min-w-0 flex-1 lg:py-2 lg:pr-2">
            <div class="flex min-h-dvh flex-col bg-canvas lg:h-[calc(100dvh-1rem)] lg:min-h-0 lg:overflow-y-auto lg:rounded-2xl lg:shadow-float">
                <header class="sticky top-0 z-30 flex h-14 shrink-0 items-center gap-3 border-b border-line bg-canvas px-4 sm:px-6">
                    <button
                        type="button"
                        @click="openDrawer()"
                        :aria-expanded="drawerOpen"
                        aria-controls="owner-nav-drawer"
                        class="-ml-1.5 inline-flex min-h-11 shrink-0 items-center gap-1.5 rounded-full px-2.5 text-sm font-medium text-ink hover:bg-surface lg:hidden"
                    >
                        <x-icon name="menu" class="h-5 w-5" />
                        <span>Menu</span>
                    </button>
                    <h1 class="min-w-0 flex-1 truncate font-display text-md font-medium text-ink">{{ $title }}</h1>
                    @isset($actions)
                        <div class="flex shrink-0 items-center gap-2">{{ $actions }}</div>
                    @endisset
                </header>

                <main id="main-content" class="flex-1 px-4 pt-6 pb-28 sm:px-6 lg:px-8">
                    {{ $slot }}
                </main>
            </div>
        </div>
    </div>

    <div id="owner-nav-drawer" x-show="drawerOpen" x-cloak class="fixed inset-0 z-50 lg:hidden" role="dialog" aria-modal="true" aria-label="Menu owner">
        <div @click="closeDrawer()" x-show="drawerOpen" x-transition.opacity class="fixed inset-0 bg-ink/45"></div>
        <div
            x-show="drawerOpen"
            x-trap="drawerOpen"
            x-transition:enter="transition ease-out duration-200 motion-reduce:transition-none"
            x-transition:enter-start="-translate-x-full"
            x-transition:enter-end="translate-x-0"
            x-transition:leave="transition ease-in duration-150 motion-reduce:transition-none"
            x-transition:leave-start="translate-x-0"
            x-transition:leave-end="-translate-x-full"
            class="fixed inset-y-0 left-0 flex w-full max-w-72 flex-col overflow-y-auto bg-surface p-3 shadow-dialog"
        >
            <div class="mb-1 flex justify-end">
                <x-icon-button icon="x" label="Tutup menu" variant="ghost" x-on:click="closeDrawer()" />
            </div>
            <x-layouts.owner-sidebar />
        </div>
    </div>

    <x-layouts.owner-quick-actions />
</body>
</html>
