# PRD: Website Toko Bahan Bangunan

Draft v1.2 · 27 November 2026 · Tugas kuliah website dinamis (Laravel), tim 4 orang.
Dokumen terkait: [DESIGN.md](DESIGN.md) (UI/UX, visual, aset) dan [ARCHITECTURE.md](ARCHITECTURE.md) (struktur folder, lapisan kode).

## 1. Ringkasan & Masalah

Website e-commerce untuk **satu toko bahan bangunan perorangan di satu kota**. Owner mengelola katalog, stok, dan pesanan lewat dashboard; pembeli dapat mendaftar, memesan, membayar via transfer manual, dan menerima pengiriman dari armada toko.

Masalah utama yang diselesaikan:
- Belum ada kanal penjualan online; promosi masih konvensional.
- Pencatatan stok masih manual di buku sehingga sering selisih dengan gudang.
- Pembeli baru (*butterfly buyer*) jarang kembali menjadi pelanggan tetap.

**Wawasan kunci:** Harga per satuan yang transparan, stok yang pasti, status pesanan yang jelas, dan pesan ulang yang mudah mengubah pembeli sekali datang menjadi pelanggan tetap.

## 2. Tujuan & Ukuran Keberhasilan

- **Akurasi stok:** Stok di sistem sama dengan stok di gudang dan tidak pernah minus.
- **Alur belanja mandiri:** Pembeli dapat menyelesaikan alur katalog, keranjang, checkout, bayar, sampai pesanan selesai tanpa proses manual di luar sistem.
- **Operasional owner mandiri:** Owner dapat mengelola katalog, stok, verifikasi transfer, dan pengiriman sepenuhnya dari dashboard.
- **Kriteria tugas:** Website online di hosting, aman, responsif, dan menjalankan minimal 3 sampai 4 fitur utama.

## 3. Profil Pengguna (Persona Contoh)

- **Pak Hendra (Owner, 48 th):** Mengelola toko sendiri, biasa memakai WhatsApp di HP dan sesekali laptop. Butuh kelola produk cepat, melihat pesanan baru dan stok dalam satu layar, memastikan pembayaran masuk sebelum kirim, dan UI yang tidak rumit di HP.
- **Rina (Pembeli Baru / Renovasi Rumah, 34 th):** Karyawan, mayoritas mengakses lewat HP. Butuh spesifikasi dan satuan bahan yang jelas (kg/sak, m2/dus), kepastian stok, total harga + ongkir sebelum bayar, status kirim transparan, dan pesan ulang cepat dari riwayat pesanan.

## 4. Ruang Lingkup

- **Termasuk:** Satu toko, satu kota, dua peran (`owner` dari seeder, `buyer` lewat register), dashboard owner, halaman Akun Saya ringan untuk pembeli (bukan dashboard), katalog, stok, keranjang, checkout, simulasi transfer manual, dan simulasi pengiriman armada toko per zona.
- **Tidak termasuk (versi ini):** Marketplace multi-toko, payment gateway nyata, API ekspedisi/peta, aplikasi mobile native, cakupan luar kota, harga grosir, voucher/promo, verifikasi email/2FA, refund otomatis, chat internal, dan notifikasi WA/email.

## 5. Aturan Bisnis Inti

### 5.1 Stok & Anti-Konflik
- Batas bayar bawaan **24 jam** (dapat diubah owner di pengaturan toko). Pembatalan otomatis dijalankan Laravel scheduler (cron), dengan pemeriksaan cadangan di setiap request.
- Pengurangan dan pengembalian stok wajib dalam satu transaksi database dengan `lockForUpdate` pada baris varian agar tidak oversell. Tombol Buat Pesanan dinonaktifkan setelah diklik dan server menolak kiriman ganda.
- Stok divalidasi ulang saat checkout; jika tidak cukup, pesanan tidak dibuat dan sistem menampilkan produk serta sisa stoknya.
- Setiap perubahan stok dicatat append-only (tidak dapat diubah/dihapus) di `stock_movements`. Koreksi manual owner wajib menyertakan alasan dan tidak boleh membuat stok minus.

### 5.2 Satuan & Katalog
- Katalog dan detail produk terbuka publik tanpa login; login wajib saat menambah ke keranjang lalu kembali ke produk tersebut. Setelah login, pembeli masuk ke katalog dan owner ke dashboard.
- Satu produk punya satu atau lebih varian. Varian dibedakan oleh merek dan ukuran, dan masing-masing punya satuan (`sak`, `batang`, `lembar`, `kg`, `dus`, `kaleng`, `karung`, `rit`), harga, serta stok sendiri. Barang tanpa merek memakai merek "Tanpa Merek".
- Harga selalu per satu satuan (contoh: `Rp 65.000 / sak`) dalam bilangan bulat rupiah. Jumlah pesanan selalu bilangan bulat.
- Produk dan varian tidak dihapus, cukup dinonaktifkan (`is_active`). Riwayat pesanan tetap utuh karena memakai salinan data saat checkout (lihat bagian 9).

### 5.3 Pembayaran (Simulasi Transfer Manual)
- Metode tunggal: transfer ke rekening toko (diatur owner di pengaturan toko).
- Pembeli mengunggah bukti transfer; owner mengonfirmasi atau menolak dengan alasan.
- Jika ditolak dan batas bayar belum lewat, pembeli dapat mengunggah ulang. Unggahan setelah pesanan batal ditolak otomatis oleh sistem.
- Nominal harus sesuai total pesanan; selisih dan refund (jika batal setelah dikonfirmasi) ditangani manual oleh owner di luar sistem.

### 5.4 Pengiriman (Simulasi Armada Toko)
- Pengiriman hanya dalam zona wilayah aktif di satu kota; alamat di luar zona tidak dapat checkout.
- Ongkir dan estimasi hari kirim ditetapkan owner per zona di pengaturan toko.
- Owner memperbarui status menjadi `shipped` beserta estimasi tiba. Pembeli menekan **Pesanan Diterima** untuk menyelesaikan; jika pembeli lupa, owner dapat menandai `completed`.

### 5.5 Status Pesanan & Transisi

| Status | Label UI | Diubah oleh | Dampak stok | Aturan transisi |
| --- | --- | --- | --- | --- |
| `awaiting_payment` | Menunggu Pembayaran | Sistem (checkout) | Berkurang | Awal pesanan; pembeli bisa batal di status ini |
| `awaiting_confirmation` | Menunggu Konfirmasi | Pembeli (unggah bukti) | Tetap | Jika bukti ditolak -> kembali ke `awaiting_payment` |
| `processing` | Diproses | Owner (konfirmasi) | Tetap | Owner masih bisa batal sebelum dikirim (wajib alasan) |
| `shipped` | Dikirim | Owner | Tetap | Tidak dapat mundur atau dibatalkan |
| `completed` | Selesai | Pembeli atau owner | Tetap | Final; membuka hak tulis ulasan (1 per produk/pesanan) |
| `cancelled` | Dibatalkan | Pembeli, owner, atau sistem | Kembali otomatis | Final; pelaku dan alasan tercatat |

Setiap perubahan status dicatat di `order_status_logs`. Kode status di database memakai bahasa Inggris; tampilan memakai label UI.

## 6. User Story & Prioritas Fitur

### 6.1 Wajib MVP (8 Fitur)

| No | Fitur | Ringkasan kebutuhan | User story utama |
| --- | --- | --- | --- |
| 1 | Akun & login berperan | Register pembeli, login, logout; akun owner dari seeder; batasan akses per peran. | Pembeli daftar/login dengan email & password untuk memesan. |
| 2 | Katalog produk publik | Daftar produk, cari nama, filter kategori, detail (deskripsi, varian, satuan, harga, stok). | Pembeli menilai toko dan mencari bahan tanpa harus login dulu. |
| 3 | Kelola produk & stok (owner) | CRUD produk, varian, dan kategori; nonaktifkan produk atau varian; barang masuk dan koreksi stok beralasan. | Owner menjaga katalog dan stok akurat sesuai gudang. |
| 4 | Keranjang & checkout | Validasi stok, pilih/isi alamat & zona, hitung ongkir otomatis, potong stok saat buat pesanan. | Pembeli melihat total termasuk ongkir sebelum membayar. |
| 5 | Pembayaran transfer manual | Instruksi bayar (nominal, rekening, batas waktu), unggah bukti, konfirmasi/tolak owner. | Pembeli unggah bukti; owner verifikasi sebelum kirim. |
| 6 | Pengiriman & status pesanan | Owner update `processing`/`shipped` + estimasi tiba; pembeli pantau, tandai diterima, lihat riwayat. | Transparansi status agar pembeli percaya dan pesan ulang. |
| 7 | Pembatalan & balik stok | Pembeli batal sebelum bayar, sistem batal otomatis saat expired, owner batal beralasan, stok balik. | Stok tidak tersangkut di pesanan yang batal/mati. |
| 8 | Dashboard owner | Ringkasan pesanan baru, tunggu konfirmasi, diproses, penjualan bulan ini, filter & proses pesanan. | Owner langsung tahu pesanan mana yang perlu ditangani. |

### 6.2 Bagus Kalau Ada (Pasca-MVP)
- Tampilan riwayat stok per produk & peringatan stok menipis (stok varian <= `min_stock`).
- Ulasan & rating produk.
- Kalkulator kebutuhan material (pembeda nilai keunikan; versi awal sudah ada di beranda).
- Lupa password lewat email, opsi ambil di toko, ubah profil & multi-alamat tersimpan, laporan penjualan sederhana, notifikasi status dalam web.

## 7. Alur Pengguna Singkat

- **Pembeli:** Beranda -> Katalog (cari/filter) -> Detail Produk -> Tambah ke Keranjang (redirect login jika tamu) -> Keranjang (cek stok) -> Checkout (alamat + zona + ongkir) -> Buat Pesanan (stok terpotong) -> Instruksi Bayar & Unggah Bukti -> Pantau di Pesanan Saya -> Tekan Pesanan Diterima -> Pesan ulang dari riwayat.
- **Owner:** Login -> Dashboard -> Pengaturan Toko awal (rekening, batas bayar, zona & ongkir) -> Kelola Kategori & Produk -> Cek Pesanan Baru & Bukti Transfer -> Konfirmasi/Tolak -> Ubah `shipped` + estimasi tiba -> Tandai `completed` (jika perlu) -> Kelola barang masuk & koreksi stok.

## 8. Daftar Halaman & Rute (21 Halaman)

Halaman error (403, 404, 419, 500) tampil ramah tanpa detail teknis.

### Publik & Tamu (7)
- `/` : Beranda (hero dengan angka toko, marquee merek, produk pilihan dengan filter kategori, kalkulator material, alasan memilih toko, banner penutup)
- `/produk` : Katalog (grid produk, pencarian, filter kategori, paginasi)
- `/produk/{slug}` : Detail Produk (foto, deskripsi, pilihan varian, satuan, harga, stok, jumlah, Tambah ke Keranjang)
- `/kontak` : Kontak & Tentang Toko (alamat, jam buka, kontak, daftar zona & ongkir, aturan pembatalan)
- `/privasi` : Kebijakan Privasi (data yang disimpan, tujuan, akses, penghapusan/anonimisasi akun)
- `/register` : Pendaftaran pembeli (nama, email, telepon, password, konfirmasi)
- `/login` : Login pembeli dan owner

### Pembeli (6)
- `/keranjang` : Daftar item, peringatan stok, total sementara, tombol Checkout
- `/checkout` : Alamat & zona, catatan pesanan, ringkasan subtotal + ongkir + total, Buat Pesanan
- `/pesanan/{nomor}/bayar` : Instruksi bayar, rekening, hitung mundur batas bayar, unggah bukti
- `/akun/pesanan` : Daftar pesanan dengan filter status
- `/akun/pesanan/{nomor}` : Detail pesanan, jejak status, bukti bayar, estimasi tiba, tombol Batalkan / Pesanan Diterima
- `/akun/profil` : Profil & alamat tersimpan *(bagus kalau ada)*

### Owner (8)
- `/owner` : Dashboard ringkasan pesanan dan penjualan bulan ini
- `/owner/produk` : Daftar produk, pencarian, status aktif
- `/owner/produk/buat` & `/owner/produk/{id}/ubah` : Form tambah/ubah produk beserta varian (merek, ukuran, satuan, harga)
- `/owner/kategori` : Kelola kategori (hapus hanya jika kosong)
- `/owner/stok` : Form barang masuk dan penyesuaian stok (penyesuaian wajib alasan)
- `/owner/pesanan` : Daftar pesanan dengan filter status, tanggal, dan pencarian
- `/owner/pesanan/{nomor}` : Detail pesanan, cek bukti bayar, konfirmasi/tolak, update kirim, batal beralasan, log status
- `/owner/pengaturan` : Identitas toko, rekening, batas bayar, kelola zona & ongkir

## 9. Rancangan Database Target (MariaDB, InnoDB, utf8mb4_unicode_ci)

Diagram lengkap ada di [ERD.drawio](ERD.drawio) (ERD Chen) dan [PDM.drawio](PDM.drawio) (PDM dengan tipe, constraint, dan index). Buka dengan draw.io. Skema MVP terdiri dari 17 tabel dan sudah dinormalisasi sampai BCNF.

- Semua `id` dan FK bertipe `BIGINT UNSIGNED`.
- Collation `utf8mb4_unicode_ci` membuat unique `users.email` tidak peka huruf besar-kecil, jadi `Rina@mail.com` dan `rina@mail.com` dianggap sama.
- Semua tabel punya `created_at` dan `updated_at`, kecuali `order_status_logs` dan `stock_movements` (hanya `created_at`). Sifat append-only keduanya dikunci trigger `BEFORE UPDATE` dan `BEFORE DELETE`, jadi riwayat tidak bisa diubah walau lewat query langsung.
- Tabel bawaan Laravel (`password_reset_tokens`, `sessions`, `cache`, `jobs`, `failed_jobs`, `migrations`) dipakai sesuai standar dan tidak digambar.
- FK dari data transaksi ke data master memakai `restrict`, jadi data master yang sudah dipakai pesanan tidak bisa terhapus.

**Nilai turunan dihitung, tidak disimpan:**
- Stok varian = `SUM(stock_movements.quantity)`.
- Status pesanan saat ini = `status` pada baris `order_status_logs` dengan `id` terbesar. Checkout menulis log pertama (`awaiting_payment`) dalam transaksi yang sama.
- Subtotal = `SUM(order_items.price * quantity)`, total = subtotal + `orders.shipping_fee`.

**Salinan (snapshot)** di `orders` (penerima, alamat, nama zona, ongkir, batas bayar) dan `order_items` (nama produk, label varian, satuan, harga) sengaja disimpan agar pesanan lama tetap menampilkan data saat transaksi, walau data master atau pengaturan toko berubah. Ini bukan redundansi.

**Enum:**
- `user_role`: `owner`, `buyer`
- `order_status`: `awaiting_payment`, `awaiting_confirmation`, `processing`, `shipped`, `completed`, `cancelled`
- `payment_status`: `pending`, `confirmed`, `rejected`
- `stock_movement_type`: `stock_in`, `adjustment`, `order`, `cancellation`

**Relasi utama:** `users` 1:N (`addresses`, `orders`) · `shipping_zones` 1:N `addresses` · `categories` 1:N `products` · `products` 1:N (`product_images`, `product_variants`) · `brands` dan `units` 1:N `product_variants` · `product_variants` 1:N `stock_movements` · `orders` 1:N (`payments`, `order_status_logs`, `stock_movements`) · `orders` 1:1 `shipments` · `users` M:N `product_variants` lewat `cart_items` · `orders` M:N `product_variants` lewat `order_items` · `users` 1:N (`payments.verified_by`, `order_status_logs.changed_by`, `stock_movements.user_id`) sebagai pelaku.

| Tabel | Kolom utama & constraint |
| --- | --- |
| `users` | `id`, `name(100)`, `email(150, unique)`, `phone(20)`, `password(255)`, `role user_role default 'buyer' idx`, `is_active bool default true`, `remember_token(100, null)` |
| `shipping_zones` | `id`, `name(100, unique)`, `fee uint`, `estimated_days utinyint default 1`, `is_active bool default true` |
| `addresses` | `id`, `user_id FK cascade idx`, `shipping_zone_id FK restrict`, `label(50)`, `recipient_name(100)`, `phone(20)`, `street text`, `postal_code(10, null)`, `notes(255, null)`, `is_default bool default false` · satu alamat utama per user lewat kolom generated `default_flag` + unique(`user_id`, `default_flag`) |
| `categories` | `id`, `name(100, unique)`, `slug(120, unique)` |
| `brands` | `id`, `name(100, unique)` · baris "Tanpa Merek" dari seeder, dikunci dari edit dan hapus |
| `units` | `id`, `name(20, unique)` |
| `products` | `id`, `category_id FK restrict idx`, `name(150) idx`, `slug(170, unique)`, `description text null`, `is_active bool default true idx` |
| `product_images` | `id`, `product_id FK cascade`, `path(255)`, `sort_order utinyint default 0` · unique(`product_id`, `sort_order`) |
| `product_variants` | `id`, `product_id FK restrict`, `brand_id FK restrict`, `unit_id FK restrict`, `size(50) default ''`, `price uint`, `min_stock uint default 0`, `is_active bool default true idx` · unique(`product_id`, `brand_id`, `size`) |
| `cart_items` | `id`, `user_id FK cascade`, `product_variant_id FK cascade`, `quantity uint` · unique(`user_id`, `product_variant_id`) |
| `orders` | `id`, `order_number(30, unique, ex: TB-20261120-0001)`, `user_id FK restrict idx`, salinan (`recipient_name(100)`, `recipient_phone(20)`, `shipping_address text`, `shipping_zone_name(100)`, `shipping_fee uint`, `payment_due_at datetime idx`), `note(255, null)` |
| `order_items` | `id`, `order_id FK restrict`, `product_variant_id FK restrict`, salinan (`product_name(150)`, `variant_label(100, null)`, `unit(20)`, `price uint`), `quantity uint` · unique(`order_id`, `product_variant_id`) |
| `payments` | `id`, `order_id FK restrict idx`, `proof_path(255, privat)`, `sender_name(100, null)`, `status payment_status default 'pending'`, `owner_note(255, null)`, `verified_by FK users null`, `verified_at datetime null` · satu pembayaran aktif per pesanan lewat kolom generated `active_flag` + unique(`order_id`, `active_flag`) |
| `shipments` | `id`, `order_id FK restrict unique`, `driver_name(100, null)`, `vehicle_note(100, null)`, `estimated_arrival date null`, `notes(255, null)` |
| `order_status_logs` | `id`, `order_id FK restrict idx`, `status order_status`, `changed_by FK users null (null = sistem)`, `note(255, null)`, `created_at` |
| `stock_movements` | `id`, `product_variant_id FK restrict`, `order_id FK null`, `user_id FK null`, `type stock_movement_type`, `quantity int (positif masuk, negatif keluar)`, `note(255, null)`, `created_at` · idx(`product_variant_id`, `created_at`) · unique(`order_id`, `product_variant_id`, `type`) |
| `store_settings` | `id`, `name(50, unique)`, `value text` (`store_name`, `store_phone`, `store_address`, `opening_hours`, `bank_name`, `bank_account_number`, `bank_account_holder`, `payment_deadline_hours`) |

CHECK constraint: harga dan jumlah selalu lebih dari 0 (`product_variants.price`, `cart_items.quantity`, `order_items.price`, `order_items.quantity`), `shipping_zones.estimated_days >= 1`, serta aturan status dan pelaku di `payments` dan `stock_movements`. Rinciannya ada di PDM. Batasan yang butuh data peran (misalnya `verified_by` harus owner) dijaga di aplikasi lewat middleware dan policy.

Tabel `reviews` (ulasan) masuk pasca-MVP dan belum termasuk skema ini.

## 10. Keamanan, Privasi, & Operasional

- **Keamanan:** Hash password Laravel, CSRF, escape Blade (anti XSS), query berparameter (anti SQLi), `$fillable` ketat tanpa input `role`, middleware peran owner, policy kepemilikan pesanan (cegah IDOR lewat nomor pesanan).
- **Unggahan & Privasi Bukti:** Foto produk di storage publik (`storage:link`); bukti transfer di storage privat yang hanya bisa diunduh lewat rute terotorisasi (pemilik pesanan atau owner). Validasi isi berkas JPG/PNG/WebP maks 2 MB, nama acak, tolak SVG/eksekusi.
- **Sesi & Anti-Brute-Force:** Rate limiting login/register, pesan gagal generik, regenerasi sesi pasca-login, cookie `HttpOnly`, `Secure`, `SameSite`. Password owner awal dari `.env` lalu segera diganti. Production wajib `APP_DEBUG=false`, HTTPS aktif, `.env` di luar `public`.
- **Privasi Data:** Hanya kumpulkan nama, email, telepon, alamat kirim, serta bukti transfer dan nama pengirimnya. Nama di ulasan disamarkan (contoh: `Rina S.`). Penghapusan akun menganonimkan data pribadi sementara catatan pesanan tetap disimpan untuk pembukuan. Log tidak mencatat password, token, atau bukti transfer.
- **Hosting (budget Rp100.000-Rp150.000):** Pastikan PHP >= 8.3 (untuk Laravel 13), MariaDB, SSH/Composer, document root ke `public`, cron `php artisan schedule:run` per menit, serta backup DB rutin di lokasi privat.

## 11. Rencana Tim (4 Orang) & Kriteria Penilaian

- **Target konsul Senin:** Fitur wajib 1 sampai 4 berjalan + early deploy hosting.
- **Pasca-Senin:** Fitur wajib 5 sampai 8 -> pengujian alur, keamanan, responsif -> fitur bagus kalau ada (bagian 6.2).
- **Pembagian peran:**
  1. **Fondasi & Keamanan:** Setup Laravel, migrasi/seeder, auth, middleware/policy, deploy hosting.
  2. **Sisi Owner:** CRUD produk, varian, dan kategori, barang masuk & penyesuaian stok, pengaturan toko, dashboard owner.
  3. **Sisi Pembeli:** Katalog, pencarian, detail produk, keranjang, checkout, Akun Saya.
  4. **Pesanan & Tampilan:** Service status/bayar/kirim/batal otomatis, konsistensi UI responsif.
- **Pemetaan bobot nilai:** Hosting online (1), Keamanan data (0,4), Responsif (0,4), Keunikan fitur (0,4), Fungsionalitas & interaktivitas (0,3), Kerapian kode (0,25), Desain & tampilan (0,25).

## 12. Pertanyaan Terbuka Tim

1. Apakah dosen menerima simulasi pembayaran dan pengiriman tanpa gateway/ekspedisi nyata? (Konfirmasi Senin).
2. Siapa yang menyiapkan daftar zona wilayah dan ongkir awal dari owner?
3. Apakah paket hosting pilihan mendukung PHP >= 8.3 dan cron job?
4. Apakah toko punya nama, logo, atau warna identitas resmi untuk mengganti data demo?
