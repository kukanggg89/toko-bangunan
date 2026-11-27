# ARCHITECTURE.md: Website Toko Bahan Bangunan (Demo)

> Status: Living document (dapat disesuaikan selama pengembangan dan saat migrasi ke database MySQL/MariaDB).

## 1. Ringkasan Arsitektur

Aplikasi memakai **Laravel + Blade + Tailwind CSS** dengan pemisahan modular per domain (`Store` untuk sisi publik/pembeli dan `Owner` untuk sisi pemilik toko), lapisan `Services` untuk aturan bisnis inti, serta lapisan `Data` yang mengisolasi penyimpanan.

Pada fase demo (tanpa database MySQL), penyimpanan memakai file JSON lokal (`storage/app/demo_data.json`) melalui `app/Data/DemoStore.php`, sementara autentikasi (`Login`, `Register`, `Logout`) berjalan nyata memakai Laravel session (`SESSION_DRIVER=file`) dengan akun uji bawaan `user`/`user` (pembeli) dan `admin`/`admin` (owner). Saat masuk fase produksi, cukup mengganti `DemoStore` dengan Eloquent Model dan migrasi sesuai skema pada `docs/PRD.md` tanpa menulis ulang view Blade maupun alur controller.

## 2. Struktur Folder Modular

```text
docs/
├── PRD.md                        # Kebutuhan produk, aturan bisnis, alur, skema DB target
├── DESIGN.md                     # Arah visual, palet, tipografi, ikon, panduan foto
└── ARCHITECTURE.md               # Dokumen ini

app/
├── Data/
│   ├── DemoStore.php             # Baca/tulis JSON lokal dengan file lock, reset demo
│   └── DemoSeedData.php          # Data awal demo (akun, produk, pesanan contoh)
├── Enums/
│   ├── OrderStatus.php           # Status pesanan, label, dan transisi yang diizinkan
│   └── PaymentStatus.php         # Status bukti transfer dan labelnya
├── Services/
│   ├── AuthService.php           # Login, register, logout, user aktif
│   ├── CatalogService.php        # Produk aktif, pencarian, varian, produk terkait, zona kirim
│   ├── CartService.php           # Ringkasan, tambah, ubah jumlah, hapus item keranjang
│   ├── CheckoutService.php       # Siapkan data checkout dan cek stok
│   ├── OrderService.php          # Buat pesanan, batal, terima, pesan ulang, auto-expired
│   ├── OrderQueryService.php     # Daftar dan detail pesanan untuk halaman akun
│   ├── OrderStatusService.php    # Pindah status satu pintu & log status
│   ├── StockService.php          # Mutasi stok, anti-minus, pencatatan stock_movements
│   └── PaymentService.php        # Unggah bukti transfer
└── Http/
    ├── Middleware/
    │   ├── EnsureUserIsLoggedIn.php  # Arahkan tamu ke login
    │   └── ExpireOverdueOrders.php   # Batalkan pesanan lewat batas bayar di tiap request
    ├── Controllers/
    │   ├── Store/
    │   │   ├── HomeController.php
    │   │   ├── CatalogController.php
    │   │   ├── CartController.php
    │   │   ├── CheckoutController.php
    │   │   ├── AccountOrderController.php
    │   │   └── PageController.php
    │   ├── Owner/
    │   │   ├── DashboardController.php
    │   │   ├── ProductController.php
    │   │   ├── CategoryController.php
    │   │   ├── StockController.php
    │   │   ├── OrderController.php
    │   │   └── SettingController.php
    │   └── DemoController.php    # Switch peran Pembeli/Owner dan Reset Data Demo
    └── Requests/
        ├── Store/
        │   ├── AddToCartRequest.php
        │   ├── UpdateCartRequest.php
        │   ├── CheckoutRequest.php
        │   └── UploadPaymentRequest.php
        └── Owner/
            ├── StoreProductRequest.php
            ├── UpdateProductRequest.php
            ├── AdjustStockRequest.php
            ├── UpdateOrderStatusRequest.php
            └── UpdateSettingsRequest.php

resources/
├── css/
│   └── app.css                   # Token warna (@theme), utility judul heading-*, animasi, focus-visible
├── js/
│   ├── app.js                    # Daftarkan komponen Alpine dan jalankan fitur halaman
│   ├── components/               # Komponen Alpine (header, select, kalkulator, varian, dialog)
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
    ├── store/                    # Beranda, katalog, detail, keranjang, checkout, bayar, pesanan, kontak, privasi
    └── owner/                    # Dashboard, produk, kategori, stok, pesanan, pengaturan

routes/
├── web.php                       # Memuat store.php, owner.php, dan rute demo
├── store.php                     # Rute publik dan pembeli
└── owner.php                     # Rute dashboard owner (/owner/*)

public/
└── images/                       # Aset hero dan foto produk studio seragam
```

## 3. Aturan Modularitas & Konvensi

1. **Controller tipis:** Controller hanya menerima input tervalidasi (Form Request), memanggil Service, lalu mengembalikan view atau redirect dengan flash message. Controller tidak membaca `DemoStore` langsung.
2. **Aturan bisnis terpusat di Services:**
   - Semua perubahan stok wajib lewat `StockService` (validasi tidak boleh minus, catat `stock_movements` append-only).
   - Semua perubahan status pesanan wajib lewat `OrderStatusService` (aturan perpindahan status sesuai `docs/PRD.md` bagian 9.3, catat `order_status_logs`).
   - Cek pesanan kedaluwarsa (`payment_due_at`) berjalan lewat middleware `ExpireOverdueOrders` di setiap request toko agar stok tidak tersangkut tanpa cron.
   - Nilai status pesanan dan pembayaran memakai enum `OrderStatus` dan `PaymentStatus`, bukan string lepas.
3. **Kode bersih tanpa komentar:** Penamaan class, method, dan variabel harus jelas serta fungsi dibuat kecil dan fokus.
4. **Pemetaan rute:** Mengikuti daftar halaman pada `docs/PRD.md` bagian 10 dalam Bahasa Indonesia (`/produk`, `/keranjang`, `/checkout`, `/akun/pesanan`, `/owner/*`).
5. **UI lewat komponen:** Pola yang muncul lebih dari sekali (tombol, chip, field form, kartu, judul halaman) dipanggil dari `resources/views/components`, bukan disalin class-nya. Warna memakai token `@theme` di `app.css` (`text-danger`, `bg-ink-hover`, dll.), tidak menulis hex langsung di Blade. Harga ditulis dengan `@rupiah($nilai)`.
