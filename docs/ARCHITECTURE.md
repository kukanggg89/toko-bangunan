# ARCHITECTURE.md: Website Toko Bahan Bangunan

> Status: Living document.

## 1. Ringkasan Arsitektur

Aplikasi memakai **Laravel + Blade + Tailwind CSS** (peta alamat: MapLibre GL JS dengan gaya Positron dari OpenFreeMap dan pencarian alamat Photon, keduanya dari data OpenStreetMap) dengan pemisahan modular per domain (`Store` untuk sisi publik/pembeli dan `Owner` untuk sisi pemilik toko), serta lapisan `Services` untuk aturan bisnis inti.

Interaksi di browser memakai Alpine.js dan animasi GSAP. Stack tidak dikunci: library yang memudahkan boleh dipakai lalu disesuaikan dengan `docs/DESIGN.md`, asal tidak memaksakan gaya sendiri. Untuk area owner:

| Kebutuhan | Pilihan | Catatan |
| --- | --- | --- |
| Komponen yang sudah ada | Komponen Blade toko di `resources/views/components` | Dipakai ulang, tidak dibuat ulang |
| Dialog, dropdown, tab, date picker | Komponen Blade `components/owner` dengan Alpine | Dialog jadi bottom sheet di HP; date picker rentang dibuat sendiri karena UI bawaan browser tidak dipakai |
| Kunci fokus, buka-tutup | Plugin resmi Alpine: focus, collapse | `x-trap` di dialog, `x-collapse` di panel kalkulator varian |
| Grafik penjualan | Chart.js | Font, warna, dan tooltip HTML mengikuti tema |
| Tabel (sortir, filter, pilih banyak, halaman) | Alpine langsung | Library tabel headless butuh kode penghubung yang lebih panjang; nanti filter dan halaman pindah ke server |

Tahap pertama area owner hanya front-end. Katalog, stok, pengaturan, dan tarif dibaca dari database asli lewat `OwnerDemoData`, sedangkan pesanan, nota, dan pembeli digenerate deterministik per tanggal. Semua aksi (verifikasi pembayaran, simpan produk, barang masuk, reset password, simpan pengaturan) hanya mengubah state Alpine lalu menampilkan toast, dan kembali ke data awal saat halaman dimuat ulang.

Semua data toko tersimpan di MariaDB lewat Eloquent Model, dengan migrasi sesuai `docs/PRD.md` bagian 9 dan `docs/PDM.drawio`. Autentikasi memakai Laravel Auth dan tabel `users`, dengan akun bawaan dari seeder `user@mail.com`/`user` (pembeli) dan `admin@mail.com`/`admin` (owner). Login hanya memakai email. Yang belum dibangun: keranjang bersama, profil & alamat tersimpan, aksi owner yang tersimpan ke database (halaman owner masih front-end), dan reset password oleh owner (bagian 5.6 sampai 5.8).

## 2. Struktur Folder Modular

```text
docs/
├── PRD.md                        # Kebutuhan produk, aturan bisnis, alur, skema DB target
├── DESIGN.md                     # Arah visual, palet, tipografi, ikon, komponen, aset foto
├── ARCHITECTURE.md               # Dokumen ini
└── PDM.drawio                    # PDM 19 tabel: tipe, FK, index, CHECK

app/
├── Enums/
│   ├── OrderStatus.php           # Status pesanan, label, tahap stepper, dan transisi yang diizinkan
│   └── PaymentStatus.php         # Status bukti transfer dan labelnya
├── Support/
│   ├── Rupiah.php                # Format rupiah, dipakai directive @rupiah
│   ├── Kilometer.php             # Format jarak km gaya Indonesia (12,5)
│   └── OwnerDemoData.php         # Data area owner: katalog dan stok dari DB, pesanan, nota, pembeli, riwayat stok digenerate per tanggal
├── Models/
│   └── User.php                  # Termasuk isOwner(), first_name, initials untuk header
├── Policies/
│   └── OrderPolicy.php           # view (pembeli atau owner) dan manage (pembeli), selain itu 404
├── Rules/
│   └── PhoneNumber.php           # Validasi nomor HP dipakai register dan checkout
├── Services/
│   ├── AddressService.php        # Alamat tersimpan: opsi + ongkir, batas jumlah, buat alamat baru
│   ├── AuthService.php           # Login, register, logout, user aktif
│   ├── CatalogService.php        # Produk aktif, pencarian, varian, produk terkait
│   ├── CartService.php           # Ringkasan, tambah, ubah jumlah, hapus item keranjang
│   ├── CheckoutService.php       # Siapkan checkout, buat pesanan (kunci stok, salin data, simpan alamat baru)
│   ├── FulfillmentService.php    # Titik toko, link petunjuk arah, tarif per jarak (haversine), tanggal ambil
│   ├── OrderService.php          # Batal (stok kembali), terima, pesan ulang, kedaluwarsa otomatis
│   ├── OrderQueryService.php     # Daftar dan detail pesanan untuk halaman akun
│   ├── OrderStatusService.php    # Kunci baris pesanan, cek transisi per cara ambil, catat log status
│   ├── ProductImageService.php   # Foto produk jadi persegi 1024 px, simpan AVIF, WebP, JPG di disk public
│   └── PaymentService.php        # Unggah bukti transfer, tolak setelah batas bayar
└── Http/
    ├── Middleware/
    │   ├── AddSecurityHeaders.php    # X-Frame-Options dan X-Content-Type-Options di semua halaman web
    │   ├── EnsureUserIsLoggedIn.php  # Arahkan tamu ke login
    │   ├── ExpireOverdueOrders.php   # Batalkan pesanan lewat batas bayar di tiap request, agar stok tidak tersangkut walau tanpa cron
    │   ├── EnsureUserIsOwner.php     # Selain owner dapat 404 di /owner/*
    │   └── (menyusul)                # EnsurePasswordChanged (tahan akun must_change_password di form ganti password)
    ├── Controllers/
    │   ├── Store/
    │   │   ├── HomeController.php
    │   │   ├── CatalogController.php
    │   │   ├── CalculatorController.php    # Halaman kalkulator bahan
    │   │   ├── CartController.php
    │   │   ├── CheckoutController.php
    │   │   ├── OrderController.php         # Daftar, detail, batal, terima, pesan ulang
    │   │   ├── OrderPaymentController.php  # Halaman bayar, unggah bukti, lihat bukti
    │   │   ├── LoginController.php         # Form login, masuk, keluar
    │   │   ├── RegisterController.php      # Form daftar, simpan akun
    │   │   └── PageController.php
    │   └── Owner/
    │       ├── DashboardController.php     # Ringkasan, grafik, antrian, stok menipis
    │       ├── OrderController.php         # Daftar, detail, gambar bukti transfer (SVG)
    │       ├── StoreSaleController.php     # Daftar nota, form kasir, detail nota
    │       ├── ProductController.php       # Daftar, form tambah dan ubah
    │       ├── CategoryController.php
    │       ├── StockController.php         # Level stok semua varian dan riwayatnya
    │       ├── BuyerController.php         # Daftar dan detail pembeli
    │       └── SettingController.php
    └── Requests/
        ├── Store/
        │   ├── AddToCartRequest.php
        │   ├── UpdateCartRequest.php
        │   ├── CheckoutRequest.php
        │   ├── UploadPaymentRequest.php
        │   ├── LoginRequest.php       # Termasuk authenticate() dan batas percobaan
        │   └── RegisterRequest.php    # Termasuk batas percobaan setelah validasi
        └── Owner/                # Menyusul: produk, stok, nota penjualan, status pesanan, reset password pembeli, pengaturan

resources/
├── css/
│   ├── app.css                   # Titik masuk: import Tailwind dan file di bawah
│   ├── theme.css                 # Token @theme: warna, ukuran teks, shadow (float, overlay, dialog), easing
│   ├── base.css                  # Reset dasar, cursor, focus-visible, autofill
│   ├── utilities.css             # @utility: heading-*, page-gutter, card-float, form-control, error-text, dll.
│   ├── motion.css                # Keyframe rise-in dan aturan prefers-reduced-motion
│   └── components/               # Gaya per komponen: hero, brand-marquee, notch, product-card, accordion, pin-map
├── js/
│   ├── app.js                    # Daftarkan komponen Alpine dan jalankan fitur halaman
│   ├── components/               # Komponen Alpine (header, select, katalog beranda, kalkulator, peta toko, varian, accordion, dialog)
│   ├── features/                 # Perilaku halaman (keranjang, checkout, pembayaran, animasi, toast)
│   ├── owner/                    # Komponen halaman owner; shared.js berisi ownerPage (dialog + helper format) dan paginated
│   └── lib/                      # Helper kecil (format, request JSON, kunci scroll, motion, geo, pencarian alamat Photon, peta pin)
└── views/
    ├── components/
    │   ├── layouts/              # store, store-header, store-footer, footer-link, owner, owner-sidebar, owner-quick-actions
    │   ├── owner/                # card, card-header, stat, dialog, field, select, switch, checkbox, search, segmented, date-range, pagination, empty, settings-section
    │   ├── form/                 # field (label + error), input, textarea, error
    │   ├── button, chip, icon-button, arrow-button        # Tombol dengan varian dan ukuran
    │   ├── page, page-header, card, panel, option-card    # Kerangka halaman dan kartu
    │   ├── toast/                # toast, action, stack (toast.js menyalin template x-toast)
    │   ├── order/                # actions, cancel-button, status-badge, progress, status-timeline, fulfillment-details, item-list, totals
    │   ├── product/              # card, grid
    │   ├── checkout/             # steps, fulfillment-method, delivery-address, new-address-fields, address-search, pickup-details, order-summary
    │   ├── calculator/           # amount-field, estimate (dipakai beranda dan /kalkulator)
    │   ├── home/                 # Bagian beranda: hero, brand-marquee, featured-products, material-calculator, reasons, cta-banner
    │   └── icon, notice, confirm-action, empty-state, dll.
    ├── store/                    # Beranda, katalog, detail, kalkulator, keranjang, checkout, bayar, pesanan, kontak, privasi, auth/
    ├── errors/                   # 403 dan 404 pakai layout toko; 500 dan 503 berdiri sendiri tanpa database agar tetap tampil saat database mati
    └── owner/                    # dashboard, orders/, store-sales/, products/, categories/, stock/, buyers/, settings

lang/id/validation.php            # Pesan validasi bawaan dan nama field dalam bahasa Indonesia
config/trustedproxy.php           # Proxy tepercaya dari TRUSTED_PROXIES, kosong berarti header X-Forwarded-* diabaikan

routes/
├── web.php                       # Memuat store.php dan owner.php
├── store.php                     # Rute publik dan pembeli
└── owner.php                     # Rute owner (/owner/*)

database/seeders/
├── ProductImageSeeder.php        # Pasang foto dari images/products/{slug} ke produk, dilewati saat test
└── images/products/             # Foto final per produk, nama file = slug (jpg, png, atau webp)

public/
└── images/                       # Foto hero, banner, dan logo merek (brands/)

storage/app/public/products/      # Hasil olahan foto produk, diakses lewat /storage (php artisan storage:link)
```

## 3. Aturan Modularitas & Konvensi

1. **Controller tipis:** Controller hanya menerima input tervalidasi (Form Request), memanggil Service, lalu mengembalikan view atau redirect dengan flash message. Controller tidak menjalankan aturan bisnis sendiri.
2. **Aturan bisnis terpusat di Services:**
   - Stok adalah jumlah `stock_movements`. Baris baru hanya ditulis service: `CheckoutService` saat pesanan dibuat, `OrderService` saat pesanan batal.
   - `stock_movements` dan `order_status_logs` append-only, dengan cara menjaganya di `docs/PRD.md` bagian 9.
   - Semua perubahan status pesanan wajib lewat `OrderStatusService`, mengikuti transisi di `docs/PRD.md` bagian 5.5. Aksinya dijalankan di dalam `withLockedOrder` (kunci baris pesanan), supaya batal, kedaluwarsa, dan unggah bukti yang datang bersamaan tidak saling tumpuk.
   - Nilai status pesanan dan pembayaran memakai enum `OrderStatus` dan `PaymentStatus`, bukan string lepas. Kodenya bahasa Inggris sesuai `docs/PRD.md` bagian 9, labelnya bahasa Indonesia.
3. **Kode bersih tanpa komentar:** Penamaan class, method, dan variabel harus jelas serta fungsi dibuat kecil dan fokus.
4. **Pemetaan rute:** Mengikuti daftar halaman pada `docs/PRD.md` bagian 8 dalam Bahasa Indonesia (`/produk`, `/keranjang`, `/checkout`, `/akun/pesanan`, `/owner/*`).
5. **UI lewat komponen:** Pola yang muncul lebih dari sekali (tombol, chip, field form, kartu, judul halaman) dipanggil dari `resources/views/components`, bukan disalin class-nya. Warna, shadow, dan easing memakai token `@theme` di `theme.css` (`text-danger`, `bg-ink-hover`, dll.), tidak menulis hex langsung di Blade. Harga ditulis dengan `@rupiah($nilai)`.
6. **Kontrak data view:** Data yang dibaca view (key array dari service seperti `$product['name']`, atau atribut Model seperti `$order->status`) adalah kontrak antara backend dan frontend. Perubahan key atau atribut wajib dikabarkan ke frontend dan diubah bersama view serta test-nya dalam PR yang sama. `php artisan test` wajib hijau sebelum merge, dengan feature test di `tests/Feature/` yang membuka tiap halaman.
