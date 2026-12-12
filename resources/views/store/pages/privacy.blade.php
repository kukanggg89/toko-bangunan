<x-layouts.store :title="'Kebijakan Privasi'">
    <x-layouts.page size="medium">
        <h1 class="heading-page">Kebijakan Privasi</h1>
        <p class="mt-2.5 text-sm sm:text-md text-ink-muted">
            Berlaku untuk seluruh layanan pemesanan online {{ $storeSettings['store_name'] }}.
        </p>

        <div class="mt-10 border-y border-line divide-y divide-line text-sm sm:text-md leading-relaxed text-ink-muted">
            <section class="py-7">
                <h2 class="heading-section">Data yang kami simpan</h2>
                <p class="mt-2.5">
                    Kami hanya mengumpulkan data yang dibutuhkan untuk memproses pesanan dan mengantar material ke lokasi Anda: nama lengkap, alamat email, nomor telepon, alamat pengiriman, serta bukti transfer yang Anda unggah. Kami tidak meminta data identitas lain di luar keperluan pengiriman.
                </p>
            </section>

            <section class="py-7">
                <h2 class="heading-section">Tujuan penggunaan & akses data</h2>
                <p class="mt-2.5">
                    Data pesanan dan kontak hanya dapat diakses oleh Anda sebagai pemilik akun serta pemilik toko dalam konteks verifikasi pembayaran dan pengantaran barang. Bukti transfer disimpan pada penyimpanan privat dan tidak dapat diakses lewat tautan publik.
                </p>
            </section>

            <section class="py-7">
                <h2 class="heading-section">Permintaan penghapusan akun</h2>
                <p class="mt-2.5">
                    Anda dapat mengajukan penghapusan akun dengan menghubungi kontak toko di {{ $storeSettings['store_phone'] }}. Saat akun dihapus, data pribadi (nama, email, telepon, dan alamat tersimpan) akan dianonimkan, sementara ringkasan transaksi pesanan tetap disimpan untuk pembukuan toko.
                </p>
            </section>
        </div>
    </x-layouts.page>
</x-layouts.store>
