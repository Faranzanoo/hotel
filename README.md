# Faran'z Hotel - Sistem Reservasi & Manajemen Hotel

Aplikasi web reservasi dan operasional hotel (UAS Pemrograman Web). Tiga role dalam satu sistem:
**tamu** (cari, pesan, bayar, voucher, ulasan), **resepsionis** (front desk, check-in/out, tagihan,
room rack, housekeeping), dan **admin** (data master, laporan, audit log, pengaturan, RBAC).

Dibuat oleh **Titan Faranzano**. Analisis datanya ada di [portfolio-data](https://github.com/Faranzanoo/portfolio-data).

## Akun demo

Semua akun memakai password: `password`

| Role | Email | Hak akses utama |
|---|---|---|
| Admin | `admin@demo.com` | Seluruh fitur, termasuk kelola role & akses |
| Resepsionis | `resepsionis@demo.com` | Reservasi, check-in/out, folio, room rack, housekeeping, blokir kamar, denda |
| Tamu | `tamu@demo.com` | Cari & pesan kamar, bayar, voucher, ulasan |

Pengunjung juga bisa mendaftar sendiri sebagai Tamu lewat halaman **Daftar**.

## Teknologi

PHP native (PDO) | MySQL/MariaDB | Bootstrap 5.3 | Chart.js | QRCode.js | Plus Jakarta Sans & Cormorant Garamond

Kebutuhan server: PHP 8.x (diuji pada PHP 8.3) dengan ekstensi `pdo_mysql` dan `gd`, serta
MySQL/MariaDB (diuji pada MariaDB 10.11).

## Instalasi lokal (XAMPP)

1. Salin folder `hotel` ke `C:\xampp\htdocs\`.
2. Jalankan **Apache** dan **MySQL** di XAMPP Control Panel.
3. Buka phpMyAdmin > tab **Import** > pilih `database_lengkap.sql` > **Go**
   (file ini membuat database `hotel_db` beserta tabel dan data demo).
4. Salin `config.example.php` menjadi `config.php` (jika belum ada). Nilai bawaannya sudah cocok untuk XAMPP.
5. Buka <http://localhost/hotel/> dan masuk dengan akun demo di atas.

## Hosting yang aman (contoh: InfinityFree atau hosting PHP lain)

Unggah **hanya** file yang dibutuhkan aplikasi (file PHP, `assets/`, `uploads/`, dan `.htaccess`). Jangan unggah file SQL, folder `etl/`,
README, atau `config.php` milik komputer lokal.

1. Buat database MySQL di panel hosting. Catat nama database, user, password, dan host (biasanya bukan `localhost`).
   Pakai password yang kuat dan belum pernah dipakai di tempat lain.
2. Buka phpMyAdmin hosting, pilih database tadi, lalu impor `database_lengkap.sql` (dari komputer Anda, jangan diunggah ke folder web).
   Jika hosting tidak mengizinkan `CREATE DATABASE`, hapus dua baris `CREATE DATABASE ...` dan `USE hotel_db;` di bagian atas file SQL sebelum diimpor.
3. Unggah file aplikasi tersebut ke folder web (misalnya `htdocs`) lewat FTP atau File Manager.
   Pastikan file `.htaccess` ikut terunggah (file berawalan titik kadang tersembunyi).
4. Di folder web, ubah nama `config.example.php` menjadi `config.php`, lalu isi `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`
   sesuai hosting dan set `BASE=''` (aplikasi berada di root subdomain). Jangan aktifkan `APP_DEBUG` di hosting.
5. Pastikan folder `uploads/galeri` dan `uploads/denda` dapat ditulis (izin 755). Jangan pakai 777.
6. Aktifkan HTTPS/SSL jika tersedia di panel hosting, lalu uji masuk dengan akun demo.
7. Setelah semuanya berjalan: ekspor (backup) database dari phpMyAdmin dan simpan.

Cek cepat bahwa file sensitif tidak bisa diunduh: buka `https://alamat-anda/database_lengkap.sql` dan
`https://alamat-anda/config.php`. Keduanya harus menghasilkan 403/404, bukan file atau halaman isi.

### Keamanan yang sudah tertanam

- Password di-hash (`password_hash`), semua form memakai token CSRF, query memakai prepared statements.
- Cookie sesi `HttpOnly` + `SameSite=Lax` (+ `Secure` otomatis saat HTTPS); header `X-Content-Type-Options`,
  `X-Frame-Options`, dan `Referrer-Policy` dikirim di setiap halaman.
- Pesan error PHP tidak ditampilkan ke pengunjung; jika database gagal tersambung, pengunjung hanya melihat pesan umum (HTTP 503).
- `.htaccess` memblokir unduhan `.sql`, `.md`, `.py`, `config.php`, `inc.php`, dan listing folder; folder `uploads/` tidak mengeksekusi skrip.
- Reset password bersifat simulasi (tautan tampil di layar), sehingga **hanya berlaku untuk akun Tamu biasa**.
  Akun demo (`@demo.com`), resepsionis, dan admin tidak bisa direset lewat fitur ini.

### Catatan tentang akun demo di server publik

Akun demo sengaja dipublikasikan (password `password`), jadi siapa pun bisa masuk, termasuk sebagai admin.
Karena itu: jangan simpan data pribadi sungguhan, simpan backup database, dan setelah penilaian selesai ganti
password akun demo atau nonaktifkan situs. Untuk memulihkan data demo: hapus semua tabel di phpMyAdmin
(pilih semua > Drop), lalu impor ulang `database_lengkap.sql`.

## Catatan GitHub

`config.php` ada di `.gitignore` (menyimpan password database). Setelah `git clone`, salin
`config.example.php` menjadi `config.php` lalu sesuaikan. Sebelum `git push`, jalankan `git status`
dan pastikan `config.php` tidak muncul. Jika password database pernah ter-commit, anggap sudah bocor: ganti
password di panel hosting. Menghapus file dari commit terbaru saja tidak cukup karena riwayatnya masih tersimpan.

## Struktur folder

```
index.php, detail.php, book.php, bayar.php, my.php, ...   halaman publik & tamu
staff/                                                    halaman front desk
admin/                                                    halaman admin
assets/                                                   CSS, JS, gambar
uploads/                                                  foto galeri (harus dapat ditulis)
inc.php, config.php                                       fungsi inti & konfigurasi
database_lengkap.sql                                      skema + data demo (satu file)
```

## Sumber data demo

Dataset *Hotel Booking Demand* (Antonio, de Almeida & Nunes, 2019, CC BY 4.0), diolah untuk aplikasi ini.

## Hak cipta

© 2026 Titan Faranzano. Seluruh hak dilindungi.

Kode ini dipublikasikan sebagai bukti karya pribadi (UAS Pemrograman Web) dan untuk dilihat atau dipelajari. Penyalinan, penggunaan ulang, atau distribusi memerlukan izin tertulis dari pemilik. Data pada database demo bersifat fiktif dan sintetis, bersumber dari sampel dataset Hotel Booking Demand (Antonio dkk., 2019, CC BY 4.0).
