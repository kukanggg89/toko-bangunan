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
│   └── DemoStore.php             # Penyimpanan JSON lokal, data dummy awal, reset demo
├── Services/
│   ├── StockService.php          # Mutasi stok, anti-minus, pencatatan stock_movements
│   ├── OrderService.php          # Pembuatan pesanan, potong stok, pembatalan, auto-expired
│   ├── OrderStatusService.php    # Validasi transisi status satu pintu & log status
│   └── PaymentService.php        # Unggah bukti, konfirmasi, dan penolakan pembayaran
└── Http/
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
│   └── app.css                   # Token tema, cursor pointer base layer, focus-visible
└── views/
    ├── layouts/
    │   ├── store.blade.php       # Layout publik & pembeli
    │   └── owner.blade.php       # Layout dashboard owner
    ├── components/
    │   ├── icon.blade.php        # Inline SVG ikon gaya Phosphor Regular
    │   ├── product-card.blade.php
    │   ├── status-badge.blade.php
    │   ├── empty-state.blade.php
    │   └── alert.blade.php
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

1. **Controller tipis:** Controller hanya menerima input tervalidasi (Form Request), memanggil Service/DemoStore, lalu mengembalikan view atau redirect dengan flash message.
2. **Aturan bisnis terpusat di Services:**
   - Semua perubahan stok wajib lewat `StockService` (validasi tidak boleh minus, catat `stock_movements` append-only).
   - Semua perubahan status pesanan wajib lewat `OrderStatusService` (aturan perpindahan status sesuai `docs/PRD.md` bagian 9.3, catat `order_status_logs`).
   - Cek pesanan kedaluwarsa (`payment_due_at`) dipanggil otomatis saat halaman terkait dibuka agar stok tidak tersangkut selama demo maupun tanpa cron.
3. **Kode bersih tanpa komentar:** Penamaan class, method, dan variabel harus jelas serta fungsi dibuat kecil dan fokus.
4. **Pemetaan rute:** Mengikuti daftar halaman pada `docs/PRD.md` bagian 10 dalam Bahasa Indonesia (`/produk`, `/keranjang`, `/checkout`, `/akun/pesanan`, `/owner/*`).
