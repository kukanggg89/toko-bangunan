@props(['id', 'placeholder', 'inputRef' => null])

@php
    $listboxId = $id.'-listbox';
@endphp

<form
    action="{{ route('catalog.index') }}"
    method="GET"
    role="search"
    x-data="searchSuggest(@js(route('catalog.suggest')), @js($listboxId))"
    x-effect="syncAria()"
    x-on:click.outside="close()"
    x-on:input="query($event.target.value)"
    x-on:keydown.down.prevent="move(1)"
    x-on:keydown.up.prevent="move(-1)"
    x-on:keydown.enter="choose($event)"
    x-on:keydown.escape="escape($event)"
    {{ $attributes->merge(['class' => 'relative flex items-center gap-2']) }}
>
    <x-form.search :id="$id" class="flex-1" label="Cari bahan bangunan" :value="request('q')" :placeholder="$placeholder" variant="filled" :inputRef="$inputRef" />
    <x-button type="submit">Cari</x-button>
    {{ $slot }}

    <p class="sr-only" aria-live="polite" x-text="statusText"></p>

    <div
        x-show="open"
        x-cloak
        x-transition.opacity.duration.150ms
        class="absolute inset-x-0 top-full z-50 mt-2 rounded-2xl bg-canvas p-2 shadow-overlay"
    >
        <ul id="{{ $listboxId }}" role="listbox" aria-label="Saran produk" x-show="items.length > 0">
            <template x-for="(item, index) in items" :key="item.url">
                <li role="option" :id="`{{ $listboxId }}-${index}`" :aria-selected="active === index">
                    <a
                        :href="item.url"
                        tabindex="-1"
                        x-on:mouseenter="active = index"
                        class="flex min-h-14 items-center gap-3 rounded-xl px-2 py-1.5 transition-colors"
                        :class="active === index ? 'bg-surface' : ''"
                    >
                        <picture class="shrink-0">
                            <source :srcset="avifOf(item)" type="image/avif">
                            <img :src="fallbackOf(item)" alt="" width="44" height="44" loading="lazy" decoding="async" class="h-11 w-11 rounded-lg bg-surface object-cover">
                        </picture>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-sm font-medium text-ink" x-text="item.name"></span>
                            <span class="block truncate text-xs text-ink-muted tabular-nums" x-text="priceOf(item)"></span>
                        </span>
                        <span class="hidden sm:block shrink-0 text-xs text-ink-muted" x-text="item.category"></span>
                    </a>
                </li>
            </template>
        </ul>

        <p x-show="items.length === 0" class="px-3 py-3 text-sm text-ink-muted">
            Tidak ada produk untuk “<span class="font-medium text-ink" x-text="term"></span>”
        </p>

        <a
            x-show="items.length > 0"
            :href="`{{ route('catalog.index') }}?q=${encodeURIComponent(term)}`"
            class="mt-1 flex min-h-11 items-center justify-between rounded-xl border-t border-line px-3 text-sm font-medium text-ink-muted hover:text-ink"
        >
            <span>Lihat semua hasil</span>
            <x-icon name="arrow-right" class="w-4 h-4" />
        </a>
    </div>
</form>
