<x-layouts.owner title="Pembeli">
    <div x-data="buyerList(@js((object) $filters))" class="flex flex-col gap-4">
        <x-table.toolbar search="search" label="Cari pembeli" placeholder="Cari nama, email, atau nomor HP" @keydown.enter.prevent="search = $event.target.value; navigate()" @search="navigate()">
            <x-form.dropdown model="status" filter="Status akun" :options="['' => 'Semua', 'active' => 'Aktif', 'inactive' => 'Nonaktif']" />
        </x-table.toolbar>

        <x-card.sheet x-ref="list" class="scroll-mt-20 overflow-hidden">
            @if ($buyers->isNotEmpty())
                <table class="data-table hidden md:table">
                    <x-table.head>
                        <th scope="col" class="pl-5 pr-4">Nama</th>
                        <th scope="col" class="col-wide hidden pr-4 xl:table-cell">Email</th>
                        <th scope="col" class="col-text pr-4">No. HP</th>
                        <th scope="col" class="col-date hidden pr-4 xl:table-cell">Pesan terakhir</th>
                        <th scope="col" class="col-money pr-4 text-right">Pesanan</th>
                        <th scope="col" class="col-status pr-5 text-right">Status</th>
                    </x-table.head>
                    <tbody>
                        @foreach ($buyers as $buyer)
                            @php($url = route('owner.buyers.show', $buyer['id']))
                            <tr @click="$event.target.closest('a') || (window.location.href = @js($url))">
                                <td class="pl-5 pr-4">
                                    <a href="{{ $url }}" class="font-medium text-accent underline-offset-4 hover:underline" title="{{ $buyer['name'] }}">{{ $buyer['name'] }}</a>
                                </td>
                                <td class="hidden pr-4 text-ink-muted xl:table-cell">{{ $buyer['email'] }}</td>
                                <td class="pr-4 text-ink-muted tabular-nums">{{ $buyer['phone'] }}</td>
                                <td class="hidden pr-4 text-ink-muted tabular-nums xl:table-cell">{{ $buyer['last_order_at'] ? \Illuminate\Support\Carbon::parse($buyer['last_order_at'])->translatedFormat('j M Y, H.i') : 'Belum pernah' }}</td>
                                <td class="pr-4 text-right tabular-nums">
                                    @if ($buyer['running_orders'] > 0)
                                        <span class="mr-2 text-xs text-ink-muted">{{ $buyer['running_orders'] }} berjalan</span>
                                    @endif
                                    <span class="text-ink-muted">{{ $buyer['orders'] }}</span>
                                </td>
                                <td class="pr-5 text-right">
                                    <span data-tone="{{ $buyer['is_active'] ? 'done' : 'idle' }}" class="status-badge">{{ $buyer['is_active'] ? 'Aktif' : 'Nonaktif' }}</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <ul class="md:hidden [&>li:first-of-type]:border-t-0">
                    @foreach ($buyers as $buyer)
                        <li class="border-t border-line">
                            <a href="{{ route('owner.buyers.show', $buyer['id']) }}" class="block px-4 py-3">
                                <span class="flex items-center justify-between gap-3">
                                    <span class="truncate text-sm font-medium text-ink">{{ $buyer['name'] }}</span>
                                    <span data-tone="{{ $buyer['is_active'] ? 'done' : 'idle' }}" class="status-badge">{{ $buyer['is_active'] ? 'Aktif' : 'Nonaktif' }}</span>
                                </span>
                                <span class="mt-1 flex items-baseline justify-between gap-3 text-xs text-ink-muted tabular-nums">
                                    <span class="truncate">{{ $buyer['phone'] }}</span>
                                    <span class="shrink-0">{{ $buyer['orders'] }} pesanan</span>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @else
                <x-feedback.empty-state icon="users" title="Pembeli tidak ditemukan" description="Coba cari pakai nomor HP yang terdaftar.">
                    <x-button variant="soft" x-show="hasFilters" x-on:click="clearFilters()" class="mt-5">Hapus semua filter</x-button>
                </x-feedback.empty-state>
            @endif
        </x-card.sheet>

        <x-navigation.pagination :paginator="$buyers" noun="pembeli" />
    </div>
</x-layouts.owner>
