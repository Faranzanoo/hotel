# Catatan perombakan tampilan

Hanya tampilan yang diubah. Database, query, validasi, dan alur fitur tidak disentuh
(bagian logika di atas `page_top()` identik di 28 file; perbedaannya hanya format label KPI
dashboard dan format tanggal pada halaman Hari Ini).

## Arah desain
- Warna: hijau hutan + emas (diambil dari logo), mode terang & gelap. Semua warna ada sebagai
  token di `assets/css/style.css` bagian **1. TOKEN**; ubah di sana untuk mengganti seluruh tema.
- Font: **Plus Jakarta Sans** untuk antarmuka, **Cormorant Garamond** hanya untuk judul besar.
- Bentuk: radius 10-28px, bayangan lembut, status berupa lencana "soft" (bukan blok warna Bootstrap).
- Responsif: tabel berubah jadi kartu di layar < 768px (diatur `app.js`), sidebar jadi drawer,
  halaman detail kamar punya bar harga di bawah layar pada mobile.

## Perbaikan bug tampilan
- Sidebar staf hilang di mode terang: `.offcanvas-lg` Bootstrap memaksa `background: transparent`
  di layar >= 992px. Ditimpa di `style.css` (`.offcanvas-lg.sidebar`).
- Legenda chart donat terpotong: chart dibangun setelah font siap (`document.fonts.ready`).
- Warna chart mengikuti tema dan ganti otomatis saat tombol tema ditekan.

## File yang berubah
- Gaya & skrip: `assets/css/style.css` (ditulis ulang), `assets/js/app.js`, `assets/js/dashboard.js`
- Layout bersama: `inc.php` (navbar tamu, sidebar staf, shell masuk/daftar, footer, helper `tgl_id`, `inisial`, `lencana`)
- Tamu: `index`, `detail`, `book`, `bayar`, `my`, `voucher`, `invoice`, `ulasan`, `profil`, `login`, `register`, `lupa`, `reset`
- Staf: `staff/hari-ini`, `reservasi`, `rack`, `housekeeping`, `blokir`, `folio`
- Admin: `dashboard`, `tipe`, `kamar`, `users`, `pengaturan`, `laporan`, `promo`, `tarif`, `galeri`, `denda`, `audit`

## Catatan teknis
- Butuh browser modern (CSS `color-mix()` dan `:has()`): Chrome 111+, Safari 16.2+, Firefox 121+.
- File CSS diberi `?v=` otomatis dari waktu ubah, jadi tidak perlu hard-refresh setelah diganti.
