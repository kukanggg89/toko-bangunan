# DESIGN.md: Website Toko Bahan Bangunan

> Status: Dokumen hidup (diperbarui mengikuti arah visual gabungan Web 1 Modulive + Web 2).
> Tema: Light mode only.

## 1. Design Read & Dials

Reading this as: e-commerce toko bahan bangunan satu kota, untuk pembeli renovasi rumah dan pemilik toko, dalam gaya minimalis editorial terang ber-whitespace luas (gabungan Web 1 + Web 2), dial **ENERGY 2 / RHYTHM 3 / MOTION 2**.

- **ENERGY 2 (Balanced):** Headline besar bersih dengan kepadatan teks sangat rendah, foto produk studio yang dominan, tanpa elemen ramai.
- **RHYTHM 3 (Asymmetric & varied):** Variasi komposisi nyata antar seksi (hero dengan inline image pills + 2 spotlight produk di samping, strip angka layanan nyata, grid produk 3 kolom ber-notch, split kalkulator & accordion `+ / ×`, baris horizontal tarif zona ala Web 2, banner penutup ber-notch, footer berlogo tengah).
- **MOTION 2 (Purposeful transitions):** Scroll-reveal halus berbasis `IntersectionObserver`, transisi grid accordion FAQ, filter kategori client-side tanpa reload, hover lift dan zoom halus pada kartu. Semua menghormati `prefers-reduced-motion: reduce`.
- **Identity Motif:** Potongan sudut melengkung ke dalam (*inverted corner notch*) dengan tombol bulat panah `↗` pada hero, setiap kartu produk, dan banner penutup, dipadukan tipografi ringan `Outfit` + angka tabular `DM Sans`.

## 2. Palet Warna (Light Mode Only)

Seluruh pasangan warna telah terverifikasi WCAG AA (minimal 4.5:1 teks normal, 3:1 elemen non-teks).

| Token | Hex | Peran |
| --- | --- | --- |
| `--bg-canvas` | `#FFFFFF` | Latar utama halaman yang lapang |
| `--bg-surface` | `#F5F4F0` | Permukaan studio foto produk, pill pasif, blok kalkulator & baris zona |
| `--bg-surface-alt` | `#ECEAE4` | Hover permukaan lembut |
| `--border-subtle` | `#E6E3DC` | Garis pemisah tipis daftar & input |
| `--ink-primary` | `#18181B` | Teks utama, tombol primer, tombol notch `↗`, footer gelap |
| `--ink-secondary` | `#57534E` | Teks pendukung, label, metadata |
| `--accent` | `#B84214` | Aksen tunggal terracotta bata untuk penanda penting (badge keranjang, indikator aktif, estimasi biaya) |

## 3. Tipografi & Kepadatan Teks

- **Display & Heading:** `Outfit` (weight `400`, `500`, `600`, `700`). Heading memakai weight `500` sampai `600` (bukan ExtraBold berat) dengan tracking `-0.025em` agar terasa lapang, bersih, dan modern seperti Web 1.
- **Body & Angka:** `DM Sans` (`400`, `500`, `600`) dengan `font-variant-numeric: tabular-nums` pada harga, jumlah, dan stok.
- **Prinsip teks minimal:** Buang subtitle pengisi yang tidak perlu. Kartu produk cukup foto + nama produk + harga per satuan. UI yang menjelaskan dirinya sendiri.

## 4. Sistem Ikon & Komponen Konsisten

- **Ikon:** Inline SVG gaya `Phosphor Regular` (`components/icon.blade.php`), tanpa script eksternal dan tanpa emoji dekoratif.
- **Dropdown kustom:** Semua dropdown memakai komponen melayang `components/select.blade.php` yang selaras dengan gaya kartu floating (bukan popup native browser).
- **Notifikasi:** Toast melayang pojok kanan bawah (`components/alert.blade.php`) tanpa menggeser layout; interaksi keranjang & stepper berjalan via AJAX tanpa page refresh agar foto tidak flickering.
- **Aset Foto Studio:** 9 foto konsisten berlatar matte `#F4F3EE` di `public/images/` (hero + 8 produk).
