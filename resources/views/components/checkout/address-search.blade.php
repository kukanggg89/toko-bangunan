<div>
    <label for="address-search" class="block text-sm font-medium text-ink mb-1.5">Cari lokasi</label>
    <div class="relative z-10" x-on:click.outside="searchOpen = false">
        <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-muted" />
        <input
            id="address-search"
            type="search"
            autocomplete="off"
            role="combobox"
            aria-autocomplete="list"
            aria-controls="address-suggestions"
            x-bind:aria-expanded="searchOpen"
            x-bind:aria-activedescendant="activeSuggestion >= 0 ? `suggestion-${activeSuggestion}` : null"
            x-model="query"
            x-on:input.debounce.400ms="search()"
            x-on:focus="suggestions.length > 0 && (searchOpen = true)"
            x-on:keydown.arrow-down.prevent="moveSuggestion(1)"
            x-on:keydown.arrow-up.prevent="moveSuggestion(-1)"
            x-on:keydown.enter.prevent="pickActiveSuggestion()"
            x-on:keydown.escape="searchOpen = false"
            placeholder="Nama jalan, perumahan, atau gedung"
            class="form-control h-11 pl-10 pr-3.5"
        >
        <div
            x-show="searchOpen"
            x-cloak
            x-transition.opacity.duration.120ms
            class="absolute left-0 right-0 mt-2 rounded-2xl bg-canvas p-1.5 shadow-overlay"
        >
            <p x-show="searchState === 'loading'" class="px-3 py-2.5 text-sm text-ink-muted">Mencari...</p>
            <p x-show="searchState === 'empty'" class="px-3 py-2.5 text-sm text-ink-muted">Lokasi tidak ditemukan. Coba kata lain atau klik langsung di peta.</p>
            <p x-show="searchState === 'failed'" class="px-3 py-2.5 text-sm text-ink-muted">Pencarian sedang bermasalah. Klik langsung di peta untuk menandai titik.</p>
            <ul id="address-suggestions" role="listbox" aria-label="Saran lokasi" x-show="suggestions.length > 0">
                <template x-for="(suggestion, index) in suggestions" :key="suggestion.id">
                    <li
                        role="option"
                        x-bind:id="`suggestion-${index}`"
                        x-bind:aria-selected="activeSuggestion === index"
                        x-on:click="choose(suggestion)"
                        x-on:mouseenter="activeSuggestion = index"
                        x-bind:class="activeSuggestion === index ? 'bg-surface' : ''"
                        class="cursor-pointer rounded-xl px-3 py-2.5 text-sm transition-colors"
                    >
                        <span class="block truncate font-medium text-ink" x-text="suggestion.title"></span>
                        <span class="block truncate text-xs text-ink-muted" x-show="suggestion.detail" x-text="suggestion.detail"></span>
                    </li>
                </template>
            </ul>
        </div>
    </div>
</div>
