@php
    $whatsapp = 'https://wa.me/62'.ltrim($buyer['phone'], '0');
    $initials = collect(explode(' ', $buyer['name']))->take(2)->map(fn (string $word) => mb_substr($word, 0, 1))->join('');
    $joined = \Carbon\CarbonImmutable::parse($buyer['joined_at'])->translatedFormat('j M Y');
@endphp

<x-layouts.owner :title="$buyer['name']" :back="['href' => route('owner.buyers.index'), 'label' => 'Pembeli']">
    <div x-data="buyerDetail(@js($buyer), @js(['reset' => route('owner.buyers.reset-password', $buyer['id']), 'status' => route('owner.buyers.status', $buyer['id']), 'destroy' => route('owner.buyers.destroy', $buyer['id'])]))" class="mx-auto flex w-full max-w-6xl flex-col gap-6">
        <header class="flex flex-wrap items-center justify-between gap-4">
            <h1 class="min-w-0 truncate font-display text-[1.75rem] leading-tight font-semibold tracking-tight text-ink" x-text="deleted ? 'Pembeli dihapus' : buyer.name">{{ $buyer['name'] }}</h1>
            <div class="flex flex-wrap gap-2">
                <span class="meta-chip"><x-icon name="calendar" class="h-4 w-4 text-ink-muted" /><span class="tabular-nums">Terdaftar {{ $joined }}</span></span>
                <span class="meta-chip"><x-icon name="receipt" class="h-4 w-4 text-ink-muted" /><span class="tabular-nums">{{ $buyer['orders'] }} pesanan</span></span>
            </div>
        </header>

        <section class="owner-card flex flex-col gap-4 p-5 sm:p-6 lg:flex-row lg:items-center lg:justify-between" aria-labelledby="buyer-status">
            <div class="min-w-0">
                <h2 id="buyer-status" class="font-display text-2xl font-semibold tracking-tight" :class="!deleted && buyer.is_active ? 'text-accent' : 'text-ink'" x-text="deleted ? 'Dihapus' : (buyer.is_active ? 'Aktif' : 'Nonaktif')"></h2>
                <p x-show="deleted || !buyer.is_active" x-cloak class="mt-1.5 text-sm text-ink" x-text="deleted ? 'Data pribadi dianonimkan.' : 'Tidak bisa login.'"></p>
            </div>
            <div x-show="!deleted" class="flex flex-col gap-2 sm:flex-row">
                <x-button variant="outline" x-on:click="openReset()">
                    <x-icon name="key" class="h-4 w-4" />Reset password
                </x-button>
                <x-button variant="outline" x-on:click="openDialog('toggle')">
                    <x-icon name="ban" class="h-4 w-4" x-show="buyer.is_active" />
                    <x-icon name="check" class="h-4 w-4" x-show="!buyer.is_active" />
                    <span x-text="buyer.is_active ? 'Nonaktifkan' : 'Aktifkan'"></span>
                </x-button>
                <x-button variant="danger-outline" x-on:click="openDialog('delete')" x-bind:disabled="buyer.running_orders > 0" x-bind:title="buyer.running_orders > 0 ? `Selesaikan ${buyer.running_orders} pesanan berjalan dulu` : null" class="disabled:opacity-50">
                    <x-icon name="trash" class="h-4 w-4" />Hapus akun
                </x-button>
            </div>
        </section>

        <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
            <x-card.sheet class="overflow-hidden">
                <x-card.header title="Pesanan" :count="$orders->total()" />
                @if ($orders->isNotEmpty())
                    <table class="data-table hidden md:table">
                        <x-table.head>
                            <th scope="col" class="col-id pl-5 pr-4">Pesanan</th>
                            <th scope="col" class="col-date pr-4">Dibuat</th>
                            <th scope="col" class="col-method hidden pr-4 xl:table-cell">Metode</th>
                            <th scope="col" class="col-status pr-4">Status</th>
                            <th scope="col" class="col-money pr-5 text-right">Total</th>
                        </x-table.head>
                        <tbody>
                            @foreach ($orders as $order)
                                @php($url = route('owner.orders.show', $order['number']))
                                <tr @click="$event.target.closest('a') || (window.location.href = @js($url))">
                                    <td class="pl-5 pr-4"><a href="{{ $url }}" class="font-medium tabular-nums text-accent underline-offset-4 hover:underline">{{ $order['number'] }}</a></td>
                                    <td class="pr-4 tabular-nums text-ink-muted">{{ \Carbon\CarbonImmutable::parse($order['created_at'])->translatedFormat('j M Y, H.i') }}</td>
                                    <td class="hidden pr-4 text-ink-muted xl:table-cell">{{ \App\Enums\FulfillmentMethod::from($order['fulfillment'])->label() }}</td>
                                    <td class="pr-4"><x-order.status-badge :status="\App\Enums\OrderStatus::from($order['status'])" short /></td>
                                    <td class="pr-5 text-right tabular-nums text-ink-muted">@rupiah($order['total'])</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    <ul class="md:hidden">
                        @foreach ($orders as $order)
                            <li class="border-t border-line">
                                <a href="{{ route('owner.orders.show', $order['number']) }}" class="block px-4 py-3 transition-colors active:bg-surface/50">
                                    <span class="flex items-baseline justify-between gap-3">
                                        <span class="truncate text-sm font-medium tabular-nums text-ink">{{ $order['number'] }}</span>
                                        <span class="shrink-0 text-sm font-medium tabular-nums text-ink">@rupiah($order['total'])</span>
                                    </span>
                                    <span class="mt-1.5 flex items-center justify-between gap-3">
                                        <span class="flex min-w-0 gap-x-3 text-xs text-ink-muted tabular-nums">
                                            <span class="truncate">{{ \Carbon\CarbonImmutable::parse($order['created_at'])->translatedFormat('j M Y') }}</span>
                                            <span class="shrink-0">{{ \App\Enums\FulfillmentMethod::from($order['fulfillment'])->label() }}</span>
                                        </span>
                                        <x-order.status-badge :status="\App\Enums\OrderStatus::from($order['status'])" short />
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                    <div class="px-4 pb-4">
                        <x-navigation.pagination :paginator="$orders" noun="pesanan" />
                    </div>
                @else
                    <x-feedback.empty-state icon="receipt" title="Belum ada pesanan" />
                @endif
            </x-card.sheet>

            <x-card.sheet x-show="!deleted" class="p-4 sm:p-5">
                <div class="flex items-center gap-3">
                    <x-media.avatar :initials="$initials" class="h-11 w-11 text-sm" />
                    <div class="min-w-0">
                        <p class="truncate font-medium text-ink">{{ $buyer['name'] }}</p>
                        <p class="text-sm text-ink-muted tabular-nums">{{ $buyer['phone'] }}</p>
                    </div>
                </div>
                <x-button variant="outline" :href="$whatsapp" target="_blank" rel="noopener" class="mt-4 w-full">
                    <x-icon name="phone" class="h-4 w-4" />Chat WhatsApp
                </x-button>
                <dl class="mt-4 space-y-2 border-t border-line pt-4 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="text-ink-muted">Email</dt>
                        <dd class="min-w-0 truncate text-right text-ink">{{ $buyer['email'] }}</dd>
                    </div>
                </dl>
            </x-card.sheet>
        </div>

        <x-dialog.named name="reset" title="Reset password" description-expr="password ? 'Hanya tampil sekali.' : `Cocokkan nomor HP: ${buyer.phone}.`">
            <div x-show="password" class="flex items-center justify-between gap-3 rounded-xl bg-surface px-4 py-3">
                <span class="font-mono text-lg font-medium tracking-wide text-ink" x-text="password"></span>
                <button type="button" @click="copyPassword()" class="inline-flex min-h-9 shrink-0 items-center gap-1.5 rounded-full px-3 text-xs font-medium text-ink hover:bg-canvas">
                    <x-icon name="copy" class="h-4 w-4" x-show="!copied" />
                    <x-icon name="check" class="h-4 w-4" x-show="copied" />
                    <span x-text="copied ? 'Tersalin' : 'Salin'"></span>
                </button>
            </div>
            <x-slot:footer>
                <x-button variant="outline" x-show="!password" x-on:click="closeReset()">Kembali</x-button>
                <x-button x-show="!password" x-on:click="submitReset()">Buat password sementara</x-button>
                <x-button x-show="password" x-ref="resetDone" x-on:click="closeReset()">Selesai</x-button>
            </x-slot:footer>
        </x-dialog.named>

        <x-dialog.named name="toggle" title-expr="buyer.is_active ? 'Nonaktifkan akun' : 'Aktifkan akun'" description-expr="buyer.is_active ? `${buyer.name} tidak bisa login sampai diaktifkan lagi.` : `${buyer.name} bisa login lagi.`">
            <x-slot:footer>
                <x-button variant="outline" x-on:click="closeDialog()">Kembali</x-button>
                <x-button x-bind:class="buyer.is_active && '!bg-danger hover:!bg-danger-hover'" x-on:click="submitToggle()"><span x-text="buyer.is_active ? 'Nonaktifkan' : 'Aktifkan'"></span></x-button>
            </x-slot:footer>
        </x-dialog.named>

        <x-dialog.named name="delete" title="Hapus akun" description-expr="`Data pribadi ${buyer.name} dianonimkan. Riwayat pesanan tetap tersimpan.`">
            <x-slot:footer>
                <x-button variant="outline" x-on:click="closeDialog()">Kembali</x-button>
                <x-button variant="danger" x-on:click="submitDelete()">Hapus akun</x-button>
            </x-slot:footer>
        </x-dialog.named>
    </div>
</x-layouts.owner>
