# ARCHITECTURE.md: Website Toko Bahan Bangunan (Demo)

> Status: Living document.

## 1. Ringkasan Arsitektur

Aplikasi memakai **Laravel + Blade + Tailwind CSS** (peta alamat: MapLibre GL JS dengan gaya Positron dari OpenFreeMap dan pencarian alamat Photon, keduanya dari data OpenStreetMap) dengan pemisahan modular per domain (`Store` untuk sisi publik/pembeli dan `Owner` untuk sisi pemilik toko), lapisan `Services` untuk aturan bisnis inti, serta lapisan `Data` yang mengisolasi penyimpanan.

Semua data toko tersimpan di MariaDB lewat Eloquent Model, dengan migrasi sesuai `docs/PRD.md` bagian 9 dan `docs/PDM.drawio`. Autentikasi memakai Laravel Auth dan tabel `users`, dengan akun bawaan dari seeder `user@mail.com`/`user` (pembeli) dan `admin@mail.com`/`admin` (owner). Login hanya memakai email. Yang belum dibangun: kalkulator masih memakai data tetap di `material-calculator.js` (target bagian 5.2), keranjang bersama, profil & alamat tersimpan, halaman owner, dan reset password oleh owner (bagian 5.6 sampai 5.8).

## 2. Struktur Folder Modular

```text
docs/
├── PRD.md                        # Kebutuhan produk, aturan bisnis, alur, skema DB target
├── DESIGN.md                     # Arah visual, palet, tipografi, ikon, komponen, aset foto
├── ARCHITECTURE.md               # Dokumen ini
└── PDM.drawio                    # PDM 19 tabel: tipe, FK, index, CHECK

app/
├── Enums/
│   ├── OrderStatus.php           # Status pesanan, label, dan transisi yang diizinkan
│   └── PaymentStatus.php         # Status bukti transfer dan labelnya
├── Support/
│   ├── Rupiah.php                # Format rupiah, dipakai directive @rupiah
│   └── Kilometer.php             # Format jarak km gaya Indonesia (12,5)
├── Services/
│   ├── AuthService.php           # Login, register, logout, user aktif
│   ├── CatalogService.php        # Produk aktif, pencarian, varian, produk terkait
│   ├── CartService.php           # Ringkasan, tambah, ubah jumlah, hapus item keranjang
│   ├── CheckoutService.php       # Siapkan checkout, buat pesanan (kunci stok, salin data, simpan alamat baru)
│   ├── FulfillmentService.php    # Titik toko, tarif per jarak (haversine), tanggal ambil
│   ├── OrderService.php          # Batal (stok kembali), terima, pesan ulang, kedaluwarsa otomatis
│   ├── OrderQueryService.php     # Daftar dan detail pesanan untuk halaman akun
│   ├── OrderStatusService.php    # Kunci baris pesanan, cek transisi per cara ambil, catat log status
│   └── PaymentService.php        # Unggah bukti transfer, tolak setelah batas bayar
└── Http/
    ├── Middleware/
    │   ├── EnsureUserIsLoggedIn.php  # Arahkan tamu ke login
    │   ├── ExpireOverdueOrders.php   # Batalkan pesanan lewat batas bayar di tiap request, agar stok tidak tersangkut walau tanpa cron
    │   └── (menyusul)                # EnsureUserIsOwner, EnsurePasswordChanged (tahan akun must_change_password di form ganti password)
    ├── Controllers/
    │   ├── Store/
    │   │   ├── HomeController.php
    │   │   ├── CatalogController.php
    │   │   ├── CartController.php
    │   │   ├── CheckoutController.php
    │   │   ├── AccountOrderController.php
    │   │   ├── AuthController.php
    │   │   └── PageController.php
    │   └── Owner/                # Menyusul: Dashboard, Product, Category, Stock, StoreSale, Order, Buyer, Setting
    └── Requests/
        ├── Store/
        │   ├── AddToCartRequest.php
        │   ├── UpdateCartRequest.php
        │   ├── CheckoutRequest.php
        │   ├── UploadPaymentRequest.php
        │   ├── LoginRequest.php
        │   └── RegisterRequest.php
        └── Owner/                # Menyusul: produk, stok, nota penjualan, status pesanan, reset password pembeli, pengaturan

resources/
├── css/
│   └── app.css                   # Token warna (@theme), utility judul heading-*, animasi, focus-visible
├── js/
│   ├── app.js                    # Daftarkan komponen Alpine dan jalankan fitur halaman
│   ├── components/               # Komponen Alpine (header, select, katalog beranda, kalkulator, varian, accordion, dialog)
│   ├── features/                 # Perilaku halaman (keranjang, checkout, pembayaran, animasi, toast)
│   └── lib/                      # Helper kecil (format rupiah, request JSON, kunci scroll)
└── views/
    ├── components/
    │   ├── layouts/              # store, store-header, store-footer, footer-link (owner menyusul)
    │   ├── form/                 # field (label + error), input, textarea, error
    │   ├── button, chip, icon-button, arrow-button        # Tombol dengan varian dan ukuran
    │   ├── page, page-header, card, panel, product-grid   # Kerangka halaman dan kartu
    │   ├── toast, toast-action, alert, notice             # Notifikasi (toast.js menyalin template x-toast)
    │   ├── order-actions, cancel-order, confirm-action    # Aksi pesanan yang dipakai daftar dan detail
    │   └── icon, product-card, status-badge, empty-state, dll.
    ├── store/                    # Beranda, katalog, detail, keranjang, checkout, bayar, pesanan, kontak, privasi, auth/, placeholder owner
    ├── errors/                   # Halaman error 403 dan 404
    └── owner/                    # Menyusul: dashboard, produk, kategori, stok, penjualan, pesanan, pembeli, pengaturan

routes/
├── web.php                       # Memuat store.php (dan owner.php saat sudah ada)
├── store.php                     # Rute publik, pembeli, dan placeholder /owner
└── owner.php                     # Menyusul: rute dashboard owner (/owner/*)

public/
└── images/                       # Foto hero, banner, produk studio, dan logo merek (brands/)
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
5. **UI lewat komponen:** Pola yang muncul lebih dari sekali (tombol, chip, field form, kartu, judul halaman) dipanggil dari `resources/views/components`, bukan disalin class-nya. Warna memakai token `@theme` di `app.css` (`text-danger`, `bg-ink-hover`, dll.), tidak menulis hex langsung di Blade. Harga ditulis dengan `@rupiah($nilai)`.
6. **Kontrak data view:** Data yang dibaca view (key array dari service seperti `$product['name']`, atau atribut Model seperti `$order->status`) adalah kontrak antara backend dan frontend. Perubahan key atau atribut wajib dikabarkan ke frontend dan diubah bersama view serta test-nya dalam PR yang sama. `php artisan test` wajib hijau sebelum merge, dengan feature test di `tests/Feature/` yang membuka tiap halaman.
