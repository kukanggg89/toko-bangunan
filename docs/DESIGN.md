# DESIGN.md: Website Toko Bahan Bangunan

> Status: Dokumen hidup, sinkron dengan halaman toko yang sudah jadi (beranda, katalog, detail produk, keranjang, checkout, pembayaran, pesanan, kontak, masuk/daftar).
> Tema: Light mode only.

## 1. Design Read & Dials

Reading this as: e-commerce toko bahan bangunan satu kota, untuk pembeli renovasi rumah dan pemilik toko, dalam gaya minimalis editorial terang ber-whitespace luas (gabungan Web 1 + Web 2), dial **ENERGY 2 / RHYTHM 3 / MOTION 2**.

- **ENERGY 2 (Balanced):** Headline besar bersih dengan kepadatan teks sangat rendah, foto produk studio yang dominan, tanpa elemen ramai.
- **RHYTHM 3 (Asymmetric & varied):** Variasi komposisi nyata antar seksi beranda: hero foto full-width, strip angka toko, marquee logo merek, grid produk 2 kolom di layar kecil dan 4 kolom mulai `lg` (8 produk di beranda) dengan filter kategori, split kalkulator material & accordion alasan `+ / ×`, banner penutup, footer gelap berlogo tengah.
- **MOTION 2 (Purposeful transitions):** Intro hero singkat dan scroll-reveal halus (GSAP + `IntersectionObserver`), transisi grid accordion, filter kategori client-side tanpa reload, hover lift dan zoom halus pada kartu, marquee logo merek. Semua menghormati `prefers-reduced-motion: reduce`.
- **Identity Motif:** Potongan sudut melengkung ke dalam (*inverted corner notch*) dengan tombol bulat panah `↗` pada hero dan banner penutup (mulai layar `sm`). Pada kartu produk, notch dan panah baru muncul saat hover atau fokus keyboard (membesar dari pojok kanan bawah), sehingga foto tampil utuh saat diam dan di layar sentuh.

## 2. Palet Warna

Token ada di `@theme` pada `resources/css/app.css`. Seluruh pasangan warna telah terverifikasi WCAG AA (minimal 4.5:1 teks normal, 3:1 elemen non-teks).

| Token | Hex | Peran |
| --- | --- | --- |
| `--color-canvas` | `#FFFFFF` | Latar utama halaman dan isi kartu |
| `--color-surface` | `#F4F4F5` | Permukaan foto produk, pill pasif, blok kalkulator, hover tombol sekunder, bingkai luar kartu double border |
| `--color-surface-alt` | `#E4E4E7` | Permukaan lembut sekunder |
| `--color-line` | `#E4E4E7` | Garis pemisah daftar, ring kartu double border |
| `--color-control` | `#71717A` | Batas kontrol non-teks |
| `--color-ink` | `#18181B` | Teks utama, tombol primer, tombol notch `↗` |
| `--color-ink-muted` | `#52525B` | Teks pendukung, label, metadata |
| `--color-accent` | `#B84214` | Aksen tunggal terracotta bata untuk penanda penting: badge keranjang, tombol bayar, sisa waktu dan progress bayar, estimasi biaya kalkulator, tanda `+` di strip angka hero, hover judul produk |
| `--color-accent-hover` | `#9A3412` | Hover elemen beraksen |

Token fungsional:

- **Hover tombol primer:** `--color-ink-hover` `#27272A`.
- **Aksi berbahaya & error:** `--color-danger` `#991B1B`, `--color-danger-hover` `#7F1D1D`, latar `--color-danger-soft` `#FEE2E2`.
- **Ikon toast info:** `--color-notice` `#FDBA74`.
- **Footer:** latar `--color-night` `#141416`, teks `--color-night-ink` `#D4D4D8`, teks pendukung `--color-night-muted` `#A1A1AA`.
- **Badge status (teks/latar):** menunggu aksi pembeli (termasuk siap diambil) `accent-hover`/`accent-soft` (`#9A3412`/`#FBE9E1`), menunggu toko `warning`/`warning-soft` (`#92400E`/`#FEF3C7`), diproses dan dikirim `info`/`info-soft` (`#1E40AF`/`#DBEAFE`), selesai `success`/`success-soft` (`#166534`/`#DCFCE7`), dibatalkan `ink-muted`/`surface`.

## 3. Tipografi & Kepadatan Teks

- **Display & Heading:** `Outfit` (weight `400`, `500`, `600`, `700`). Heading memakai weight `500` sampai `600` dengan tracking `-0.025em`. Judul panel ringkasan memakai `500`.
- **Body & Angka:** `DM Sans` (`400`, `500`, `600`) dengan `font-variant-numeric: tabular-nums` pada harga, jumlah, dan stok.
- **Prinsip teks minimal:** Buang subtitle pengisi yang tidak perlu. Kartu produk cukup foto + nama produk + harga termurah. Label dibuat sesingkat mungkin ("Total", "Subtotal", "Transfer").

## 4. Sistem Ikon & Komponen Konsisten

- **Ikon:** Inline SVG gaya `Phosphor Regular` (`components/icon.blade.php`), tanpa script eksternal dan tanpa emoji dekoratif.
- **Kartu utama:** Class `.card-float` (putih, bayangan `--shadow-float`, ring tipis) selalu dipasang bersama `rounded-3xl`, biasanya lewat `components/card.blade.php`. Dipakai untuk konten utama (daftar keranjang, form checkout, unggah bukti).
- **Kartu double border:** Panel ringkasan atau sorotan memakai bingkai luar `rounded-[1.875rem] bg-surface p-2 ring-1 ring-line shadow-float` dan isi `rounded-[1.375rem] bg-canvas`. Dipakai pada ringkasan keranjang dan checkout, panel transfer pembayaran, dan info toko di halaman kontak. Kartu opsi di dalamnya tetap datar.
- **Daftar item:** Item keranjang berada dalam satu kartu dipisah garis, bukan satu kartu per produk.
- **Tombol:** Primer berbentuk pill `bg-ink`. Sekunder outline `border-ink/25`, saat hover border menjadi `ink` dan isi menjadi `surface`. Transisi hanya warna, tanpa efek scale.
- **Dialog konfirmasi:** `components/confirm-action.blade.php`, rata tengah dengan tombol tutup, dua tombol sejajar (Kembali dan aksi), varian danger untuk batal pesanan. Scroll halaman dikunci dengan kompensasi lebar scrollbar agar layout tidak bergeser.
- **Status & keadaan kosong:** Status pesanan dan pembayaran memakai badge pill `components/status-badge.blade.php` (`text-xs` medium, warna per kelompok status), halaman tanpa data memakai `components/empty-state.blade.php`.
- **Daftar pesanan:** Satu kartu `card-float` per pesanan: nomor dan tanggal di kiri, badge status di kanan atas, lalu satu foto, nama produk pertama, dan "+N produk lainnya".
- **Detail pesanan:** Tanpa kartu, seluruh halaman dibagi garis `line`. Header berisi nomor pesanan lalu baris kecil berisi tanggal dibuat dan satu nilai sesuai status (batas bayar, estimasi tiba, tanggal ambil, tanggal diterima, atau tanggal batal). Di bawahnya stepper tahap pesanan (`components/order/progress.blade.php`): lingkaran berikon per tahap (struk, perisai, paket, truk atau tas belanja untuk ambil di toko, centang), garis dan lingkaran beraksen untuk tahap yang sudah dicapai, label tahap, dan tanggal-jam tahap itu tercapai. Pesanan batal tidak menampilkan stepper. Di bawahnya: Jejak Status (kolom tanggal, garis vertikal dengan titik, titik terbaru beraksen) bersebelahan dengan Pengiriman atau Ambil di Toko (label kecil di atas nilai; versi ambil berisi pengambil, tanggal ambil, alamat toko, jam buka, dan tombol Petunjuk Arah) dipisah garis vertikal di layar `lg`, lalu Barang Dipesan selebar penuh dengan ringkasan biaya dan riwayat pembayaran rata kanan di bawahnya.
- **Langkah checkout:** `components/checkout-steps.blade.php` (Keranjang, Checkout, Pembayaran) di halaman keranjang, checkout, dan pembayaran.
- **Dropdown kustom:** Semua dropdown memakai komponen melayang `components/select.blade.php` yang selaras dengan gaya kartu floating (bukan popup native browser). Opsi terpilih cukup ditandai highlight, tanpa centang.
- **Pilihan varian produk:** Chip pill per baris. Baris **Merek** hanya muncul jika produk punya lebih dari satu merek (merek "Tanpa Merek" tidak pernah tampil), baris **Varian** hanya jika ada lebih dari satu nama varian (ukuran, tipe, atau warna). Kombinasi yang tidak ada diredupkan dengan keterangan "tidak tersedia untuk pilihan ini". Produk satu varian tidak menampilkan chip.
- **Aksi detail produk:** Di bawah jumlah ada baris Subtotal (harga varian x jumlah, ikut berubah saat jumlah atau varian diganti). Beli Langsung (outline) dan Tambah ke Keranjang (primer) tetap dua kolom sama lebar. Stok di bawah atau sama dengan `min_stock` varian tampil "Sisa N" berwarna `warning` dengan ikon. Produk yang punya cara hitung menampilkan link "Hitung kebutuhan bahan" ke `/kalkulator?bahan={slug}`, dan kalkulator langsung memilih bahan itu. Panah link bergeser 4px ke kanan saat hover atau fokus keyboard (diam saat motion dikurangi).
- **Bar beli nempel (layar < `lg`):** Saat tombol aksi detail produk tidak terlihat, bar di bawah layar menampilkan nama produk, subtotal, dan tombol Tambah ke Keranjang yang mengirim form yang sama. Bar sembunyi saat footer terlihat, masuk dengan slide 200ms hanya bila motion tidak dikurangi.
- **Saran pencarian:** Kolom cari di navbar dan drawer (`components/search-suggest.blade.php`) menampilkan maksimal 6 produk mulai 2 huruf (jeda 200ms, endpoint `/produk/saran`): foto kecil, nama, harga per satuan, kategori di layar `sm` ke atas. Nama yang cocok diurutkan lebih dulu. Panah atas/bawah memilih, Enter membuka produk terpilih atau mencari semua hasil, Escape menutup daftar. Tanpa hasil: "Tidak ada produk untuk “kata”".
- **Baris chip geser:** `components/chip-row.blade.php` memudarkan tepi yang masih bisa digeser (2.5rem), supaya chip yang terpotong terbaca bisa digeser.
- **Kalkulator material:** Halaman `/kalkulator`, ditautkan dari navbar. Tiga langkah di kolom kiri, hasil di panel kanan. (1) Dropdown **Bahan** (`components/select.blade.php`) berisi produk yang punya cara hitung, dikelompokkan per kategori. (2) Chip varian, hanya jika bahan punya lebih dari satu varian. (3) Satu kolom angka besar dengan satuan di kanan, label mengikuti cara hitung: "Luas bidang" (m²), "Total panjang" (m), atau "Volume" (m³). Tanpa slider, karena angka pasti lebih mudah diketik, terutama di HP. Hasil di panel: nama varian, jumlah dan satuan besar, total harga beraksen, satu baris keterangan isi per satuan dan cadangan dengan kata "perkiraan", tombol primer Masukkan ke Keranjang dan tombol sekunder Lihat Produk. Jika jumlah melebihi stok, tampil peringatan sisa stok dan tombol keranjang nonaktif. Beranda memuat versi singkat dalam blok `surface`: chip tiga bahan (Cat Tembok, Semen, Besi Beton, varian termurah), kolom angka, kartu hasil, dan tombol Hitung bahan lain ke `/kalkulator`.
- **Tanggal ambil:** Di checkout Ambil di Toko memakai dropdown kustom `components/select.blade.php`, bukan date picker atau select bawaan browser. Isinya hanya hari buka dari besok sampai 14 hari ke depan, ditulis "Senin, 30 Nov".
- **Strip angka hero:** 4 angka di bawah foto hero yang dihitung dari katalog aktif (merek selain "Tanpa Merek", produk, kategori, pilihan ukuran & warna). Angka besar `Outfit` semibold diikuti tanda `+` beraksen, label kecil muted di bawahnya, tanpa kartu. Garis pemisah tipis `line` antar kolom di layar `lg`, grid 2×2 di layar kecil.
- **Marquee merek:** Section sendiri dengan label kecil muted "Menjual merek-merek terpercaya" (`h2`, `text-sm` medium `ink-muted`), berjarak sama ke strip angka di atas dan ke seksi Produk Pilihan. Hero mengisi tepat satu layar (tinggi foto menyesuaikan sisa viewport) sehingga marquee mulai di bawah lipatan. Hanya merek yang punya produk di katalog: Semen Gresik, Semen Merdeka, Dynamix, Avian, Avitex, dan Lem Rajawali. Logo (`public/images/brands/`) disimpan AVIF dengan fallback WebP lalu PNG pada 2x tinggi tampil, tinggi seragam dan lebar maksimal, trek diulang empat kali agar tidak ada celah di layar lebar, tampil grayscale lalu kembali berwarna saat hover. Bergerak pelan tanpa henti, berhenti saat hover, dan menjadi deretan statis saat `prefers-reduced-motion: reduce`.
- **Peta:** MapLibre GL JS dengan gaya Positron dari OpenFreeMap (vektor, abu-abu terang, tanpa ikon tempat, tanpa key), satu pin beraksen, dan atribusi OpenFreeMap, OpenMapTiles, dan OpenStreetMap (teks 9px, tombol (i) 14px) yang terbuka di awal lalu menciut jadi tombol (i) setelah 5 detik atau saat peta diklik atau digeser. Atribusi tidak boleh dihapus atau dipindah ke halaman lain (aturan OpenStreetMap dan OpenFreeMap). Dipakai di checkout; kartu toko di halaman kontak dan detail pesanan owner menyusul. Form alamat punya kolom cari dengan dropdown saran dan pin yang bisa digeser; kartu toko memakai tombol Petunjuk Arah ke Google Maps, detail pesanan owner tombol Buka di Google Maps.
- **Notifikasi:** Toast melayang di tengah atas tepat di bawah navbar (`components/toast/`), muncul turun dari atas, tanpa menggeser layout. Posisi ini selalu di atas konten terang, tidak bertumpuk dengan footer gelap; interaksi keranjang & stepper berjalan via AJAX tanpa page refresh agar foto tidak flickering.
- **Aset foto:** Foto hero dan banner di `public/images/`, foto produk di `storage/app/public/products/`. Semuanya AVIF, lalu WebP, lalu format aslinya (JPG, atau PNG untuk logo), disajikan lewat `components/picture.blade.php`. Foto produk persegi 1024 px dengan gaya studio yang sama: latar dan lantai abu hangat terang tanpa sambungan, cahaya lembut dari kiri atas, bayangan lantai halus, produk di tengah dengan sudut 3/4. Produk yang belum punya foto memakai placeholder netral berlatar `surface`.

## 5. Area Owner

> Status: Arah sudah disepakati, halaman belum dibangun.

- **Arah rasa:** Mengacu pada rasa Linear, bukan meniru tampilannya. Kanvas abu `surface` dengan tepi ring tipis mengambang di atas latar `surface`, berisi kartu putih, sidebar tenang berisi teks dan ikon garis tipis, tabel tanpa garis grid dengan header kolom kecil `ink-muted`, tab berbentuk pill, dan filter berupa tombol ikon. Dasarnya monokrom, warna dipakai menurut aturan aksen di bawah dan untuk badge status. Palet, font, ikon, dan badge status tetap memakai bagian 2 sampai 4.
- **Kepadatan:** Lebih padat dari halaman toko karena dipakai kerja harian (tabel, grafik, banyak aksi), tapi tetap lega. Semua angka memakai `tabular-nums`, kolom angka rata kanan.
- **Navigasi:** Sidebar selalu lebar (tidak bisa diciutkan) berisi daftar rata tanpa grup dan tanpa angka penanda: Dashboard, Pesanan, Penjualan Toko, Produk, Kategori, Stok, Pembeli, Pengaturan. Di HP, sidebar yang sama masuk sebagai drawer dari kiri lewat tombol menu di top bar.
- **Kartu:** Kartu putih di atas kanvas abu dengan radius `rounded-2xl`, border 1px tipis (`ink` 7%), dan bayangan berlapis yang mengangkat kartu tanpa terlihat tebal (`shadow-card`). Kartu yang bisa diklik naik 2px dengan bayangan sedikit lebih dalam (`shadow-card-hover`) saat hover. Kontrol yang duduk langsung di kanvas (filter tersegmen, tab status) memakai track `ink` 5% dan pill aktif putih. Pill aktif di semua kontrol tersegmen meluncur ke pilihan baru (280 ms, `ease-out-quint`); di kasir pill-nya gelap.
- **Top bar:** Judul halaman di kiri dan aksi khusus halaman itu (kalau ada) di kanan. Tanpa pencarian global dan tanpa lonceng notifikasi.
- **Aksen:** Aksen hanya punya tiga peran. (1) Aksi utama: tombol shortcut solid `accent`, pill-nya putih dengan lingkaran ikon `accent`, seluruh pill berubah solid `accent` saat hover. (2) Penanda terpilih: ikon menu aktif, filter tersegmen yang aktif, dan opsi dropdown terpilih memakai teks `accent`. (3) Seri data utama: garis penjualan online. Kartu, angka, daftar, dan tautan tetap monokrom. Satu layar paling banyak punya satu blok solid aksen.
- **Shortcut:** Tombol bulat melayang di kanan bawah semua halaman owner. Saat diklik, ikon + berputar jadi x dan muncul tumpukan pill ber-label satu per satu (GSAP, stagger): Catat penjualan, Stok masuk, Tambah produk, Cek pesanan. Latar belakang meredup tipis; klik di luar, Escape, atau fokus keluar menutupnya. Label shortcut maksimal dua kata.
- **Dashboard:** Strip empat kartu angka (omzet bulan ini, transaksi bulan ini, pesanan perlu ditindak, stok menipis) yang tiap kartunya cuma berisi label dan angka, tanpa teks rincian dan tanpa perbandingan periode lalu. Rincian ada di grafik dan daftar di bawahnya. Di bawahnya grafik penjualan online dibanding penjualan di toko selebar kanvas dengan pilihan 7 hari, 30 hari, dan 12 bulan, lalu dua daftar berdampingan: pesanan perlu ditindak (status Menunggu Konfirmasi dan Diproses) dan varian dengan stok menipis.
- **Daftar pesanan:** Tab pill per status beserta jumlahnya, berisi tabel padat yang bisa diurutkan, difilter, dicari, dan dipilih banyak sekaligus.
- **Halaman daftar:** Baris filter (cari, filter tersegmen, dropdown, rentang tanggal) di atas satu kartu tabel tanpa judul kartu. Baris judul kolom berlatar `ink` dengan teks putih tebal sebagai penanda hierarki tertinggi di kartu; jumlah data ada di ringkasan halaman di bawah. Tabel di `md` ke atas dan daftar bertumpuk di HP, 15 baris per halaman. Pilih banyak memunculkan toolbar gelap melayang di bawah tengah layar. Klik baris membuka detail. Hasil kosong menampilkan empty state dengan tombol hapus filter.
- **Halaman detail dan form:** Dua kolom: kartu isi di kiri dan panel properti sticky selebar 20rem di kanan (status, aksi, data ringkas). Di HP panel status pesanan, nota, dan pembeli naik ke atas, sedangkan panel simpan di form produk turun ke bawah. Breadcrumb "Kembali / Judul" di top bar, tombol ikon kembali di HP.
- **Dialog:** Untuk aksi yang butuh konfirmasi atau isian singkat (tolak bukti, batal, barang masuk, koreksi stok, reset password). Kartu tengah di desktop, bottom sheet di HP, fokus terkunci, Escape menutup. Aksi merusak memakai tombol `danger`.
- **Form:** Label di atas field, error teks merah di bawah field, fokus pindah ke field error pertama saat simpan gagal. Dropdown, switch, checkbox, dan pemilih tanggal memakai komponen sendiri. Halaman pengaturan dibagi per bagian, masing-masing dengan tombol Simpan sendiri.
- **Kasir:** Form nota dua kolom: cari dan daftar barang di kiri, nota berjalan sticky di kanan dengan stepper jumlah, metode bayar, dan total besar.
- **Status stok:** Badge Habis (`danger`) dan Menipis (`warning`) hanya muncul di varian yang bermasalah, varian aman tanpa badge.
- **Grafik:** Chart.js dengan font `DM Sans`, garis online `accent` dan garis toko abu `control` putus-putus, grid tipis atau tanpa grid, dan tooltip HTML bergaya kartu melayang dengan angka berformat rupiah.
- **Layar HP:** Semua halaman owner dioptimasi untuk HP sejak awal, setara dengan desktop.
