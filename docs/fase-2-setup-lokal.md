# Fase 2 — Setup lokal dan database Jember Mart

## Persyaratan

- PHP 8.2 atau lebih baru yang kompatibel dengan `composer.json`. Aktifkan ekstensi `intl`, `mbstring`, `mysqli`, dan `fileinfo` di PHP CLI serta PHP Apache.
- Composer 2 dan database MySQL 8 atau MariaDB yang mendukung InnoDB dan kolom JSON.
- XAMPP atau Laragon. Jalankan database dari panel aplikasi lokal.

## Konfigurasi

Jalankan perintah berikut dari root proyek. Jika `php` atau `composer` belum tersedia di PowerShell, gunakan terminal Laragon atau arahkan `PATH` ke PHP dan Composer yang akan dipakai.

```powershell
php -v
composer install
if (-not (Test-Path -LiteralPath .env)) { Copy-Item -LiteralPath env -Destination .env }
```

Jika `.env` sudah ada, gunakan file tersebut dan sesuaikan nilai yang diperlukan. Isi `database.default.hostname`, `database.default.port`, `database.default.database`, `database.default.username`, dan `database.default.password` sesuai instalasi database lokal. Nilai awal pada `env` memakai `127.0.0.1:3306`, database `jembermart`, dan akun `root` untuk lingkungan pengembangan. Gunakan kredensial database yang berlaku pada komputer Anda.

Buat database kosong melalui phpMyAdmin atau klien SQL. Jalankan perintah ini sekali untuk database yang akan dipakai proyek.

```sql
CREATE DATABASE jembermart CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
```

## Migration dan data awal

```powershell
php spark migrate
php spark migrate:status
php spark db:seed ContentSeeder
```

`migrate:status` menampilkan 13 migration aplikasi. `ContentSeeder` menambahkan tiga kategori awal, nama tampilan perusahaan, konten beranda, dan masing-masing satu contoh produk dan layanan berstatus nonaktif. Seeder mempertahankan nilai yang telah diedit saat dijalankan kembali. Informasi resmi seperti sejarah, alamat, kontak, dan promo diisi melalui modul konten pada fase berikutnya.

Untuk membuat akun awal Super Admin, isi nilai berikut di `.env` dengan nama, email, dan kata sandi Anda. Kata sandi harus memiliki minimal 12 karakter dan maksimal 72 byte.

```dotenv
jembermart.admin.name = 'Administrator'
jembermart.admin.email = ''
jembermart.admin.password = ''
```

```powershell
php spark db:seed BootstrapAdminSeeder
```

Simpan kata sandi di tempat penyimpanan kredensial Anda, lalu hapus `jembermart.admin.password` dari `.env` setelah seeder selesai. Database menyimpan hash kata sandi. Seeder mempertahankan akun yang sudah terdaftar dengan email tersebut. Login admin mulai tersedia di Fase 6.

## Menjalankan localhost

Untuk mengecek starter CI4, gunakan Spark dan buka `http://localhost:8080/`.

```powershell
php spark serve --host localhost --port 8080
```

Untuk Apache XAMPP atau Laragon, arahkan `DocumentRoot` dan blok `<Directory>` virtual host ke folder `public/`. Sesuaikan path berikut dengan lokasi proyek, lalu set `app.baseURL` di `.env` ke URL virtual host dengan slash di akhir.

```apache
<VirtualHost *:80>
    ServerName jembermart.test
    DocumentRoot "C:/laragon/www/jembermart/public"
    <Directory "C:/laragon/www/jembermart/public">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

Aktifkan `mod_rewrite`, arahkan `jembermart.test` ke `127.0.0.1` pada konfigurasi hosts Windows jika belum diatur Laragon, dan restart Apache. Pada Fase 2 halaman `/` masih menampilkan halaman bawaan CI4.

## File dan tanggung jawab

| Lokasi | Isi |
| --- | --- |
| `env` | Templat pengaturan lokal, MySQLi, UTC, dan kredensial bootstrap. |
| `app/Config/Database.php` | Pengaturan koneksi dan mode SQL ketat untuk database utama. |
| `app/Database/JemberMartMigration.php` | Definisi PK, timestamp, dan pembuatan tabel InnoDB yang digunakan bersama. |
| `app/Database/Migrations/` | Satu migration per tabel, dengan urutan relasi dan metode rollback. |
| `app/Database/Seeds/ContentSeeder.php` | Kategori dan konten awal yang dapat dijalankan ulang. |
| `app/Database/Seeds/BootstrapAdminSeeder.php` | Bootstrap akun Super Admin dengan email dan kata sandi dari `.env`. |

Gunakan database uji tersendiri saat memeriksa `php spark migrate:rollback`. Rollback menghapus tabel dan data dari batch yang dipilih.

## Hasil verifikasi Fase 2

Pemeriksaan sintaks PHP lolos. SQL yang dihasilkan oleh CI4 dijalankan pada MySQL 8.0.30 terisolasi. Pemeriksaan mencakup 13 tabel InnoDB, nomor registrasi unik, foreign key gabungan foto dan penawaran, seeder yang mempertahankan hasil edit serta hash admin, dan rollback yang menghapus semua tabel aplikasi. Jalur Spark ke database melalui TCP belum terverifikasi karena lingkungan pengujian menolak koneksi localhost. Apache XAMPP dan MariaDB belum dijalankan pada verifikasi ini.

Rujukan teknis mencakup [migration CI4](https://codeigniter.com/user_guide/dbmgmt/migration.html) dan [Database Forge CI4](https://codeigniter.com/user_guide/dbmgmt/forge.html).
