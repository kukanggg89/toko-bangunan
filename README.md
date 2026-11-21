# TB Sumber Jaya

Toko bahan bangunan online berbasis Laravel 13. Data toko (akun, produk, pesanan, pembayaran) disimpan di `storage/app/demo_data.json` dan dibuat otomatis saat aplikasi pertama kali dibuka, jadi tidak perlu seeding database.

## 1. Siapkan tools

| Tool | Versi minimal |
| --- | --- |
| PHP | 8.3 |
| Composer | 2.x |
| Node.js | 20.19 atau 22.12+ |
| Git | versi apa saja |

Ekstensi PHP yang harus aktif: `pdo_sqlite`, `fileinfo`, `mbstring`, `openssl`, `curl`, `zip`.

Di Windows paling gampang pakai [Laragon](https://laragon.org), karena PHP dan Composer sudah termasuk. Cek versinya:

```bash
php -v
composer --version
node -v
git --version
```

## 2. Jalankan di lokal

Cukup sekali di awal.

```bash
git clone https://github.com/kukanggg89/toko-bangunan.git
cd toko-bangunan
composer run setup
php artisan serve
```

`composer run setup` meng-install semua paket, membuat `.env`, dan build tampilan. Kalau ditanya mau membuat `database/database.sqlite`, jawab `yes`.

Buka http://127.0.0.1:8000, lalu masuk pakai akun demo:

| Peran | Username | Password |
| --- | --- | --- |
| Pembeli | `user` | `user` |
| Pemilik toko | `admin` | `admin` |

Akun pembeli sudah punya dua pesanan contoh. Halaman pemilik toko masih placeholder.

Untuk mengembalikan data ke kondisi awal, hapus `storage/app/demo_data.json` lalu muat ulang halaman.

## 3. Alur ngoding

Branch `main` dikunci: perubahan hanya bisa masuk lewat pull request (PR) yang sudah di-approve. Setiap merge ke `main` langsung ter-deploy ke Render.

Jalankan semua perintah di folder hasil clone.

1. Ambil `main` terbaru, lalu update paket dan tampilan.

   ```bash
   git checkout main
   git pull
   composer install
   npm install
   npm run build
   ```

2. Buat branch baru. Awali dengan `fitur/` untuk hal baru atau `perbaikan/` untuk bug.

   ```bash
   git checkout -b fitur/halaman-admin
   ```

3. Ngoding. Setelah selesai, jalankan tes dan cek tampilannya di browser.

   ```bash
   php artisan test
   ```

4. Commit. Cek dulu `git status`, jangan sampai `.env` atau file pribadi ikut masuk. Pesan commit pakai Bahasa Indonesia dan diawali kata kerja.

   ```bash
   git status
   git add .
   git commit -m "Tambah halaman daftar pesanan admin"
   ```

5. Push branch.

   ```bash
   git push -u origin fitur/halaman-admin
   ```

6. Buka repo di GitHub, klik **Compare & pull request**, tulis singkat apa yang diubah, lalu **Create pull request**. Satu PR untuk satu fitur atau satu perbaikan.

7. Tunggu review. Kalau ada revisi, perbaiki di branch yang sama, commit, lalu `git push`. PR ikut ter-update.

8. Setelah PR di-merge, hapus branch lokalnya dan mulai lagi dari langkah 1 untuk tugas berikutnya.

   ```bash
   git checkout main
   git pull
   git branch -d fitur/halaman-admin
   ```

### Kalau PR bentrok dengan `main`

Gabungkan `main` terbaru ke branch kamu.

```bash
git checkout main
git pull
git checkout fitur/halaman-admin
git merge main
```

Kalau muncul conflict, buka file yang ditandai, pilih bagian yang benar, lalu `git add .`, `git commit`, dan `git push`.
