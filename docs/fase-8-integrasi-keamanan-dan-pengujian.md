# Fase 8 — Integrasi, keamanan, pengujian, dan dokumentasi akhir

Seluruh fase aplikasi lokal telah diintegrasikan: website publik, pengajuan vendor bertahap, cek status/revisi, autentikasi, dashboard, CRUD konten, dan manajemen vendor/admin. Informasi perusahaan yang belum tersedia tetap berupa placeholder yang dapat diperbarui dari CMS.

## Perbaikan fase ini

| Area | Hasil |
| --- | --- |
| Batas unggahan server | Filter menolak request di atas batas PHP atau 48 MiB dengan status 413 sebelum pemeriksaan CSRF. Draf yang sudah disimpan tetap tersedia. |
| Konfigurasi unggahan | Server lokal memakai upload 5 MiB, POST 48 MiB, 24 berkas, dan 2.000 variabel input. Batas aplikasi tetap foto 3 MiB, dokumen 5 MiB, total 40 MiB. |
| Error privat | Error admin/vendor/status tidak lagi menampilkan POST, cookie, atau trace database, termasuk pada mode development. Produksi menggunakan halaman error umum pada semua route. |
| CSRF kedaluwarsa | Respons 403 menampilkan petunjuk membuka ulang form secara konsisten, sehingga kegagalan menyimpan tidak tersembunyi di balik redirect. |
| Header respons | `nosniff`, larangan framing, `no-referrer`, pembatasan kamera/mikrofon/lokasi. Route privat diberi `no-store` dan `noindex`. |
| Produksi | HTTPS dan cookie Secure aktif secara default pada `production`. CSP membatasi script ke origin sendiri, stylesheet/font ke origin sendiri dan jsDelivr, serta peta ke OpenStreetMap. |
| Trace kredensial | Parameter kata sandi, data akun, draf pengajuan, dan draf revisi diberi atribut PHP `SensitiveParameter`. Log server tetap harus dilindungi karena dapat berisi konteks kesalahan database. |
| Form admin | Indikator simpan dan tombol kembali normal setelah navigasi Back/Forward; klik submit berulang dicegah pada sisi klien. |
| Server lokal | Router melindungi dotfile karena PHP built-in tidak membaca `.htaccess`. Startup mempertahankan baseURL loopback melalui environment PHP. |
| Pemeriksaan instalasi | `php spark app:check` memeriksa ekstensi, direktori, tabel, migration versi, admin aktif, dan pengaturan produksi tanpa mengubah data. |
| QA terisolasi | Database, file, cache pembatasan percobaan, dan sesi HTTP uji terletak di `build/`; dibersihkan saat tes selesai. |

## Hasil pengujian

Hasil akhir dan perintah reproduksi dicatat dalam [laporan pengujian](laporan-pengujian-fase-8.md).

Pengujian mencakup:

- Regresi seluruh modul admin, peran, CSRF, publikasi, pagination, hashing, sesi, dan konflik versi.
- Alur HTTP nyata: pengajuan dua produk, tombol kembali/lanjut, unggahan yang dipertahankan, dokumen wajib, persetujuan pernyataan, submit ganda, nomor registrasi, verifikasi email, revisi terbatas, dokumen pengganti, persetujuan admin, dan timeline publik.
- Pemisahan catatan internal; email vendor tetap terkunci saat revisi; dokumen lama ditandai nonaktif tetapi tetap tersedia untuk audit admin.
- Unggahan MIME palsu/berukuran berlebih ditolak. Media nonaktif dan dokumen privat tidak dapat diakses anonim.
- Rotasi ID sesi login, pembatasan percobaan login, masa idle/absolut sesi, dan akun nonaktif.
- Mode produksi terisolasi: CSP, error tanpa data privat, CSRF, dan penolakan request di atas batas PHP.
- MySQL asli pada schema uji acak: migration, seeder idempoten, hashing, pencabutan sesi, perlindungan Super Admin, rollback karena foreign key, konflik versi, scope JSON revisi, pemisahan catatan, CRUD layanan, dan kunci InnoDB antar dua koneksi.
- Composer audit pada dependency terkunci tidak menemukan advisory saat pengerjaan. Ini bukan jaminan bebas kerentanan di masa mendatang.

## File yang dibuat atau diubah

| File / kelompok | Fungsi |
| --- | --- |
| `app/Filters/RequestSafety.php`, `app/Config/Filters.php` | Batas ukuran request dan header keamanan. |
| `app/Debug/PrivateExceptionHandler.php`, `app/Config/Exceptions.php`, `app/Views/errors/html/request_error.php` | Respons error tanpa data privat. |
| `app/Config/App.php`, `Cookie.php`, `env.production` | Default HTTPS/cookie produksi dan template konfigurasi tanpa kredensial asli. |
| `app/Services/AdminSession.php`, `AdminAccounts.php`, `VendorSubmission.php`, `VendorRevision.php` | Redaksi parameter sensitif pada trace PHP. |
| `app/Commands/CheckInstallation.php` | Pemeriksaan instalasi hanya baca. |
| `public/.user.ini`, `public/.htaccess`, `scripts/start-local.ps1`, `scripts/local-router.php` | Batas runtime unggahan serta perlindungan dotfile untuk Apache dan server lokal. |
| `public/assets/js/admin.js` | Pemulihan state tombol setelah navigasi dan pencegahan submit ganda. |
| `tests/unit/RequestSafetyTest.php`, `tests/feature/AdminManagementTest.php` | Pengujian header, ukuran request, sesi, login, dan rollback. |
| `scripts/test-admin-http.py`, `tests/_support/admin_http_*.php` | Skenario HTTP lengkap dan isolasi writable/cache/sesi. |
| `scripts/test-mysql.php` | Pemeriksaan integrasi pada schema MySQL disposable. |
| `docs/instalasi-dan-operasional.md` | Panduan Laragon/XAMPP, produksi, backup, pemulihan, dan perawatan. |
| `docs/fase-8-kode-lengkap.md` | Kode lengkap file implementasi fase ini. |

Fase ini tidak memerlukan perubahan schema tambahan. Database MySQL lokal tetap menggunakan migration Fase 7; akun dan konten yang sudah ada dipertahankan.

## Penggunaan

1. Gunakan [login admin lokal](http://localhost:8080/admin/login) dan akun yang sudah tersedia.
2. Untuk mengaktifkan parameter unggahan baru, hentikan terminal server pengembangan yang lama lalu jalankan `scripts/start-local.ps1`. Sesi dan database tidak dihapus oleh startup.
3. Jika memakai Apache Laragon/XAMPP, atur PHP sesuai panduan instalasi lalu restart Apache. `.user.ini` dipakai oleh PHP-FPM/FastCGI, bukan Apache mod_php atau CLI.
4. Sebelum memindahkan ke hosting, isi domain/akun database pada `env.production`, siapkan TLS, dan jalankan pemeriksaan produksi. Aplikasi belum dipublikasikan ke hosting dari sesi ini.

Pengujian ini bukan uji beban, penetration test independen, atau validasi TLS server produksi. Sebelum digunakan untuk perusahaan, isi konten resmi serta jalankan pemeriksaan penerimaan dengan data perusahaan yang sah.
