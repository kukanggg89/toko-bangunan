@php
    $waNumber = '62'.ltrim($buyer['phone'], '0');
@endphp

<x-layouts.owner :title="$buyer['name']" :back="['href' => route('owner.buyers.index'), 'label' => 'Pembeli']">
    <div x-data="buyerDetail(@js($buyer))" class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem] lg:items-start">
        <aside class="lg:sticky lg:top-20 lg:order-last">
            <x-owner.card class="p-5">
                <span x-show="deleted" x-cloak class="inline-flex items-center rounded-full bg-surface px-2.5 py-0.5 text-xs font-medium text-ink-muted">Dihapus</span>
                <span x-show="!deleted" :class="buyer.is_active ? 'bg-success-soft text-success' : 'bg-surface text-ink-muted'" class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium" x-text="buyer.is_active ? 'Aktif' : 'Nonaktif'"></span>
                <p class="mt-3 text-sm text-ink-muted" x-text="deleted ? 'Data pribadi sudah dianonimkan. Pesanan lama tetap tersimpan.' : (buyer.is_active ? 'Akun bisa login dan memesan.' : 'Akun tidak bisa login. Pesanan yang ada tetap diproses.')"></p>

                <div x-show="!deleted" class="mt-4 flex flex-col gap-2">
                    <x-button variant="outline" x-on:click="openReset()">
                        <x-icon name="key" class="h-4 w-4" />
                        <span>Reset password</span>
                    </x-button>
                    <x-button variant="outline" x-on:click="openDialog('toggle')">
                        <x-icon name="ban" class="h-4 w-4" x-show="buyer.is_active" />
                        <x-icon name="check" class="h-4 w-4" x-show="!buyer.is_active" />
                        <span x-text="buyer.is_active ? 'Nonaktifkan akun' : 'Aktifkan akun'"></span>
                    </x-button>
                    <button type="button" @click="openDialog('delete')" :disabled="buyer.running_orders > 0" class="min-h-11 rounded-full text-sm font-medium text-danger transition-colors hover:bg-danger-soft/60 disabled:pointer-events-none disabled:text-ink-muted">Hapus akun</button>
                    <p x-show="buyer.running_orders > 0" class="text-center text-xs text-ink-muted" x-text="`Bisa dihapus setelah ${buyer.running_orders} pesanan berjalan selesai.`"></p>
                </div>

                <dl x-show="!deleted" class="mt-5 space-y-3 border-t border-line pt-4 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="text-ink-muted">Email</dt>
                        <dd class="min-w-0 truncate text-right text-ink">{{ $buyer['email'] }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-ink-muted">No. HP</dt>
                        <dd class="text-right"><a href="https://wa.me/{{ $waNumber }}" target="_blank" rel="noopener" class="tabular-nums text-ink underline-offset-4 hover:underline">{{ $buyer['phone'] }}</a></dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-ink-muted">Terdaftar</dt>
                        <dd class="text-right text-ink" x-text="date(buyer.joined_at)"></dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-ink-muted">Pesanan</dt>
                        <dd class="text-right tabular-nums text-ink">{{ $buyer['orders'] }}</dd>
                    </div>
                </dl>
            </x-owner.card>
        </aside>

        <x-owner.card class="overflow-hidden">
            <x-owner.card-header title="Pesanan" :count="count($orders)" />
            <ul class="divide-y divide-line border-t border-line">
                @forelse ($orders as $order)
                    <li>
                        <a href="{{ route('owner.orders.show', $order['number']) }}" class="flex items-center gap-3 px-4 py-3 transition-colors hover:bg-surface sm:px-5">
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-sm font-medium tabular-nums text-ink">{{ $order['number'] }}</span>
                                <span class="mt-0.5 flex min-w-0 gap-x-3 text-xs text-ink-muted tabular-nums">
                                    <span class="shrink-0">{{ \Carbon\CarbonImmutable::parse($order['created_at'])->translatedFormat('j M Y') }}</span>
                                    <span class="shrink-0">{{ $order['fulfillment'] === 'pickup' ? 'Ambil' : 'Kirim' }}</span>
                                    <span class="truncate">{{ count($order['items']) }} barang</span>
                                </span>
                            </span>
                            <span class="flex shrink-0 flex-col items-end gap-1">
                                <span class="text-sm font-medium tabular-nums text-ink">@rupiah($order['total'])</span>
                                <x-order.status-badge :status="\App\Enums\OrderStatus::from($order['status'])" short class="px-2.5 py-0.5" />
                            </span>
                        </a>
                    </li>
                @empty
                    <li><x-owner.empty icon="receipt" title="Belum ada pesanan" description="Pembeli ini belum pernah memesan online." /></li>
                @endforelse
            </ul>
        </x-owner.card>

        <x-owner.dialog name="reset" title="Reset password" description-expr="password ? 'Kirim password ini ke pembeli. Password hanya tampil sekali.' : `Cocokkan dulu nomor HP pembeli: ${buyer.phone}. Sesi lama pembeli akan diakhiri.`">
            <div x-show="password" class="flex items-center justify-between gap-3 rounded-xl bg-surface px-4 py-3">
                <span class="font-mono text-lg font-medium tracking-wide text-ink" x-text="password"></span>
                <button type="button" @click="copyPassword()" class="inline-flex min-h-9 shrink-0 items-center gap-1.5 rounded-full px-3 text-xs font-medium text-ink hover:bg-canvas">
                    <x-icon name="copy" class="h-4 w-4" x-show="!copied" />
                    <x-icon name="check" class="h-4 w-4" x-show="copied" />
                    <span x-text="copied ? 'Tersalin' : 'Salin'"></span>
                </button>
            </div>
            <p x-show="password" class="mt-3 text-xs text-ink-muted">Pembeli wajib ganti password saat login berikutnya.</p>
            <p x-show="!password" class="text-sm text-ink-muted">Sistem membuat password sementara secara acak.</p>
            <x-slot:footer>
                <x-button variant="outline" x-show="!password" x-on:click="closeReset()">Batal</x-button>
                <x-button x-show="!password" x-on:click="submitReset()">Buat password sementara</x-button>
                <x-button x-show="password" x-on:click="closeReset()">Selesai</x-button>
            </x-slot:footer>
        </x-owner.dialog>

        <x-owner.dialog name="toggle" title-expr="buyer.is_active ? 'Nonaktifkan akun' : 'Aktifkan akun'" description-expr="buyer.is_active ? `${buyer.name} tidak bisa login sampai diaktifkan lagi. Sesinya diakhiri dan tautan keranjang bersama ikut mati.` : `${buyer.name} bisa login dan memesan lagi.`">
            <x-slot:footer>
                <x-button variant="outline" x-on:click="closeDialog()">Batal</x-button>
                <x-button x-bind:class="buyer.is_active && '!bg-danger hover:!bg-danger-hover'" x-on:click="submitToggle()"><span x-text="buyer.is_active ? 'Nonaktifkan' : 'Aktifkan'"></span></x-button>
            </x-slot:footer>
        </x-owner.dialog>

        <x-owner.dialog name="delete" title="Hapus akun" description-expr="`Nama, email, dan nomor HP ${buyer.name} dianonimkan. Alamat, keranjang, dan tautan keranjang bersama dihapus. Pesanan lama tetap tersimpan untuk pembukuan.`">
            <x-slot:footer>
                <x-button variant="outline" x-on:click="closeDialog()">Batal</x-button>
                <x-button variant="danger" x-on:click="submitDelete()">Hapus akun</x-button>
            </x-slot:footer>
        </x-owner.dialog>
    </div>
</x-layouts.owner>
