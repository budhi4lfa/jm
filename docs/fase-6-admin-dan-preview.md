# Fase 6 — Login dan dashboard admin

Login mengikuti layout dua panel merah dan putih pada halaman 13 PDF. Dashboard memakai sidebar merah, header akun, kartu statistik, dan area konten terang berdasarkan halaman 14. Statistik, grafik enam bulan, pencarian pengajuan terbaru, dan aktivitas mengambil data dari database.

## Jalankan dari komputer Windows

Aktifkan MySQL di panel Laragon, lalu jalankan PowerShell dari folder proyek. Untuk membuat akun Super Admin awal dan menjalankan website, gunakan perintah berikut.

```powershell
.\scripts\start-local.ps1 -BootstrapAdmin
```

Jika Windows PowerShell menampilkan `running scripts is disabled on this system`, jalankan perintah ini dari Terminal Laragon. `RemoteSigned` berlaku pada proses PowerShell yang menjalankan perintah tersebut.

```cmd
powershell -NoProfile -ExecutionPolicy RemoteSigned -File "C:\laragon\www\jembermart\scripts\start-local.ps1" -BootstrapAdmin
```

Masukkan email dan kata sandi saat diminta. Skrip menggunakan `.env` yang sudah ada. Jika `.env` belum ada, skrip mencoba membuat database `jembermart` dengan konfigurasi lokal bawaan dari `env`. Untuk port atau kredensial database berbeda, siapkan `.env` dan database dari [panduan Fase 2](fase-2-setup-lokal.md) terlebih dahulu.

- [Website publik](http://127.0.0.1:8080/)
- [Login admin](http://127.0.0.1:8080/admin/login)

Jalankan `.\scripts\start-local.ps1` tanpa parameter akun pada sesi berikutnya. Biarkan terminal terbuka saat website digunakan. Jika memakai Apache Laragon dengan virtual host `jembermart.test`, arahkan `DocumentRoot` ke `public/` dan isi `app.baseURL` di `.env` dengan `http://jembermart.test/`.

## Akses dan keamanan

| Peran | Dashboard |
| --- | --- |
| Super Admin | Statistik vendor dan konten, pengajuan terbaru, aktivitas admin. |
| Peninjau Vendor | Statistik serta pengajuan vendor dan aktivitas terkait. |
| Editor Konten | Statistik konten dan aktivitas terkait. |

Login memeriksa hash kata sandi dan akun aktif, membatasi percobaan, serta mengganti ID sesi. Sesi berakhir setelah 30 menit tanpa aktivitas atau delapan jam sejak login. Filter membaca kembali status, peran, dan `session_version` akun. Logout menggunakan POST dengan CSRF dan dicatat dalam aktivitas admin. Gunakan `adminAuth:vendor`, `adminAuth:content`, atau `adminAuth:admin_users` untuk route pengelolaan pada Fase 7.

## File implementasi

| File atau direktori | Fungsi |
| --- | --- |
| `app/Config/Routes.php` dan `Filters.php` | Route login, dashboard, logout, dan filter autentikasi. |
| `app/Filters/AdminAuthFilter.php` dan `app/Services/AdminSession.php` | Pemeriksaan peran, masa sesi, logout, dan pencegahan cache. |
| `app/Controllers/Admin/Login.php` dan `Dashboard.php` | Proses autentikasi, pembatasan percobaan, dan data dashboard. |
| `app/Models/AdminModel.php`, `AdminDashboardModel.php`, dan `AdminActivityModel.php` | Izin peran, statistik, pencarian, serta aktivitas. |
| `app/Views/Admin/`, `app/Views/Layouts/admin*.php`, dan `public/assets/` | Tampilan login dan dashboard, grafik, navigasi, serta kontrol tampilan kata sandi. |
| `scripts/start-local.ps1` | Menyiapkan database, menjalankan migration dan seeder, serta membuka server pengembangan pada loopback. |

## Verifikasi dan cuplikan

Delapan belas tes CI4 lulus dengan 270 assertion. Uji PHP CGI dengan SQLite terisolasi juga memverifikasi login, pergantian ID sesi, statistik, pencatatan aktivitas, logout, dan akses dashboard setelah logout. Paket Fase 6 memuat `preview/jembermart-fase-6-preview.html`, cuplikan HTML dari login dan dashboard yang dirender dengan data sintetis.

Spark melaporkan server pengembangan mulai, tetapi koneksi HTTP lokal tidak dapat dijangkau dari sesi ini. Klien MySQL lokal juga gagal terhubung dengan kode Windows 10013. Verifikasi Apache dan MySQL dilakukan setelah layanan aktif di komputer lokal.
