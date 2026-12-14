# PRD: Website Toko Bahan Bangunan

Draft v1.6 · 29 November 2026 · Tugas kuliah website dinamis (Laravel), tim 4 orang.
Dokumen terkait: [DESIGN.md](DESIGN.md) (UI/UX, visual, aset) dan [ARCHITECTURE.md](ARCHITECTURE.md) (struktur folder, lapisan kode).

## 1. Ringkasan & Masalah

Website e-commerce untuk **satu toko bahan bangunan perorangan di satu kota**. Owner mengelola katalog, stok, pesanan, dan penjualan langsung di toko lewat dashboard; pembeli dapat mendaftar, memesan, membayar via transfer manual, lalu menerima kiriman armada toko atau mengambil sendiri di toko.

Masalah utama yang diselesaikan:
- Belum ada kanal penjualan online; promosi masih konvensional.
- Pencatatan stok masih manual di buku sehingga sering selisih dengan gudang.
- Pembeli baru (*butterfly buyer*) jarang kembali menjadi pelanggan tetap.

**Wawasan kunci:** Harga per satuan yang transparan, stok yang pasti, status pesanan yang jelas, dan pesan ulang yang mudah mengubah pembeli sekali datang menjadi pelanggan tetap.

## 2. Tujuan & Ukuran Keberhasilan

- **Akurasi stok:** Stok di sistem sama dengan stok di gudang dan tidak pernah minus, termasuk setelah penjualan langsung di toko.
- **Alur belanja mandiri:** Pembeli dapat menyelesaikan alur katalog, keranjang, checkout, bayar, sampai pesanan selesai tanpa proses manual di luar sistem.
- **Operasional owner mandiri:** Owner dapat mengelola katalog, stok, verifikasi transfer, dan pengiriman sepenuhnya dari dashboard.
- **Kriteria tugas:** Website online di hosting, aman, responsif, dan menjalankan minimal 3 sampai 4 fitur utama.

## 3. Profil Pengguna (Persona Contoh)

- **Pak Hendra (Owner, 48 th):** Mengelola toko sendiri, biasa memakai WhatsApp di HP dan sesekali laptop. Butuh kelola produk cepat, melihat pesanan baru dan stok dalam satu layar, memastikan pembayaran masuk sebelum kirim, dan UI yang tidak rumit di HP.
- **Rina (Pembeli Baru / Renovasi Rumah, 34 th):** Karyawan, mayoritas mengakses lewat HP. Butuh satuan dan ukuran bahan yang jelas (contoh 50 kg/sak, 1 liter/botol), kepastian stok, total harga + ongkir sebelum bayar, status kirim transparan, dan pesan ulang cepat dari riwayat pesanan.

## 4. Ruang Lingkup

- **Termasuk:** Satu toko, satu kota, dua peran (`owner` dari seeder, `buyer` lewat register), dashboard owner, halaman Akun Saya ringan untuk pembeli (bukan dashboard) dengan profil dan alamat tersimpan, katalog, kalkulator material, stok, keranjang (bisa dibagikan ke tukang), checkout, simulasi transfer manual, pengiriman armada toko dengan ongkir per jarak dari titik peta, ambil di toko, dan pencatatan penjualan langsung di toko dengan nota sederhana.
- **Tidak termasuk (versi ini):** Marketplace multi-toko, payment gateway nyata, API ekspedisi, hitung rute jalan, aplikasi mobile native, cakupan luar kota, harga grosir, voucher/promo, verifikasi email/2FA, refund otomatis, aplikasi kasir lengkap (cetak struk, diskon, kembalian), chat internal, login dengan nomor HP/OTP, dan notifikasi WA/email.

## 5. Aturan Bisnis Inti

### 5.1 Stok & Anti-Konflik
- Batas bayar bawaan **24 jam** (dapat diubah owner di pengaturan toko). Pesanan `awaiting_payment` yang lewat batas bayar dibatalkan otomatis oleh Laravel scheduler (cron), dengan pemeriksaan cadangan di setiap request; pesanan yang buktinya sedang menunggu konfirmasi tidak ikut dibatalkan.
- Pengurangan dan pengembalian stok wajib dalam satu transaksi database dengan `lockForUpdate` pada baris varian agar tidak oversell. Tombol Buat Pesanan dinonaktifkan setelah diklik dan server menolak kiriman ganda.
- Stok divalidasi ulang saat checkout; jika tidak cukup, pesanan tidak dibuat dan sistem menampilkan produk serta sisa stoknya.
- Setiap perubahan stok dicatat append-only (tidak dapat diubah/dihapus) di `stock_movements`. Koreksi manual owner wajib menyertakan alasan dan tidak boleh membuat stok minus.
- Owner melihat riwayat stok per varian. Dashboard menandai varian dengan stok <= `min_stock` dan menampilkan perkiraan hari sampai habis: stok dibagi rata-rata terjual per hari selama 30 hari terakhir (penjualan online dan di toko dikurangi pembatalan). Varian tanpa penjualan bersih dalam 30 hari ditandai "Belum ada penjualan".

### 5.2 Satuan & Katalog
- Katalog dan detail produk terbuka publik tanpa login; login wajib saat menambah ke keranjang lalu kembali ke produk tersebut. Setelah login, pembeli masuk ke katalog dan owner ke dashboard.
- Satu produk punya satu atau lebih varian. Varian dibedakan oleh merek dan nama varian (ukuran, tipe, atau warna, contoh `50 kg`, `Kaca Bulat`, `Putih`), dan masing-masing punya satuan (contoh `sak`, `batang`, `kaleng`, `botol`, `buah`, `colt`), harga, serta stok sendiri. Barang yang jenisnya berbeda (contoh hollow dan kanal C) menjadi produk sendiri, bukan varian. Barang tanpa merek memakai merek "Tanpa Merek" yang tidak ditampilkan ke pembeli. Halaman produk menampilkan pilihan Merek hanya jika ada lebih dari satu merek, dan pilihan Varian hanya jika ada lebih dari satu varian.
- Harga selalu per satu satuan (contoh: `Rp 65.000 / sak`) dalam bilangan bulat rupiah. Jumlah pesanan selalu bilangan bulat.
- Produk dan varian tidak dihapus, cukup dinonaktifkan (`is_active`). Varian hanya bisa dijual jika varian dan produknya sama-sama aktif: hanya varian seperti itu yang tampil di katalog, kalkulator, keranjang bersama, dan form nota. Varian yang dinonaktifkan setelah masuk keranjang ditandai "Tidak tersedia", tidak ikut dihitung, dan tidak ikut checkout. Riwayat pesanan tetap utuh karena memakai salinan data saat checkout (lihat bagian 9).
- Kalkulator material memakai data per varian yang diisi owner: `calculator_basis` (cara hitung: luas m², panjang m, atau volume m³), `capacity_per_unit` (isi per satuan, contoh m² per kaleng untuk 2 lapis cat, m per batang, m³ per colt), dan `waste_percent` (cadangan potong atau tercecer). Jumlah = pembulatan ke atas dari kebutuhan × (1 + cadangan) ÷ isi per satuan. Hanya varian aktif dari produk aktif yang punya cara hitung yang muncul; jika belum ada, kalkulator disembunyikan. Hasil ditandai sebagai perkiraan. Harga dan stok diambil dari katalog, dan hasilnya bisa langsung dimasukkan ke keranjang.

### 5.3 Pembayaran (Simulasi Transfer Manual)
- Pesanan online hanya memakai satu metode: transfer ke rekening toko (diatur owner di pengaturan toko). Metode bayar nota penjualan di toko diatur di bagian 5.9.
- Pembeli mengunggah bukti transfer; owner mengonfirmasi atau menolak dengan alasan.
- Jika ditolak dan batas bayar belum lewat, pembeli dapat mengunggah ulang. Unggahan setelah pesanan batal ditolak otomatis oleh sistem.
- Nominal harus sesuai total pesanan; selisih dan refund (jika batal setelah dikonfirmasi) ditangani manual oleh owner di luar sistem.

### 5.4 Pengiriman (Simulasi Armada Toko)
- Alamat ditandai dengan pin di peta (MapLibre GL JS + tile OpenFreeMap, data OpenStreetMap, gratis tanpa key dan boleh komersial). Pembeli mengetik nama jalan, memilih saran dari dropdown (Photon), lalu menggeser pin ke titik rumah.
- Ongkir dihitung server dari jarak garis lurus (haversine) antara titik toko dan pin alamat. Owner mengatur titik toko serta tarif per batas jarak (contoh: sampai 5 km gratis, sampai 10 km Rp20.000) beserta estimasi hari kirim. Tarif yang dipakai adalah batas jarak terkecil yang tidak kurang dari jarak alamat.
- Alamat yang lebih jauh dari batas jarak terbesar tidak dapat checkout. Jarak garis lurus lebih pendek dari rute jalan, jadi owner menyesuaikan batas tarifnya.
- Opsi kirim tertutup selama owner belum mengisi titik toko dan minimal satu tarif; ambil di toko tetap bisa dipilih, dan tombol Petunjuk Arah baru muncul setelah titik toko diisi.
- Owner memperbarui status menjadi `shipped` beserta tanggal estimasi tiba. Tanggalnya terisi otomatis dari tanggal pembayaran dikonfirmasi ditambah estimasi hari tarif, melewati hari tutup, dan bisa diubah owner. Pembeli menekan **Pesanan Diterima** untuk menyelesaikan; jika pembeli lupa, owner dapat menandai `completed`.

### 5.5 Status Pesanan & Transisi

| Status | Label UI | Diubah oleh | Dampak stok | Aturan transisi |
| --- | --- | --- | --- | --- |
| `awaiting_payment` | Menunggu Pembayaran | Sistem (checkout) | Berkurang | Awal pesanan; pembeli bisa batal di status ini |
| `awaiting_confirmation` | Menunggu Konfirmasi | Pembeli (unggah bukti) | Tetap | Jika bukti ditolak -> kembali ke `awaiting_payment` |
| `processing` | Diproses | Owner (konfirmasi) | Tetap | Owner masih bisa batal (wajib alasan); lanjut ke `shipped` atau `ready_for_pickup` sesuai cara ambil |
| `shipped` | Dikirim | Owner | Tetap | Khusus pesanan kirim; tidak dapat mundur atau dibatalkan |
| `ready_for_pickup` | Siap Diambil | Owner | Tetap | Khusus ambil di toko; owner bisa batal beralasan jika barang tidak diambil |
| `completed` | Selesai | Pembeli atau owner | Tetap | Final |
| `cancelled` | Dibatalkan | Pembeli, owner, atau sistem | Kembali otomatis | Final; pelaku dan alasan tercatat |

Setiap perubahan status dicatat di `order_status_logs`. Kode status di database memakai bahasa Inggris; tampilan memakai label UI. `OrderStatusService` menolak status yang tidak cocok dengan cara ambil pesanan (`shipped` untuk ambil di toko, `ready_for_pickup` untuk kirim).

### 5.6 Keranjang Bersama (Pembeli & Tukang)
- Pembeli membuat tautan keranjang dari halaman keranjang lalu mengirimkannya ke tukang atau kontraktor. Satu pembeli punya satu tautan aktif yang berlaku 7 hari; membuat ulang mengganti tautan lama, dan pembeli bisa mematikannya kapan saja. Tautan ikut tidak berlaku jika akun pembeli dinonaktifkan.
- Tukang membuka tautan tanpa login dan hanya bisa menambah barang atau mengubah jumlah, dengan validasi stok yang sama. Halaman tautan hanya menampilkan isi keranjang, tanpa nama, alamat, atau telepon pembeli.
- Barang yang ditambah atau diubah lewat tautan ditandai "Dari tukang" di keranjang pembeli. Tanda hilang saat pembeli mengubah barang itu. Checkout tetap hanya oleh pembeli yang login.

### 5.7 Ambil di Toko
- Saat checkout pembeli memilih **Kirim** atau **Ambil di Toko**. Ambil di toko tidak memakai alamat, peta, maupun ongkir (ongkir 0), dan pembayaran tetap transfer di muka.
- Pembeli mengisi nama dan nomor HP pengambil (terisi otomatis dari profil, bisa diganti jika yang mengambil tukang atau sopir). Halaman checkout dan detail pesanan menampilkan alamat toko, jam buka, dan tombol Petunjuk Arah.
- Setelah pembayaran dikonfirmasi dan barang disiapkan, owner mengubah status ke `ready_for_pickup`. Saat barang diserahkan, owner mencocokkan nomor pesanan dan nama pengambil lalu menandai `completed`; pembeli juga bisa menekan **Pesanan Diterima**.
- Pembeli memilih tanggal ambil saat checkout (`pickup_date`): paling cepat besok, paling lambat 14 hari, dan tidak bisa memilih hari toko tutup (`closed_days`, bawaan Minggu). Tanggal tidak bisa diubah sendiri di web; pembeli menghubungi toko untuk mengganti, lalu owner mengubahnya.
- Jika lewat tanggal ambil dan barang belum diambil, pesanan ditandai "Lewat tanggal ambil" untuk owner. Owner menghubungi pembeli lebih dulu dan membatalkan manual dengan alasan jika memang tidak jadi diambil; stok kembali dan refund ditangani manual seperti bagian 5.3. Sistem tidak membatalkan otomatis karena pesanan sudah dibayar.

### 5.8 Akun, Profil, & Alamat
- Pembeli mengubah nama, email, telepon, dan password di profil. Mengubah email atau password wajib memasukkan password saat ini. Owner mengganti password sendiri di pengaturan toko.
- Pembeli menyimpan maksimal 10 alamat dan memilih satu sebagai alamat utama yang terpilih otomatis saat checkout. Alamat pertama otomatis menjadi utama; jika alamat utama dihapus, alamat terbaru menjadi utama. Alamat baru yang diisi saat checkout ikut tersimpan; jika sudah 10, pembeli diminta menghapus salah satu di profil. Menghapus alamat tidak mengubah pesanan lama karena pesanan menyimpan salinan alamat.
- Pembeli yang lupa password menghubungi toko. Owner mencocokkan nomor HP yang terdaftar, lalu menekan **Reset Password** di halaman pembeli. Sistem membuat password sementara acak yang tampil sekali untuk dikirim owner ke pembeli, mengakhiri sesi lama pembeli, dan menandai `must_change_password`.
- Akun bertanda `must_change_password` diarahkan ke form ganti password (pembeli di `/akun/profil`, owner di `/owner/pengaturan`, hanya form itu yang tampil) dan tidak bisa membuka halaman lain selain logout sampai password diganti.
- Owner yang lupa password di-reset pengembang lewat SSH hosting (`php artisan tinker`), lalu diberi tanda `must_change_password`.
- Owner bisa menonaktifkan akun pembeli (`is_active`); akun nonaktif tidak bisa login dan sesinya diakhiri. Pesanan yang sudah ada tetap diproses owner seperti biasa.
- Pembeli yang ingin menghapus akun menghubungi toko. Owner menekan **Hapus Akun** di halaman pembeli lalu mengonfirmasi; tombol hanya aktif jika pembeli tidak punya pesanan yang masih berjalan (selain `completed` dan `cancelled`). Sistem menganonimkan nama, email, dan telepon, menghapus alamat tersimpan, keranjang, dan tautan keranjang bersama, mengakhiri sesinya, lalu mengisi `deleted_at`. Pesanan lama tetap tersimpan untuk pembukuan, dan email tersebut bisa dipakai mendaftar lagi.

### 5.9 Penjualan di Toko
- Penjualan ke pembeli yang datang langsung ke toko dicatat owner sebagai nota di `/owner/penjualan`, agar stok, perkiraan stok habis, dan penjualan bulan ini tetap akurat.
- Satu nota berisi satu atau lebih varian yang bisa dijual (bagian 5.2) beserta jumlahnya, dan disimpan sekali klik dalam satu transaksi database dengan `lockForUpdate` seperti checkout. Jika ada barang yang stoknya kurang, seluruh nota batal disimpan dan sistem menampilkan barang serta sisa stoknya. Tombol Simpan dinonaktifkan setelah diklik dan server menolak kiriman ganda.
- Harga mengikuti katalog saat nota dibuat dan tidak bisa diubah di kasir. Metode bayar dipilih **Tunai** atau **Transfer/QRIS**, dan nota dianggap lunas. Nama dan nomor HP pembeli boleh dikosongkan.
- Nomor nota dibuat sistem (contoh `TB-T-20261129-0001`). Isi nota tidak bisa diubah dan nota tidak bisa dihapus; satu-satunya perubahan adalah pembatalan. Jika salah input atau batal, owner menekan **Batalkan Nota** dengan alasan; stok kembali otomatis dan nota tetap tampil di riwayat dengan tanda Dibatalkan, tanpa dihitung di penjualan. Koreksi dilakukan dengan membuat nota baru.

## 6. User Story & Prioritas Fitur

### 6.1 Wajib MVP (13 Fitur)

| No | Fitur | Ringkasan kebutuhan | User story utama |
| --- | --- | --- | --- |
| 1 | Akun & login berperan | Register pembeli, login, logout dengan email; akun owner dari seeder; batasan akses per peran; owner reset password, nonaktifkan, dan hapus akun pembeli. | Pembeli daftar/login dengan email & password untuk memesan. |
| 2 | Katalog produk publik | Daftar produk, cari nama, filter kategori, detail (deskripsi, varian, satuan, harga, stok). | Pembeli menilai toko dan mencari bahan tanpa harus login dulu. |
| 3 | Kelola produk & stok (owner) | CRUD produk, varian, dan kategori; nonaktifkan produk atau varian; barang masuk, koreksi stok beralasan, dan riwayat stok per varian. | Owner menjaga katalog dan stok akurat sesuai gudang. |
| 4 | Keranjang & checkout | Validasi stok, pilih kirim (alamat dengan pin peta, ongkir per jarak) atau ambil di toko, potong stok saat buat pesanan. | Pembeli melihat total termasuk ongkir sebelum membayar. |
| 5 | Pembayaran transfer manual | Instruksi bayar (nominal, rekening, batas waktu), unggah bukti, konfirmasi/tolak owner. | Pembeli unggah bukti; owner verifikasi sebelum barang dikirim atau diserahkan. |
| 6 | Pengiriman & status pesanan | Owner update `processing`, lalu `shipped` + estimasi tiba atau `ready_for_pickup`; pembeli pantau, tandai diterima, lihat riwayat. | Transparansi status agar pembeli percaya dan pesan ulang. |
| 7 | Pembatalan & balik stok | Pembeli batal sebelum bayar, sistem batal otomatis saat expired, owner batal beralasan, stok balik. | Stok tidak tersangkut di pesanan yang batal/mati. |
| 8 | Dashboard owner | Ringkasan pesanan baru, tunggu konfirmasi, diproses, penjualan bulan ini (online dan di toko), stok menipis dengan perkiraan hari sampai habis. | Owner langsung tahu pesanan mana yang perlu ditangani dan stok mana yang perlu diisi. |
| 9 | Kalkulator material | Hitung jumlah bahan dari luas, panjang, atau volume memakai isi per satuan varian, tampilkan harga dan stok terkini, masukkan hasil ke keranjang. | Pembeli tahu berapa banyak bahan yang perlu dibeli tanpa menghitung sendiri. |
| 10 | Keranjang bersama tukang | Tautan keranjang tanpa login untuk tukang, tukang menambah barang atau mengubah jumlah, pembeli meninjau lalu checkout. | Tukang memilih bahan, pemilik rumah tinggal membayar. |
| 11 | Profil & alamat tersimpan | Ubah nama, email, telepon, dan password; simpan sampai 10 alamat dengan satu alamat utama. | Pembeli tidak mengetik ulang alamat proyek yang sering dipakai. |
| 12 | Ambil di toko | Pilihan ambil sendiri tanpa ongkir, data pengambil, pilih tanggal ambil, status Siap Diambil. | Pembeli yang punya kendaraan mengangkut bahan sendiri tanpa menunggu kiriman. |
| 13 | Penjualan di toko | Nota penjualan langsung berisi banyak barang sekaligus, metode bayar tunai atau transfer/QRIS, data pembeli opsional, batalkan nota beralasan, stok terpotong dan kembali otomatis. | Owner mencatat pembeli yang datang langsung tanpa membuat stok dan laporan penjualan selisih. |

### 6.2 Bagus Kalau Ada (Pasca-MVP)
- Lupa password lewat email (butuh SMTP hosting).

## 7. Alur Pengguna Singkat

- **Pembeli:** Beranda -> Katalog (cari/filter) -> Detail Produk atau Kalkulator Material -> Tambah ke Keranjang (redirect login jika tamu) -> Keranjang (cek stok, bisa dibagikan ke tukang) -> Checkout (Kirim: alamat dengan pin peta + ongkir per jarak; Ambil di Toko: data pengambil, ongkir 0) -> Buat Pesanan (stok terpotong) -> Instruksi Bayar & Unggah Bukti -> Pantau di Pesanan Saya -> Terima kiriman atau datang ke toko saat Siap Diambil -> Tekan Pesanan Diterima -> Pesan ulang dari riwayat.
- **Owner:** Login -> Dashboard -> Pengaturan Toko awal (rekening, batas bayar, titik toko, tarif per jarak) -> Kelola Kategori & Produk -> Cek Pesanan Baru & Bukti Transfer -> Konfirmasi/Tolak -> Ubah `shipped` + estimasi tiba, atau `ready_for_pickup` -> Tandai `completed` (saat serah terima di toko atau jika pembeli lupa) -> Catat penjualan di toko -> Pantau stok menipis -> Kelola barang masuk & koreksi stok -> Reset password pembeli jika diminta.

## 8. Daftar Halaman & Rute (26 Halaman)

Halaman error (403, 404, 419, 500) tampil ramah tanpa detail teknis.

### Publik & Tamu (8)
- `/` : Beranda (hero dengan angka toko, marquee merek, produk pilihan dengan filter kategori, kalkulator singkat empat bahan dengan tombol ke halaman kalkulator, alasan memilih toko, banner penutup)
- `/produk` : Katalog (grid produk, pencarian, filter kategori, paginasi)
- `/produk/{slug}` : Detail Produk (foto, deskripsi, pilihan varian, satuan, harga, stok, jumlah, Tambah ke Keranjang)
- `/kalkulator` : Kalkulator material (pilih bahan dan varian, isi luas, panjang, atau volume, lihat jumlah, harga, dan sisa stok, Masukkan ke Keranjang)
- `/kontak` : Kontak & Tentang Toko (alamat, peta toko dengan tombol Petunjuk Arah ke Google Maps, jam buka, kontak, tarif ongkir per jarak, aturan pembatalan dan ambil di toko)
- `/privasi` : Kebijakan Privasi (data yang disimpan, tujuan, akses, penghapusan/anonimisasi akun)
- `/register` : Pendaftaran pembeli (nama, email, telepon, password, konfirmasi)
- `/login` : Login pembeli dan owner
- `/keranjang-bersama/{token}` : Keranjang bersama untuk tukang tanpa login (isi keranjang, cari dan tambah barang, ubah jumlah)

### Pembeli (6)
- `/keranjang` : Daftar item dengan tanda "Dari tukang", peringatan stok, total sementara, tombol Bagikan ke Tukang, tombol Checkout
- `/checkout` : Pilihan Kirim atau Ambil di Toko, alamat tersimpan atau baru dengan pin peta, jarak & ongkir (kirim), nama & HP pengambil, tanggal ambil, serta alamat toko (ambil), catatan pesanan, ringkasan subtotal + ongkir + total, Buat Pesanan
- `/pesanan/{nomor}/bayar` : Instruksi bayar, rekening, hitung mundur batas bayar, unggah bukti
- `/akun/pesanan` : Daftar pesanan dengan filter status
- `/akun/pesanan/{nomor}` : Detail pesanan, jejak status, bukti bayar, estimasi tiba (kirim) atau tanggal ambil, alamat toko, jam buka, dan Petunjuk Arah (ambil), tombol Batalkan / Pesanan Diterima
- `/akun/profil` : Ubah nama, email, telepon, dan password; kelola alamat tersimpan (tambah, ubah, hapus, jadikan utama)

### Owner (12)
- `/owner` : Dashboard ringkasan pesanan, penjualan bulan ini (online dan di toko), dan stok menipis dengan perkiraan hari sampai habis
- `/owner/produk` : Daftar produk, pencarian, status aktif
- `/owner/produk/buat` & `/owner/produk/{id}/ubah` : Form tambah/ubah produk beserta varian (merek, nama varian, satuan, harga, stok minimum, cara hitung dan isi per satuan kalkulator)
- `/owner/kategori` : Kelola kategori (hapus hanya jika kosong)
- `/owner/stok` : Form barang masuk dan penyesuaian stok (penyesuaian wajib alasan), riwayat stok per varian
- `/owner/pesanan` : Daftar pesanan dengan filter status, cara ambil, tanggal, dan pencarian
- `/owner/pesanan/{nomor}` : Detail pesanan, cek bukti bayar, konfirmasi/tolak, peta pin alamat dengan tombol Buka di Google Maps (kirim) atau nama & HP pengambil, tanggal ambil yang bisa diubah, dan tanda lewat tanggal (ambil), update kirim atau tandai siap diambil, tandai selesai, batal beralasan, log status
- `/owner/penjualan` : Daftar nota penjualan di toko dengan filter tanggal dan metode bayar, total per metode bayar, tombol Catat Penjualan
- `/owner/penjualan/buat` : Form nota (cari dan tambah barang, jumlah, metode bayar, nama dan HP pembeli opsional, catatan), total, Simpan
- `/owner/penjualan/{nomor}` : Detail nota (barang, harga, total, metode bayar, pembeli, pencatat), Batalkan Nota beralasan
- `/owner/pembeli` : Daftar pembeli (nama, email, telepon, status aktif), pencarian, reset password, nonaktifkan/aktifkan akun, hapus akun
- `/owner/pengaturan` : Identitas toko, titik toko di peta, rekening, batas bayar, hari tutup, kelola tarif ongkir per jarak, ganti password owner

## 9. Rancangan Database Target (MariaDB, InnoDB, utf8mb4_unicode_ci)

Diagram lengkap ada di [PDM.drawio](PDM.drawio) (tipe, constraint, dan index). Buka dengan draw.io. Skema MVP terdiri dari 19 tabel dan sudah dinormalisasi sampai BCNF.

- Semua `id` dan FK bertipe `BIGINT UNSIGNED`.
- Collation `utf8mb4_unicode_ci` membuat unique `users.email` tidak peka huruf besar-kecil, jadi `Rina@mail.com` dan `rina@mail.com` dianggap sama.
- Semua tabel punya `created_at` dan `updated_at`, kecuali `order_status_logs` dan `stock_movements` (hanya `created_at`). Shared hosting tidak mengizinkan trigger, jadi sifat append-only keduanya dijaga aplikasi: model menolak `update` dan `delete` lewat event Eloquent, tidak ada rute untuk mengubah atau menghapus riwayat, dan query massal `update`/`delete` ke kedua tabel dilarang (event model tidak berjalan pada query massal).
- Tabel bawaan Laravel (`password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `migrations`) mengikuti migrasi standar dan tidak digambar; `password_reset_tokens` baru terpakai saat lupa password lewat email (bagian 6.2).
- FK dari data transaksi ke data master memakai `restrict`, jadi data master yang sudah dipakai pesanan atau nota tidak bisa terhapus.

**Nilai turunan dihitung, tidak disimpan:**
- Stok varian = `SUM(stock_movements.quantity)`.
- Status pesanan saat ini = `status` pada baris `order_status_logs` dengan `id` terbesar. Checkout menulis log pertama (`awaiting_payment`) dalam transaksi yang sama.
- Subtotal = `SUM(order_items.price * quantity)`, total = subtotal + `orders.shipping_fee`.
- Batas bawah tiap tarif jarak = `max_distance_km` tarif sebelumnya, jadi rentang tarif tidak bisa tumpang tindih atau bolong.
- Total nota = `SUM(store_sale_items.price * quantity)`.
- Penjualan bulan ini = subtotal pesanan berstatus `processing`, `shipped`, `ready_for_pickup`, atau `completed` ditambah total nota yang tidak dibatalkan, berdasarkan tanggal dibuat di bulan berjalan, tanpa ongkir.
- Perkiraan hari sampai stok habis (rumus di bagian 5.1).

**Salinan (snapshot)** di `orders` (penerima atau pengambil, alamat, titik pin, jarak, ongkir, batas bayar), `order_items`, dan `store_sale_items` (nama produk, label varian, satuan, harga) sengaja disimpan agar pesanan dan nota lama tetap menampilkan data saat transaksi, walau data master atau pengaturan toko berubah. Ini bukan redundansi.

**Enum:**
- `user_role`: `owner`, `buyer`
- `order_status`: `awaiting_payment`, `awaiting_confirmation`, `processing`, `shipped`, `ready_for_pickup`, `completed`, `cancelled`
- `fulfillment_method`: `delivery`, `pickup`
- `payment_status`: `pending`, `confirmed`, `rejected`
- `stock_movement_type`: `stock_in`, `adjustment`, `order`, `store_sale`, `cancellation`
- `payment_method`: `cash`, `transfer`
- `calculator_basis`: `area`, `length`, `volume`

**Relasi utama:** `users` 1:N (`addresses`, `orders`) · `users` 1:1 `cart_shares` (opsional) · `categories` 1:N `products` · `products` 1:N (`product_images`, `product_variants`) · `brands` dan `units` 1:N `product_variants` · `product_variants` 1:N `stock_movements` · `orders` 1:N (`payments`, `order_status_logs`, `stock_movements`) · `store_sales` 1:N `stock_movements` · `users` M:N `product_variants` lewat `cart_items` · `orders` M:N `product_variants` lewat `order_items` · `store_sales` M:N `product_variants` lewat `store_sale_items` · `users` 1:N (`payments.verified_by`, `order_status_logs.changed_by`, `stock_movements.created_by`, `store_sales.created_by`) sebagai pelaku. `shipping_rates` berdiri sendiri tanpa FK karena dicocokkan lewat jarak, bukan relasi.

| Tabel | Kolom utama & constraint |
| --- | --- |
| `users` | `id`, `name(100)`, `email(150, unique)`, `phone(20)`, `password(255)`, `role user_role default 'buyer' idx`, `is_active bool default true`, `must_change_password bool default false`, `remember_token(100, null)`, `deleted_at timestamp null` (akun dihapus dan dianonimkan) |
| `shipping_rates` | `id`, `max_distance_km decimal(5,2) unique`, `fee uint`, `estimated_days utinyint default 1` |
| `addresses` | `id`, `user_id FK cascade`, `label(50)`, `recipient_name(100)`, `recipient_phone(20)`, `street text`, `latitude decimal(9,6)`, `longitude decimal(9,6)`, `postal_code(10, null)`, `note(255, null)`, `is_default bool default false` · satu alamat utama per user lewat kolom generated `default_flag` + unique(`user_id`, `default_flag`) |
| `categories` | `id`, `name(100, unique)`, `slug(120, unique)` |
| `brands` | `id`, `name(100, unique)` · baris "Tanpa Merek" dari seeder, dikunci dari edit dan hapus |
| `units` | `id`, `name(20, unique)` |
| `products` | `id`, `category_id FK restrict idx`, `name(150) idx`, `slug(170, unique)`, `description text null`, `is_active bool default true idx` |
| `product_images` | `id`, `product_id FK cascade`, `path(255)`, `sort_order utinyint default 0` · unique(`product_id`, `sort_order`) |
| `product_variants` | `id`, `product_id FK restrict`, `brand_id FK restrict`, `unit_id FK restrict`, `variant_name(50) default ''`, `color_code(10) null`, `color_hex char(7) null`, `price uint`, `min_stock uint default 0`, `calculator_basis calculator_basis null`, `capacity_per_unit decimal(7,3) null`, `waste_percent utinyint default 0`, `is_active bool default true idx` · unique(`product_id`, `brand_id`, `variant_name`) |
| `cart_items` | `id`, `user_id FK cascade`, `product_variant_id FK cascade`, `quantity uint`, `edited_via_share bool default false` · unique(`user_id`, `product_variant_id`) |
| `cart_shares` | `id`, `user_id FK cascade unique`, `token_hash char(64) unique` (SHA-256 dari token acak 40 karakter), `expires_at datetime` |
| `orders` | `id`, `order_number(30, unique, ex: TB-20261120-0001)`, `user_id FK restrict idx`, `fulfillment_method fulfillment_method default 'delivery'`, salinan (`recipient_name(100)`, `recipient_phone(20)`, `shipping_address text null`, `shipping_latitude decimal(9,6) null`, `shipping_longitude decimal(9,6) null`, `shipping_distance_km decimal(5,2) null`, `shipping_fee uint`, `payment_due_at datetime idx`), `pickup_date date null`, `estimated_arrival date null` (diisi saat `shipped`), `note(255, null)` |
| `order_items` | `id`, `order_id FK restrict`, `product_variant_id FK restrict`, salinan (`product_name(150)`, `variant_label(160, null)` (merek / nama varian), `unit_name(20)`, `price uint`), `quantity uint` · unique(`order_id`, `product_variant_id`) |
| `payments` | `id`, `order_id FK restrict`, `proof_path(255, privat)`, `sender_name(100, null)`, `status payment_status default 'pending'`, `owner_note(255, null)`, `verified_by FK users null`, `verified_at datetime null` · satu pembayaran aktif per pesanan lewat kolom generated `active_flag` + unique(`order_id`, `active_flag`) |
| `order_status_logs` | `id`, `order_id FK restrict idx`, `status order_status`, `changed_by FK users null (null = sistem)`, `note(255, null)`, `created_at` |
| `store_sales` | `id`, `sale_number(30, unique, ex: TB-T-20261129-0001)`, `payment_method payment_method default 'cash'`, `customer_name(100, null)`, `customer_phone(20, null)`, `note(255, null)`, `created_by FK users restrict`, `cancelled_at datetime null`, `cancel_reason(255, null)` |
| `store_sale_items` | `id`, `store_sale_id FK restrict`, `product_variant_id FK restrict`, salinan (`product_name(150)`, `variant_label(160, null)` (merek / nama varian), `unit_name(20)`, `price uint`), `quantity uint` · unique(`store_sale_id`, `product_variant_id`) |
| `stock_movements` | `id`, `product_variant_id FK restrict`, `order_id FK null`, `store_sale_id FK null`, `created_by FK users null`, `type stock_movement_type`, `quantity int (positif masuk, negatif keluar)`, `note(255, null)`, `created_at` · idx(`product_variant_id`, `created_at`) · unique(`order_id`, `product_variant_id`, `type`) · unique(`store_sale_id`, `product_variant_id`, `type`) |
| `store_settings` | `id`, `name(50, unique)`, `value text` (`store_name`, `store_phone`, `store_address`, `store_latitude`, `store_longitude`, `opening_hours`, `closed_days` (nomor hari dipisah koma, `0` = Minggu sampai `6` = Sabtu, kosong = buka setiap hari), `bank_name`, `bank_account_number`, `bank_account_holder`, `payment_deadline_hours`) |

CHECK constraint: harga dan jumlah selalu lebih dari 0 (`product_variants.price`, `cart_items.quantity`, `order_items.price`, `order_items.quantity`, `store_sale_items.price`, `store_sale_items.quantity`), `shipping_rates.max_distance_km > 0`, `shipping_rates.estimated_days >= 1`, `product_variants.calculator_basis` dan `capacity_per_unit` terisi atau kosong bersamaan dengan `capacity_per_unit > 0`, `product_variants.waste_percent <= 50`, koordinat dalam rentang valid (lintang -90 sampai 90, bujur -180 sampai 180), alamat, pin, dan jarak `orders` wajib terisi dan `pickup_date` kosong untuk `delivery`, sebaliknya untuk `pickup` dengan ongkir 0 dan `estimated_arrival` kosong, `store_sales.cancelled_at` dan `cancel_reason` terisi atau kosong bersamaan, serta aturan status, sumber, dan pelaku di `payments` dan `stock_movements`. Rinciannya ada di PDM. Batasan yang melibatkan tabel lain dijaga di aplikasi lewat middleware, policy, dan service: `verified_by` dan `store_sales.created_by` harus owner, nota minimal berisi satu barang, `estimated_arrival` baru diisi saat status `shipped`, dan status harus cocok dengan cara ambil (bagian 5.5).

## 10. Keamanan, Privasi, & Operasional

- **Keamanan:** Hash password Laravel, CSRF, escape Blade (anti XSS), query berparameter (anti SQLi), `$fillable` ketat tanpa input `role`, middleware peran owner, policy kepemilikan pesanan (cegah IDOR lewat nomor pesanan).
- **Tautan Keranjang Bersama:** Token acak 40 karakter, database hanya menyimpan hash SHA-256-nya. Akses tautan dibatasi rate limit, dan keranjang maksimal 50 jenis barang. Jika tautan bocor, orang lain hanya bisa menambah barang yang terlihat bertanda "Dari tukang"; mereka tidak bisa checkout atau melihat data pribadi.
- **Reset Password oleh Owner:** Password sementara acak 12 karakter, disimpan sebagai hash seperti password biasa dan tidak dicatat di log. Owner tidak pernah bisa melihat password pembeli. Hanya akun `buyer` yang bisa di-reset dari halaman pembeli. Sesi disimpan di database (`SESSION_DRIVER=database`) agar sesi lama bisa diakhiri saat reset atau nonaktif.
- **Unggahan & Privasi Bukti:** Foto produk di storage publik (`storage:link`); bukti transfer di storage privat yang hanya bisa diunduh lewat rute terotorisasi (pemilik pesanan atau owner). Validasi isi berkas JPG/PNG/WebP maks 2 MB, nama acak, tolak SVG/eksekusi.
- **Sesi & Anti-Brute-Force:** Rate limiting login/register, pesan gagal generik, regenerasi sesi pasca-login, cookie `HttpOnly`, `Secure`, `SameSite`. Password baru saat daftar maupun ganti password minimal 8 karakter dengan huruf besar, huruf kecil, dan simbol. Password owner awal dari seeder sebaiknya segera diganti. Production wajib `APP_DEBUG=false`, HTTPS aktif, `.env` di luar `public`.
- **Privasi Data:** Hanya kumpulkan nama, email, telepon, alamat kirim beserta titik lokasinya, nama dan HP pengambil, bukti transfer dan nama pengirimnya, serta nama dan HP pembeli di toko jika diberikan. Ke layanan Photon hanya terkirim teks pencarian alamat, dan ke OpenFreeMap hanya permintaan potongan peta di sekitar titik, keduanya tanpa nama atau telepon. Penghapusan akun oleh owner atas permintaan pembeli menganonimkan data pribadi (bagian 5.8) sementara catatan pesanan tetap disimpan untuk pembukuan. Log tidak mencatat password, token, atau bukti transfer.
- **Hosting (shared hosting cPanel):** Pastikan PHP >= 8.3 (untuk Laravel 13), MariaDB, SSH/Composer, document root ke `public`, cron `php artisan schedule:run` (interval 15 menit cukup karena ada pemeriksaan cadangan di setiap request), serta backup DB rutin di lokasi privat. SMTP baru dibutuhkan untuk lupa password lewat email (bagian 6.2).

## 11. Rencana Tim (4 Orang) & Kriteria Penilaian

- **Target konsul Senin:** Fitur wajib 1 sampai 4 berjalan + early deploy hosting.
- **Pasca-Senin:** Fitur wajib 5 sampai 13 -> pengujian alur, keamanan, responsif -> fitur bagus kalau ada (bagian 6.2).
- **Pembagian peran:**
  1. **Fondasi & Keamanan:** Setup Laravel, migrasi/seeder, auth, middleware/policy, deploy hosting.
  2. **Sisi Owner:** CRUD produk, varian, dan kategori, barang masuk & penyesuaian stok, riwayat stok, penjualan di toko, pengaturan toko, dashboard owner dengan perkiraan stok habis, halaman pembeli (reset password, nonaktifkan akun, hapus akun).
  3. **Sisi Pembeli:** Katalog, pencarian, detail produk, kalkulator material, keranjang dan keranjang bersama, checkout kirim atau ambil di toko, Akun Saya (pesanan, profil, alamat).
  4. **Pesanan & Tampilan:** Service status/bayar/kirim/batal otomatis, konsistensi UI responsif.
- **Pemetaan bobot nilai:** Hosting online (1), Keamanan data (0,4), Responsif (0,4), Keunikan fitur (0,4), Fungsionalitas & interaktivitas (0,3), Kerapian kode (0,25), Desain & tampilan (0,25).

## 12. Pertanyaan Terbuka Tim

1. Apakah dosen menerima simulasi pembayaran dan pengiriman tanpa gateway/ekspedisi nyata? (Konfirmasi Senin).
2. Siapa yang menyiapkan titik lokasi toko, jam buka, hari tutup, tarif ongkir per jarak, dan isi per satuan kalkulator dari owner?
3. Paket hosting mana yang dipilih, dan apakah sudah dicek PHP >= 8.3, akses SSH, serta cron job-nya?
4. Apakah toko punya nama, logo, atau warna identitas resmi untuk mengganti data demo?
