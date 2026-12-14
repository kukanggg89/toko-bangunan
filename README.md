# TB Sumber Jaya

Toko bahan bangunan online berbasis Laravel 13 dan MariaDB. Akun, katalog, keranjang, checkout, pembayaran, dan pesanan pembeli tersimpan di database.

## 1. Siapkan tools

| Tool | Versi minimal |
| --- | --- |
| PHP | 8.3 |
| MariaDB | 10.11 |
| Composer | 2.x |
| Node.js | 20.19 atau 22.12+ |
| Git | versi apa saja |

Ekstensi PHP yang harus aktif: `pdo_mysql`, `fileinfo`, `mbstring`, `openssl`, `curl`, `zip`.

Di Windows paling gampang pakai [Laragon](https://laragon.org), karena PHP, Composer, dan MariaDB sudah termasuk. Pastikan MariaDB di Laragon sudah **Start**. Cek versinya:

```bash
php -v
composer --version
node -v
git --version
```

## 2. Jalankan di lokal

Cukup sekali di awal. Ambil repo lewat `git clone`, jangan **Download ZIP** dari GitHub: folder hasil ZIP (namanya berakhiran `-main`) tidak bisa `git pull` atau push.

```bash
git clone https://github.com/kukanggg89/toko-bangunan.git
cd toko-bangunan
mysql -u root -e "CREATE DATABASE toko_bangunan CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
composer run setup
php artisan serve
```

`composer run setup` meng-install semua paket, membuat `.env` (terhubung ke database `toko_bangunan` dengan user `root` tanpa password), menautkan folder foto produk, membuat tabel beserta data awal, lalu build tampilan.

Di VS Code, buka folder `toko-bangunan` lewat **File > Open Folder**, bukan folder induknya, supaya terminal langsung berada di folder repo.

Sebelum commit pertama, kenalkan dirimu ke Git (cukup sekali per laptop). Pakai email akun GitHub, atau alamat noreply dari **GitHub > Settings > Emails** kalau tidak mau email asli terlihat.

```bash
git config --global user.name "Nama Kamu"
git config --global user.email "email-github@contoh.com"
```

Buka http://127.0.0.1:8000, lalu masuk pakai akun bawaan:

| Peran | Email | Password |
| --- | --- | --- |
| Pembeli | `user@mail.com` | `user` |
| Pemilik toko | `admin@mail.com` | `admin` |

Akun pemilik toko membuka area `/owner` untuk dashboard, pesanan, penjualan toko, produk, kategori, stok, pembeli, dan pengaturan. Aturan backend-nya ada di bagian 5. Password bawaan di atas hanya untuk lokal dan wajib diganti atau dihapus dari seeder sebelum produksi.

Untuk mengembalikan isi database ke kondisi awal (semua data yang kamu tambah ikut terhapus):

```bash
php artisan migrate:fresh --seed
```

Untuk memperbarui katalog (produk, varian, warna, deskripsi) tanpa menghapus pesanan dan akun:

```bash
php artisan migrate
php artisan db:seed --class=CatalogSeeder
```

Foto produk diproses saat seed. Kalau fotonya tidak muncul, lihat bagian 4.

Saat di-hosting di balik proxy atau load balancer, isi `TRUSTED_PROXIES` di `.env` dengan IP proxy tersebut. Biarkan kosong di lokal.

## 3. Alur ngoding

Branch `main` dikunci: perubahan hanya bisa masuk lewat pull request (PR) yang sudah di-approve.

Jalankan semua perintah di folder hasil clone.

1. Ambil `main` terbaru, lalu samakan paket dan tampilan. Pakai `npm ci`, bukan `npm install`: `npm ci` memasang versi persis dari `package-lock.json` tanpa mengubah file itu.

   ```bash
   git switch main
   git pull
   composer install
   npm ci
   npm run build
   ```

2. Buat branch baru. Awali dengan `fitur/` untuk hal baru atau `perbaikan/` untuk bug, lalu sebut isinya dengan huruf kecil dan tanda hubung (`fitur/keranjang-bersama`, bukan `fitur/test`).

   ```bash
   git switch -c fitur/halaman-admin
   ```

3. Ngoding. Setelah selesai, rapikan kode PHP, jalankan tes, dan cek tampilannya di browser.

   ```bash
   php vendor/bin/pint --dirty
   php artisan test
   ```

4. Commit. Cek dulu `git status`: yang muncul harus hanya file yang memang kamu ubah. File yang ikut berubah tanpa sengaja dikembalikan dulu dengan `git restore nama-file` (lihat bagian 4). Pesan commit pakai Bahasa Indonesia, huruf kecil, diawali kata kerja, tanpa titik.

   ```bash
   git status
   git add .
   git commit -m "tambah halaman daftar pesanan admin"
   ```

   `package-lock.json` dan `composer.lock` hanya boleh ikut commit kalau kamu memang menambah atau meng-update library.

5. Push branch.

   ```bash
   git push -u origin fitur/halaman-admin
   ```

6. Buka repo di GitHub, klik **Compare & pull request**, tulis singkat apa yang diubah, lalu **Create pull request**. Satu PR untuk satu fitur atau satu perbaikan.

7. Tunggu review. Kalau ada revisi, perbaiki di branch yang sama, commit, lalu `git push`. PR ikut ter-update.

8. Setelah PR di-merge, hapus branch lokalnya dan mulai lagi dari langkah 1 untuk tugas berikutnya.

   ```bash
   git switch main
   git pull
   git branch -d fitur/halaman-admin
   ```

## 4. Masalah umum

### `fatal: not a git repository`

Terminal tidak berada di folder repo. Penyebabnya salah satu dari dua:

- Folder hasil **Download ZIP** (namanya berakhiran `-main`). Clone ulang seperti bagian 2, salin perubahanmu ke folder hasil clone, lalu hapus folder ZIP.
- Repo ada di dalam subfolder. Cek dengan `dir` (PowerShell) atau `ls`, lalu masuk ke foldernya.

  ```bash
  cd toko-bangunan
  ```

### `Author identity unknown` saat commit

Git belum tahu nama dan emailmu. Jalankan dua perintah `git config` di bagian 2, lalu ulangi commit.

### `package-lock.json` muncul di `git status`

Biasanya karena `npm install` dijalankan dengan versi npm yang berbeda. Kalau kamu tidak menambah library, kembalikan lalu pasang ulang:

```bash
git restore package-lock.json
npm ci
```

Kalau sudah terlanjur ikut commit di branch-mu, kembalikan ke versi `main` lalu push:

```bash
git fetch
git restore --source=origin/main package-lock.json
git commit -am "kembalikan package-lock.json ke versi main"
git push
```

### Ada file lain yang berubah tanpa sengaja

Lihat isi perubahannya, lalu kembalikan kalau memang tidak disengaja.

```bash
git diff nama-file
git restore nama-file
```

### Terlanjur ngoding atau commit di `main`

`git push` ke `main` akan ditolak karena `main` dikunci. Pindahkan pekerjaanmu ke branch baru (perubahan dan commit ikut pindah), lalu push seperti biasa:

```bash
git switch -c fitur/nama-fitur
git push -u origin fitur/nama-fitur
```

Setelah push berhasil, samakan `main` lokal dengan GitHub. Hati-hati: `reset --hard` membuang perubahan di `main` lokal yang belum di-commit.

```bash
git switch main
git reset --hard origin/main
```

### Tidak bisa pindah branch atau `git pull` ditolak

Ada perubahan yang belum di-commit. Commit dulu, atau simpan sementara lalu kembalikan setelahnya:

```bash
git stash
git pull
git stash pop
```

### Branch teman belum muncul di laptopmu

Ambil daftar branch terbaru dari GitHub, lalu pindah ke branch itu.

```bash
git fetch
git switch fitur/nama-branch
```

`git branch -a` menampilkan semua branch. Tanda `*` adalah branch yang sedang aktif, `remotes/origin/...` adalah salinan dari GitHub, dan `remotes/origin/HEAD` hanya penunjuk branch utama, bukan branch sungguhan.

### Branch muncul lagi padahal sudah dihapus

`git branch -d` hanya menghapus branch di laptop. Selama branch itu masih ada di GitHub, `git switch` akan membuatnya lagi. Hapus di keduanya:

```bash
git switch main
git branch -d fitur/nama-branch
git push origin --delete fitur/nama-branch
```

`-d` menolak menghapus branch yang isinya belum aman di tempat lain. `-D` menghapus paksa, jadi pakai hanya untuk branch yang memang mau dibuang.

### PR bentrok dengan `main`

Gabungkan `main` terbaru ke branch kamu.

```bash
git switch main
git pull
git switch fitur/halaman-admin
git merge main
```

Kalau muncul conflict, buka file yang ditandai, pilih bagian yang benar, lalu `git add` file itu, `git commit`, dan `git push`.

### `Column not found` setelah `git pull`

Tabel di database-mu masih versi lama. `php artisan migrate` melewati file migrasi yang pernah dijalankan, jadi kolom yang belakangan ditambahkan ke file itu tidak ikut dibuat. Pastikan sudah di `main` terbaru, lalu buat ulang tabelnya. Semua data lokal terhapus dan diganti data awal.

```bash
git switch main
git pull
php artisan migrate:fresh --seed
```

### Foto produk tidak muncul

Cek dua hal:

- Tautan folder foto belum dibuat. Jalankan `php artisan storage:link` sekali.
- `APP_URL` di `.env` berbeda dengan alamat yang kamu buka di browser. Alamat foto dibentuk dari `APP_URL`, jadi kalau kamu membuka `http://toko-bangunan.test` lewat Laragon sementara isinya `http://localhost:8000`, foto dicari di alamat yang salah. Samakan `APP_URL`, lalu jalankan `php artisan config:clear`.

## 5. Backend pemilik toko

Area `/owner` memakai data database sungguhan. Semua halaman dan aksi tulis pemilik berada di belakang login dan pemeriksaan peran owner: tamu diarahkan ke login, pembeli menerima 404. Tidak ada aksi yang mengubah data lewat GET, dan semua form memakai CSRF.

### Aturan data

- Status pesanan adalah baris terakhir `order_status_logs`; tabel `orders` tidak menyimpan status atau total. Total pesanan dihitung dari item ditambah ongkir.
- Omzet dashboard hanya menghitung pesanan online yang sudah dibayar, yaitu status `processing`, `shipped`, `ready_for_pickup`, dan `completed`, ditambah nota toko yang tidak dibatalkan. Pesanan menunggu pembayaran atau menunggu konfirmasi tidak masuk omzet.
- Transisi pesanan yang sah: menunggu pembayaran ke menunggu konfirmasi atau batal; menunggu konfirmasi ke diproses, kembali menunggu pembayaran, atau batal; diproses ke dikirim untuk delivery, siap diambil untuk pickup, atau batal; dikirim dan siap diambil ke selesai; siap diambil juga boleh dibatalkan. Status selesai dan batal tidak bisa diubah lagi.
- Konfirmasi dan penolakan bukti transfer mengisi `verified_by`, `verified_at`, dan `owner_note` bila ada alasan. Setiap perubahan status menulis `order_status_logs` dengan `changed_by` dari owner yang login.
- Stok tidak disimpan sebagai kolom jumlah. Stok varian adalah jumlah `stock_movements.quantity`. Barang masuk, koreksi hitung gudang, stok awal produk, penjualan, dan pengembalian stok pembatalan semuanya menulis movement di dalam transaksi.
- Movement yang terhubung ke pesanan atau nota toko tidak membawa `created_by` karena check constraint database mewajibkan kolom itu kosong untuk movement berreferensi. Jejak auditnya ada di log status pesanan, `store_sales.created_by`, alasan pembatalan, dan catatan movement. Movement tanpa referensi, seperti barang masuk dan koreksi, wajib membawa `created_by` owner.
- Pembatalan pesanan dan nota mengembalikan stok tepat sekali. Status atau `cancelled_at` diperiksa ulang di dalam transaksi dengan row lock, dan unique constraint movement mencegah pengembalian ganda untuk varian yang sama.
- Nomor nota toko berbentuk `TB-T-YYYYMMDD-NNNN`. Nomor dibuat di dalam cache lock dan transaksi, lalu dijaga unique constraint `sale_number`.
- Slug produk dibuat unik saat produk dibuat dan tidak berubah saat nama produk diganti. Varian yang tidak dikirim saat produk disimpan menjadi tidak aktif, bukan dihapus. Merek dan satuan baru dibuat otomatis dari nama yang dikirim owner.
- Kategori tidak bisa dihapus selama masih dipakai produk.
- Hapus pembeli berarti anonimisasi data pribadi lalu soft delete. Akun dengan pesanan berjalan tidak bisa dihapus. Snapshot nama dan alamat pada pesanan lama tetap disimpan untuk riwayat transaksi.
- Reset password pembeli membuat password sementara 12 karakter yang hanya ditampilkan sekali, mengakhiri sesi pembeli, dan menandai `must_change_password`. Penanda itu dicatat, tetapi belum dipaksakan di sisi pembeli karena belum ada halaman ganti password pembeli.
- Tarif ongkir kosong berarti delivery tertutup. Titik toko kosong juga menutup delivery. Hari tutup tidak boleh tujuh hari penuh.
- Refund berada di luar sistem. Membatalkan pesanan atau nota hanya mengubah status dan stok; pengembalian uang dilakukan manual di luar aplikasi.

### Keamanan

- Semua input owner divalidasi FormRequest. Controller dan service hanya memakai data tervalidasi, bukan seluruh request. Field audit seperti `verified_by`, `changed_by`, dan `created_by` selalu diambil dari owner yang login.
- Aksi pesanan memeriksa ulang status di dalam transaksi dengan `lockForUpdate` pada pesanan dan pembayaran aktif. Transisi ilegal mengembalikan 422 tanpa tulisan parsial, termasuk konfirmasi ganda.
- Penjualan toko mengunci varian, memeriksa stok dari movement, dan menolak oversell. Varian produk atau varian yang tidak aktif tidak bisa dijual.
- Bukti transfer hanya dilayani controller owner dari disk privat `payment_proofs/`. Nama file harus cocok pola acak 40 karakter dengan ekstensi JPG, PNG, atau WebP; path traversal dan SVG ditolak. Respons memakai `Cache-Control: private, no-store` dan `X-Content-Type-Options: nosniff`, tanpa URL publik.
- Satu file bukti transfer hanya boleh aktif untuk satu pesanan. Saat pembeli mengunggah, server menghitung hash SHA-256 file dan menyimpannya di `payments.proof_hash` (perlu `php artisan migrate`). Unggahan file yang sama persis untuk pesanan lain ditolak selama bukti pertama berstatus menunggu konfirmasi atau terkonfirmasi, termasuk unggahan bersamaan yang dijaga cache lock per hash. Bukti lama tanpa hash dihitung hash-nya otomatis saat ada unggahan baru atau saat detail pesanan dibuka owner. Jika bukti ditolak owner, file yang sama boleh diunggah lagi, misalnya karena salah pesanan. Konsekuensinya, satu transfer gabungan untuk dua pesanan tidak bisa memakai satu bukti yang sama; pembeli harus transfer terpisah per pesanan. Detail pesanan owner menampilkan peringatan bila bukti yang sama persis ditemukan aktif di pesanan lain, untuk data lama sebelum aturan ini ada. Hash hanya menangkap file yang identik; bukti yang diedit ulang tetap harus diperiksa owner secara manual.
- Foto produk maksimal 5, JPG/PNG/WebP, maksimal 2 MB per foto. SVG ditolak. Nama file simpanan dibuat acak oleh server dan foto diproses menjadi format persegi oleh `ProductImageService`.
- Pencarian memakai bound parameter dan meng-escape wildcard LIKE `%`, `_`, dan `\`, jadi karakter itu dicari sebagai teks biasa.
- Rate limit owner: aksi tulis maksimal 60 per menit per akun. Reset password pembeli dan ganti password owner maksimal 10 per menit per akun.
- Pesan error untuk owner dibuat ramah dan tidak membocorkan detail internal. Konflik data produk dikembalikan sebagai pesan umum untuk memuat ulang halaman.
- Password bawaan seeder dan README hanya untuk pengembangan lokal. Sebelum produksi, hapus atau ganti kredensial bawaan, ganti password owner, dan pastikan `.env` produksi memakai database serta `APP_URL` yang benar.
