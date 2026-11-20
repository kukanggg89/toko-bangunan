# PRD: Website Toko Bahan Bangunan

Draft v1.1 · 20 November 2026 · Tugas kuliah website dinamis (Laravel), tim 4 orang.
Dokumen terkait: [DESIGN.md](DESIGN.md) (UI/UX, visual, aset) dan [ARCHITECTURE.md](ARCHITECTURE.md) (struktur folder, lapisan kode).

## 1. Ringkasan & Masalah

Website e-commerce untuk **satu toko bahan bangunan perorangan di satu kota**. Owner mengelola katalog, stok, dan pesanan lewat dashboard; pembeli dapat mendaftar, memesan, membayar via transfer manual, dan menerima pengiriman dari armada toko.

Masalah utama yang diselesaikan:
- Belum ada kanal penjualan online; promosi masih konvensional.
- Pencatatan stok masih manual di buku sehingga sering selisih dengan gudang.
- Pembeli baru (*butterfly buyer*) jarang kembali menjadi pelanggan tetap.

**Wawasan kunci:** Transparansi harga per satuan, kepastian stok, status pesanan yang jelas, dan kemudahan pesan ulang adalah kunci mengubah pembeli sekali datang menjadi pelanggan loyal.

## 2. Tujuan & Ukuran Keberhasilan

- **Akurasi stok:** Setiap mutasi stok tercatat permanen di riwayat stok dan stok tidak pernah minus.
- **Alur belanja mandiri:** Pembeli dapat menyelesaikan alur katalog, keranjang, checkout, bayar, sampai pesanan selesai tanpa proses manual di luar sistem.
- **Operasional owner mandiri:** Owner dapat mengelola katalog, koreksi stok, verifikasi transfer, dan pengiriman sepenuhnya dari dashboard.
- **Kriteria tugas:** Website online di hosting, aman, responsif, dan menjalankan minimal 3 sampai 4 fitur utama.

## 3. Profil Pengguna (Persona Contoh)

- **Pak Hendra (Owner, 48 th):** Mengelola toko sendiri, biasa memakai WhatsApp di HP dan sesekali laptop. Butuh kelola produk cepat, melihat pesanan baru dan stok dalam satu layar, memastikan pembayaran masuk sebelum kirim, dan UI yang tidak rumit di HP.
- **Rina (Pembeli Baru / Renovasi Rumah, 34 th):** Karyawan, mayoritas mengakses lewat HP. Butuh spesifikasi dan satuan bahan yang jelas (kg/sak, m2/dus), kepastian stok, total harga + ongkir sebelum bayar, status kirim transparan, dan pesan ulang cepat dari riwayat pesanan.

## 4. Ruang Lingkup

- **Termasuk:** Satu toko, satu kota, dua peran (`owner` dari seeder, `buyer` lewat register), dashboard owner, halaman Akun Saya ringan untuk pembeli (bukan dashboard), katalog, stok, keranjang, checkout, simulasi transfer manual, dan simulasi pengiriman armada toko per zona.
- **Tidak termasuk (versi ini):** Marketplace multi-toko, payment gateway nyata, API ekspedisi/peta, aplikasi mobile native, cakupan luar kota, varian produk, harga grosir, voucher/promo, verifikasi email/2FA, refund otomatis, chat internal, dan notifikasi WA/email.

## 5. Aturan Bisnis Inti

### 5.1 Stok & Anti-Konflik
- Stok langsung berkurang saat pesanan dibuat (checkout), bukan saat dibayar.
- Stok kembali otomatis jika pesanan menjadi `dibatalkan` (oleh pembeli, owner, atau sistem karena kedaluwarsa).
- Batas bayar bawaan **24 jam** (dapat diubah owner di pengaturan toko). Pembatalan otomatis dijalankan Laravel scheduler (cron) dengan pemeriksaan cadangan saat halaman terkait dibuka.
- Pengurangan dan pengembalian stok wajib dalam satu transaksi database dengan `lockForUpdate`. Tombol Buat Pesanan dinonaktifkan setelah diklik dan server menolak kiriman ganda.
- Stok divalidasi ulang saat checkout; jika tidak cukup, pesanan dibatalkan sebelum dibuat dan sistem menampilkan produk serta sisa stoknya.
- Setiap perubahan stok dicatat append-only (tidak dapat diubah/dihapus) di `stock_movements`. Koreksi manual owner wajib menyertakan alasan dan tidak boleh membuat stok minus.

### 5.2 Satuan & Katalog
- Katalog dan detail produk terbuka publik tanpa login; login wajib saat menambah ke keranjang lalu kembali ke produk tersebut. Setelah login, pembeli masuk ke katalog dan owner ke dashboard.
- Setiap produk punya satu satuan paten (`sak`, `batang`, `lembar`, `kg`, `dus`, `kaleng`, `karung`, `rit`). Satuan terkunci setelah produk pernah dipesan.
- Harga selalu per satu satuan (contoh: `Rp 65.000 / sak`) dalam bilangan bulat rupiah. Jumlah pesanan selalu bilangan bulat.
- Tanpa varian produk: beda ukuran atau merek dibuat sebagai produk terpisah.
- Produk memakai soft delete dan item pesanan menyalin nama, satuan, serta harga saat checkout agar riwayat pesanan tetap utuh.

### 5.3 Pembayaran (Simulasi Transfer Manual)
- Metode tunggal: transfer ke rekening toko (diatur owner di pengaturan toko).
- Pembeli mengunggah bukti transfer; owner mengonfirmasi atau menolak dengan alasan.
- Jika ditolak dan batas bayar belum lewat, pembeli dapat mengunggah ulang. Unggahan setelah pesanan batal ditolak otomatis oleh sistem.
- Nominal harus sesuai total pesanan; selisih dan refund (jika batal setelah dikonfirmasi) ditangani manual oleh owner di luar sistem dengan alasan pembatalan tercatat.

### 5.4 Pengiriman (Simulasi Armada Toko)
- Pengiriman hanya dalam zona wilayah aktif di satu kota; alamat di luar zona tidak dapat checkout.
- Ongkir dan estimasi hari kirim ditetapkan owner per zona di pengaturan toko.
- Owner memperbarui status menjadi `dikirim` beserta estimasi tiba. Pembeli menekan **Pesanan Diterima** untuk menyelesaikan; jika pembeli lupa, owner dapat menandai `selesai`.

### 5.5 Status Pesanan & Transisi

| Status | Diubah oleh | Dampak stok | Aturan transisi |
| --- | --- | --- | --- |
| `menunggu_pembayaran` | Sistem (checkout) | Berkurang | Awal pesanan; pembeli bisa batal di status ini |
| `menunggu_konfirmasi` | Pembeli (unggah bukti) | Tetap | Jika bukti ditolak -> kembali ke `menunggu_pembayaran` |
| `diproses` | Owner (konfirmasi) | Tetap | Owner masih bisa batal sebelum dikirim (wajib alasan) |
| `dikirim` | Owner | Tetap | Tidak dapat mundur atau dibatalkan |
| `selesai` | Pembeli atau owner | Tetap | Final; membuka hak tulis ulasan (1 per produk/pesanan) |
| `dibatalkan` | Pembeli, owner, atau sistem | Kembali otomatis | Final; pelaku dan alasan tercatat |

Setiap perubahan status dicatat di `order_status_logs`.

## 6. User Story & Prioritas Fitur

### 6.1 Wajib MVP (8 Fitur)

| No | Fitur | Ringkasan kebutuhan | User story utama |
| --- | --- | --- | --- |
| 1 | Akun & login berperan | Register pembeli, login, logout; akun owner dari seeder; batasan akses per peran. | Pembeli daftar/login dengan email & password untuk memesan. |
| 2 | Katalog produk publik | Daftar produk, cari nama, filter kategori, detail (spesifikasi, satuan, harga, stok). | Pembeli menilai toko dan mencari bahan tanpa harus login dulu. |
| 3 | Kelola produk & stok (owner) | CRUD produk & kategori, tetapkan satuan, nonaktifkan produk, koreksi stok beralasan. | Owner menjaga katalog dan stok akurat sesuai gudang. |
| 4 | Keranjang & checkout | Validasi stok, pilih/isi alamat & zona, hitung ongkir otomatis, potong stok saat buat pesanan. | Pembeli melihat total termasuk ongkir sebelum membayar. |
| 5 | Pembayaran transfer manual | Instruksi bayar (nominal, rekening, batas waktu), unggah bukti, konfirmasi/tolak owner. | Pembeli unggah bukti; owner verifikasi sebelum kirim. |
| 6 | Pengiriman & status pesanan | Owner update `diproses`/`dikirim` + estimasi tiba; pembeli pantau, tandai diterima, lihat riwayat. | Transparansi status agar pembeli percaya dan pesan ulang. |
| 7 | Pembatalan & balik stok | Pembeli batal sebelum bayar, sistem batal otomatis saat expired, owner batal beralasan, stok balik. | Stok tidak tersangkut di pesanan yang batal/mati. |
| 8 | Dashboard owner | Ringkasan pesanan baru, tunggu konfirmasi, diproses, penjualan bulan ini, filter & proses pesanan. | Owner langsung tahu pesanan mana yang perlu ditangani. |

### 6.2 Bagus Kalau Ada (Pasca-MVP)
- Tampilan riwayat stok per produk & peringatan stok menipis (`stock <= min_stock`).
- Ulasan & rating produk (khusus pesanan `selesai`, nama disamarkan).
- Kalkulator kebutuhan material (pembeda nilai keunikan).
- Lupa password lewat email, opsi ambil di toko, ubah profil & multi-alamat tersimpan, laporan penjualan sederhana, notifikasi status dalam web.

## 7. Alur Pengguna Singkat

- **Pembeli:** Beranda -> Katalog (cari/filter) -> Detail Produk -> Tambah ke Keranjang (redirect login jika tamu) -> Keranjang (cek stok) -> Checkout (alamat + zona + ongkir) -> Buat Pesanan (stok terpotong) -> Instruksi Bayar & Unggah Bukti -> Pantau di Pesanan Saya -> Tekan Pesanan Diterima -> Pesan ulang dari riwayat.
- **Owner:** Login -> Dashboard -> Pengaturan Toko awal (rekening, batas bayar, zona & ongkir) -> Kelola Kategori & Produk -> Cek Pesanan Baru & Bukti Transfer -> Konfirmasi/Tolak -> Ubah `dikirim` + estimasi tiba -> Tandai `selesai` (jika perlu) -> Kelola barang masuk & koreksi stok.

## 8. Daftar Halaman & Rute (21 Halaman)

Halaman error (403, 404, 419, 500) tampil ramah tanpa detail teknis.

### Publik & Tamu (7)
- `/` : Beranda (banner, kategori, produk terbaru, cara pesan, ringkasan zona, kontak singkat)
- `/produk` : Katalog (grid produk, pencarian, filter kategori, paginasi)
- `/produk/{slug}` : Detail Produk (foto, deskripsi, spesifikasi, satuan, harga, stok, jumlah, Tambah ke Keranjang)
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
- `/owner` : Dashboard ringkasan pesanan, penjualan bulan ini, peringatan stok menipis
- `/owner/produk` : Daftar produk, pencarian, status aktif
- `/owner/produk/buat` & `/owner/produk/{id}/ubah` : Form tambah/ubah produk
- `/owner/kategori` : Kelola kategori (hapus hanya jika kosong)
- `/owner/stok` : Form penyesuaian stok (wajib alasan) & riwayat stok
- `/owner/pesanan` : Daftar pesanan dengan filter status, tanggal, dan pencarian
- `/owner/pesanan/{nomor}` : Detail pesanan, cek bukti bayar, konfirmasi/tolak, update kirim, batal beralasan, log status
- `/owner/pengaturan` : Identitas toko, rekening, batas bayar, kelola zona & ongkir

## 9. Rancangan Database Target (MySQL / MariaDB, InnoDB, utf8mb4)

Semua harga integer rupiah; semua tabel memiliki `created_at` dan `updated_at` kecuali `order_status_logs` dan `stock_movements` (hanya `created_at`). Tabel bawaan Laravel (`password_reset_tokens`, `sessions`, `cache`, `jobs`, `failed_jobs`, `migrations`) dipakai sesuai standar.

**Relasi utama:** `users` 1:N (`addresses`, `cart_items`, `orders`, `reviews`) · `shipping_zones` 1:N `addresses` · `categories` 1:N `products` · `products` 1:N (`product_images`, `cart_items`, `order_items`, `stock_movements`, `reviews`) · `orders` 1:N (`order_items`, `payments`, `order_status_logs`, `stock_movements`) · `orders` 1:1 `shipments`.

| Tabel | Kolom utama & constraint |
| --- | --- |
| `users` | `id`, `name(100)`, `email(150, unique)`, `phone(20)`, `password(255)`, `role enum('owner','buyer') default 'buyer' idx`, `is_active bool default true`, `email_verified_at null`, `remember_token` |
| `shipping_zones` | `id`, `name(100, unique)`, `fee uint`, `estimated_days utinyint default 1`, `is_active bool default true` |
| `addresses` | `id`, `user_id FK cascade idx`, `shipping_zone_id FK restrict`, `label(50)`, `recipient_name(100)`, `phone(20)`, `street text`, `postal_code(10, null)`, `notes(255, null)`, `is_default bool default false` |
| `categories` | `id`, `name(100, unique)`, `slug(120, unique)` |
| `products` | `id`, `category_id FK restrict idx`, `name(150) idx`, `slug(170, unique)`, `description text`, `specifications json null`, `unit(20)`, `price uint`, `stock uint default 0`, `min_stock uint default 0`, `is_active bool default true idx`, `deleted_at null` |
| `product_images` | `id`, `product_id FK cascade idx`, `path(255)`, `is_primary bool default false`, `sort_order utinyint default 0` |
| `cart_items` | `id`, `user_id FK cascade`, `product_id FK cascade`, `quantity uint` · unique(`user_id`, `product_id`) |
| `orders` | `id`, `order_number(30, unique, ex: TB-20261120-0001)`, `user_id FK restrict idx`, `status enum idx`, salinan (`recipient_name`, `recipient_phone`, `shipping_address`, `shipping_zone_name`), `subtotal uint`, `shipping_fee uint`, `total uint`, `note(255, null)`, `payment_due_at datetime idx`, `cancelled_by enum('buyer','owner','system') null`, `cancel_reason(255, null)`, `cancelled_at null`, `completed_at null` |
| `order_items` | `id`, `order_id FK cascade idx`, `product_id FK restrict`, salinan (`product_name(150)`, `unit(20)`, `price uint`), `quantity uint`, `subtotal uint` |
| `payments` | `id`, `order_id FK cascade idx`, `amount uint`, `method(30) default 'transfer_manual'`, `proof_path(255, privat)`, `sender_name(100, null)`, `status enum('menunggu','dikonfirmasi','ditolak') default 'menunggu'`, `owner_note(255, null)`, `verified_by FK users null`, `verified_at null` |
| `shipments` | `id`, `order_id FK cascade unique`, `status enum('disiapkan','dikirim','diterima') default 'disiapkan'`, `driver_name(100, null)`, `vehicle_note(100, null)`, `estimated_arrival date null`, `shipped_at null`, `delivered_at null`, `notes(255, null)` |
| `order_status_logs` | `id`, `order_id FK cascade idx`, `from_status(30, null)`, `to_status(30)`, `changed_by FK users null`, `note(255, null)`, `created_at` |
| `stock_movements` | `id`, `product_id FK restrict`, `order_id FK orders null`, `user_id FK users null`, `type enum('barang_masuk','koreksi','pesanan','pembatalan')`, `quantity int`, `stock_before uint`, `stock_after uint`, `note(255, null)`, `created_at` · idx(`product_id`, `created_at`) |
| `reviews` | `id`, `product_id FK cascade`, `user_id FK cascade`, `order_id FK cascade`, `rating utinyint(1-5)`, `comment text null` · unique(`order_id`, `product_id`) |
| `store_settings` | `id`, `key(50, unique)`, `value text` (`store_name`, `store_phone`, `store_address`, `opening_hours`, `bank_name`, `bank_account_number`, `bank_account_holder`, `payment_deadline_hours`) |

## 10. Keamanan, Privasi, & Operasional

- **Keamanan:** Hash password Laravel, CSRF, escape Blade (anti XSS), query berparameter (anti SQLi), `$fillable` ketat tanpa input `role`, middleware peran owner, policy kepemilikan pesanan (cegah IDOR lewat nomor pesanan).
- **Unggahan & Privasi Bukti:** Foto produk di storage publik (`storage:link`); bukti transfer di storage privat yang hanya bisa diunduh lewat rute terotorisasi (pemilik pesanan atau owner). Validasi isi berkas JPG/PNG/WebP maks 2 MB, nama acak, tolak SVG/eksekusi.
- **Sesi & Anti-Brute-Force:** Rate limiting login/register, pesan gagal generik, regenerasi sesi pasca-login, cookie `HttpOnly`, `Secure`, `SameSite`. Password owner awal dari `.env` lalu segera diganti. Production wajib `APP_DEBUG=false`, HTTPS aktif, `.env` di luar `public`.
- **Privasi Data:** Hanya kumpulkan nama, email, telepon, dan alamat kirim. Nama di ulasan disamarkan (contoh: `Rina S.`). Penghapusan akun menganonimkan data pribadi sementara catatan pesanan tetap disimpan untuk pembukuan. Log tidak mencatat password, token, atau bukti transfer.
- **Hosting (budget Rp100.000-Rp150.000):** Pastikan PHP >= 8.3 (untuk Laravel 13), MySQL/MariaDB, SSH/Composer, document root ke `public`, cron `php artisan schedule:run` per menit (dengan fallback in-app), serta backup DB rutin di lokasi privat. Deploy awal dilakukan lebih awal.
- **UI/Responsif & Kode:** Mengacu penuh pada [DESIGN.md](DESIGN.md) dan [ARCHITECTURE.md](ARCHITECTURE.md).

## 11. Rencana Tim (4 Orang) & Kriteria Penilaian

- **Target konsul Senin:** Fitur wajib 1 sampai 4 berjalan + early deploy hosting.
- **Pasca-Senin:** Fitur wajib 5 sampai 8 -> pengujian alur, keamanan, responsif -> fitur bagus kalau ada (riwayat stok, kalkulator material, ulasan).
- **Pembagian peran:**
  1. **Fondasi & Keamanan:** Setup Laravel, migrasi/seeder, auth, middleware/policy, deploy hosting.
  2. **Sisi Owner:** CRUD produk/kategori, penyesuaian & riwayat stok, pengaturan toko, dashboard owner.
  3. **Sisi Pembeli:** Katalog, pencarian, detail produk, keranjang, checkout, Akun Saya.
  4. **Pesanan & Tampilan:** Service status/bayar/kirim/batal otomatis, konsistensi UI responsif.
- **Pemetaan bobot nilai:** Hosting online (1), Keamanan data (0,4), Responsif (0,4), Keunikan fitur (0,4), Fungsionalitas & interaktivitas (0,3), Kerapian kode (0,25), Desain & tampilan (0,25).

## 12. Pertanyaan Terbuka Tim

1. Apakah dosen menerima simulasi pembayaran dan pengiriman tanpa gateway/ekspedisi nyata? (Konfirmasi Senin).
2. Siapa yang menyiapkan daftar zona wilayah dan ongkir awal dari owner?
3. Apakah paket hosting pilihan mendukung PHP >= 8.3 dan cron job?
4. Apakah toko punya nama, logo, atau warna identitas resmi untuk mengganti data demo?
