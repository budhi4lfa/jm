# Laporan pengujian — Fase 8

Tanggal verifikasi: **12 November 2026**. Lingkungan: Windows/Laragon, PHP 8.3.36, CodeIgniter 4.7.6, PHPUnit 10.5.66. Driver MySQLi menggunakan layanan MySQL lokal; tes otomatis utama dan HTTP memakai SQLite terisolasi.

| Pemeriksaan | Hasil |
| --- | --- |
| PHPUnit seluruh suite | **28 tes, 168 assertion, lulus**. |
| MySQL integrasi | **14 pemeriksaan lulus**; schema uji bernama acak dihapus oleh runner. |
| HTTP sesi nyata | Login, pergantian ID sesi, dashboard, dokumen privat, kepemilikan dokumen, dan header no-store lulus. |
| HTTP unggahan | Multipart gambar, publikasi promo, media nonaktif, MIME palsu, berkas terlalu besar, dan batas POST PHP lulus. |
| HTTP vendor | Dua produk, foto tersimpan, back/forward, dokumen wajib, consent, submit idempoten, tracking email, kode revisi, scope revisi, penggantian dokumen, persetujuan admin, dan pemisahan catatan lulus. |
| HTTP keamanan | CSRF, error tanpa data POST/kredensial, header respons, dotfile, serta throttling login lulus. |
| Mode produksi QA | Skenario HTTP lengkap dan CSP lulus. Hanya HTTPS redirect dan cookie Secure dinonaktifkan secara eksplisit pada router QA karena koneksi loopback memakai HTTP; default aplikasi produksi tetap aman. |
| Composer audit locked | Tidak ditemukan security vulnerability advisory saat dijalankan. |
| Pemeriksaan instalasi lokal | Ekstensi, writable, 13 tabel aplikasi, migration versi, dan Super Admin aktif lulus. |
| Sintaks | Berkas PHP diperiksa dengan `php -l`; JS admin dengan `node --check`; startup PowerShell dengan parser PowerShell. |
| Browser | Halaman error privat dan pembukaan formulir vendor pada mode produksi QA berhasil. Pemeriksaan desktop/ponsel modul admin juga tersedia pada Fase 7. |

## Perintah reproduksi

Gunakan PHP proyek yang mempunyai intl, mbstring, fileinfo, mysqli, dan SQLite3. Contoh Terminal Laragon:

```powershell
php -d extension=sqlite3 vendor/phpunit/phpunit/phpunit --no-coverage
python scripts/test-admin-http.py
python scripts/test-admin-http.py --production
php scripts/test-mysql.php
php spark app:check
composer audit --locked
```

Runner HTTP menerima `--php` dan `--port` untuk instalasi selain default Laragon. Ia memakai dua port loopback: port yang dipilih dan satu port berikutnya untuk pengujian batas POST. Seluruh file/sesi/cache uji berada di `build/admin-http-writable` dan database di `build/admin-http-test.sqlite`; keduanya dibersihkan setelah tes selesai. `--keep-server` menahan server untuk QA; buat `build/admin-http-stop` untuk berhenti dengan pembersihan.

Runner MySQL membaca konfigurasi koneksi lokal, membuat schema acak berawalan `jembermart_qa_`, lalu menghapus hanya schema yang berhasil dibuatnya sendiri. Akun MySQL pengujian memerlukan hak membuat/menghapus database. Jangan memakai runner ini untuk menguji pada akun runtime produksi yang dibatasi; jalankan pada lingkungan pengembangan/CI.

## Batas verifikasi

Hasil ini membuktikan skenario yang dijalankan pada lingkungan tersebut. Belum dilakukan uji beban banyak pengguna, penetration test pihak ketiga, sertifikasi kepatuhan, verifikasi TLS/domain produksi, atau pemulihan backup perusahaan yang sebenarnya. Pengaturan Apache/Nginx, TLS, user database, email eksternal, isi profil resmi, dan kapasitas hosting harus diverifikasi pada lingkungan tujuan.

Tidak ada akun uji yang ditambahkan ke database operasional. Tidak ada dokumen vendor, `.env`, log privat, atau sesi operasional yang disertakan dalam paket source.
