# Jember Mart — Instalasi dan operasional

## Pengaturan laptop ini — 8 Desember 2026

Alamat utama: **http://localhost:8080/**. Login admin: **http://localhost:8080/admin/login**. Simpan alamat ini sebagai bookmark. Setelah masuk Windows, Laragon dijalankan di latar belakang; tunggu beberapa saat sampai Apache/MySQL siap. Port 8080 dilayani langsung oleh Apache, tanpa server PHP manual. Port 80 juga tetap tersedia. Jika Laragon sengaja ditutup, gunakan `Jalankan Jember Mart.cmd` untuk membuka kembali website.

Startup untuk pengguna Windows saat ini terdaftar pada `HKCU\Software\Microsoft\Windows\CurrentVersion\Run`, nama `JemberMartLaragon`. Entri menjalankan Windows PowerShell tersembunyi dengan `scripts/start-apache-local.ps1`. Script memastikan preferensi `AutoStart=1` dan `MinimizeWhenRun=1` sebelum membuka Laragon jika belum berjalan. Preferensi `RunAtStartup` bawaan tidak dipakai; startup dikelola oleh entri Windows khusus tersebut. Tidak ada pemasangan service Windows tambahan, penonaktifan UAC, atau perubahan kata sandi.

Alamat utama mengikuti URL pada screenshot pengguna, `localhost:8080`. Apache mendengarkan 8080 hanya pada `127.0.0.1` dan `::1`. Virtual host memakai `ServerName localhost` dan `DocumentRoot C:/laragon/www/jembermart/public`; nama file konfigurasi tetap `C:\laragon\etc\apache2\sites-enabled\jembermart.test.conf`. Pemetaan domain lama dipertahankan hanya sebagai alias kompatibilitas. Semua tautan aplikasi serta peluncur memakai `http://localhost:8080/`. Awalan `auto.` dihilangkan agar konfigurasi tidak ditimpa Laragon. Salinan konfigurasi ada di `scripts/jembermart-apache.conf`.

`Require local` membatasi akses website ini ke komputer lokal. Folder proyek di luar `public` ditolak juga saat dibuka lewat `localhost/jembermart/`. Dotfile dan jalur internal app/vendor/writable/build/scripts ditolak secara eksplisit. Batas PHP khusus virtual host: unggahan 5 MB, total POST 48 MB, 24 berkas, 2000 variabel input; konfigurasi PHP aplikasi lain dipertahankan. `.env` hanya diubah pada `app.baseURL`. Database, akun, hak akses, isi konten, serta alur vendor tidak diubah dan tidak disemai ulang.

Hasil pemeriksaan:

- Pada alamat localhost:8080: tujuh halaman publik/login merespons 200; tujuan form login juga localhost:8080/admin/login; lima jalur internal merespons 403; peluncur startup berhasil memeriksa port 8080. Login melalui port 80 juga tetap merespons 200.
- Apache `-t`: Syntax OK; hanya satu virtual host Jember Mart aktif.
- 24 pemeriksaan HTTP lulus: halaman publik, Layanan/pengajuan, Cek Status, formulir login, pengalihan dashboard anonim, CSS/JS/gambar, CSRF tanpa token, serta penolakan file internal pada domain baru dan localhost.
- Browser: beranda dan formulir login tampil; gambar termuat; form mengarah ke domain baru; tidak ada referensi port 8080 pada aset atau navigasi halaman yang diuji.
- Perintah startup Windows berhasil dijalankan dua kali tanpa menggandakan Apache/MySQL, lalu diuji lagi setelah alamat utama memakai 8080. Entri startup terdaftar dan tidak ditemukan tanda dinonaktifkan di StartupApproved. Listener 8080 dimiliki Apache pada alamat loopback; tidak ada server PHP CLI yang diperlukan.
- `php spark app:check`: ekstensi, direktori writable, tabel aplikasi, migration, dan Super Admin aktif lolos. MySQL tetap menggunakan proses yang sama selama perubahan Apache.
- Restart Windows penuh serta login memakai kata sandi akun asli belum diuji. Pengujian login mencakup tampilan, tujuan form, proteksi dashboard anonim, dan CSRF. Tidak ada password yang direset atau akun uji yang dibuat.

File proyek yang diubah: `.env`, `Jalankan Jember Mart.cmd`, `scripts/start-apache-local.ps1`, `scripts/jembermart-apache.conf`, `README.md`, dan dokumen ini. Pengaturan di luar proyek: virtual host khusus, preferensi AutoStart/MinimizeWhenRun pada `C:\laragon\usr\laragon.ini`, serta satu entri startup HKCU. Tidak ada perubahan pada konfigurasi virtual host proyek lain. Cadangan konfigurasi lama ada di `build/apache-local-backup/`, di luar web root dan sudah diuji tidak dapat diakses lewat HTTP. Log peluncur: `build/apache-startup.log`; log Apache khusus: `writable/logs/apache-error.log`.

Untuk membatalkan startup otomatis, hapus hanya entri `JemberMartLaragon` pada registry Run pengguna tersebut. Pengaturan ini khusus laptop dan lokasi folder saat ini; jika folder proyek atau Laragon dipindahkan, perbarui jalur virtual host dan entri startup terlebih dahulu.

Dasar konfigurasi virtual host khusus mengikuti [dokumentasi Laragon Pretty URLs](https://laragon.org/docs/pretty-urls), yang menyarankan menghapus awalan `auto.` untuk konfigurasi yang dikelola sendiri.

## Kebutuhan

- PHP 8.2 atau lebih baru; ekstensi intl, mbstring, fileinfo, mysqli, json.
- MySQL atau MariaDB dengan InnoDB dan dukungan JSON.
- Composer 2. Dependency dipasang dari `composer.lock`.
- SQLite3 untuk tes otomatis terisolasi; Python 3.9+ untuk runner HTTP. Keduanya tidak diperlukan untuk melayani aplikasi produksi MySQL.
- Apache dengan mod_rewrite, atau Nginx/PHP-FPM. PHP built-in digunakan hanya untuk pengembangan lokal.

## Instalasi baru pada Laragon atau XAMPP

1. Ekstrak source ke folder proyek, contoh `C:\laragon\www\jembermart` atau `C:\xampp\htdocs\jembermart`.
2. Aktifkan Apache dan MySQL. Pilih PHP minimal 8.2.
3. Pasang dependency:

```powershell
composer install
```

4. Salin `env` menjadi `.env`. Buat database `jembermart` dengan charset `utf8mb4`; isi hostname, port, database, username, dan password pada `.env`. Untuk Laragon lokal bawaan, script startup dapat membuat database ketika `.env` belum ada. Konfigurasi XAMPP mengikuti akun MySQL setempat.
5. Jalankan:

```powershell
php spark migrate
php spark db:seed ContentSeeder
```

6. Buat akun Super Admin awal dengan prompt tanpa menyimpan password ke source:

```powershell
.\scripts\start-local.ps1 -BootstrapAdmin
```

Untuk XAMPP atau PHP yang tidak terdeteksi otomatis:

```powershell
.\scripts\start-local.ps1 -PhpPath 'C:\xampp\php\php.exe' -BootstrapAdmin
```

Jika PowerShell memblokir eksekusi script, gunakan perintah terbatas pada proses berikut dari CMD/Terminal Laragon:

```cmd
powershell -NoProfile -ExecutionPolicy RemoteSigned -File "C:\laragon\www\jembermart\scripts\start-local.ps1" -BootstrapAdmin
```

Script meminta email dan password, menerapkan migration/seeder, lalu menyalakan server loopback. Tidak ada password admin default. Pada pemakaian berikutnya hilangkan `-BootstrapAdmin`. Gunakan `-Port 8081` bila 8080 digunakan server lain.

7. Buka URL yang dicetak terminal, biasanya `http://127.0.0.1:8080/` dan `/admin/login`. Gunakan hostname yang sama selama mengisi formulir agar cookie sesi tetap konsisten.

8. Jalankan `php spark app:check` dari terminal PHP proyek. Output batas unggahan CLI dapat berbeda dari web; periksa konfigurasi SAPI Apache/FPM yang melayani website.

## Apache dan XAMPP

`DocumentRoot` harus menunjuk langsung ke `public/`. Contoh virtual host lokal:

```apache
<VirtualHost *:80>
    ServerName jembermart.test
    DocumentRoot "C:/laragon/www/jembermart/public"
    <Directory "C:/laragon/www/jembermart/public">
        AllowOverride All
        Require local
        Options -Indexes
    </Directory>
</VirtualHost>
```

Tambahkan pemetaan hosts lokal bila diperlukan, lalu isi `app.baseURL = 'http://localhost/'`. Pada XAMPP ganti path sesuai lokasi proyek. Pastikan mod_rewrite aktif. Jangan arahkan web root ke folder yang memuat `.env`, `app`, `vendor`, atau `writable`.

Atur `php.ini` SAPI web:

```ini
upload_max_filesize = 5M
post_max_size = 48M
max_file_uploads = 24
max_input_vars = 2000
display_errors = Off
display_startup_errors = Off
expose_php = Off
```

Restart Apache/FPM setelah mengubah `php.ini`. File `public/.user.ini` menyediakan batas upload untuk FPM/FastCGI; perubahan `.user.ini` dapat menunggu interval cache PHP. Pada development, framework masih menyediakan debugging halaman publik; formulir privat menggunakan error umum.

## Produksi

1. Siapkan domain dan sertifikat TLS. Salin `env.production` menjadi `.env` hanya di server tujuan dan ganti seluruh placeholder.
2. Gunakan akun database aplikasi khusus dengan hak yang diperlukan. Jalankan migration dengan akun deployment yang memiliki hak DDL; runtime sebaiknya tidak diberi hak membuat/menghapus database.
3. Pasang dependency produksi:

```powershell
composer install --no-dev --prefer-dist --optimize-autoloader
php spark migrate
php spark db:seed ContentSeeder
php spark app:check
```

4. Buat akun awal menggunakan variabel environment sementara dan `BootstrapAdminSeeder`, atau gunakan prompt startup di lingkungan lokal sebelum proses pemindahan yang terkontrol. Hapus variabel password setelah seeder selesai. Jangan menyimpan password bootstrap pada file konfigurasi yang dipublikasikan.
5. Atur web root ke `public/`, akses tulis hanya pada `writable/`, dan cegah listing direktori. Lindungi `.env`, backup, log, serta dokumen vendor dengan izin filesystem. Pada Linux, sesuaikan pemilik ke user proses PHP dan batasi izin; jangan gunakan chmod 777.
6. HTTPS dan cookie Secure aktif secara default saat `CI_ENVIRONMENT=production`. Pastikan `app.baseURL` memakai `https://`. Jika TLS diterminasi oleh reverse proxy, daftarkan hanya IP proxy yang dipercaya pada `Config\App::$proxyIPs` untuk menghindari redirect berulang.
7. Jika memakai Nginx, arahkan `root` ke public, gunakan `try_files $uri $uri/ /index.php?$query_string`, dan blokir dotfile. Contoh blok perlindungan:

```nginx
location ~ /\. { deny all; }
client_max_body_size 48m;
```

Konfigurasi fastcgi/PHP-FPM, TLS, certificate renewal, serta user layanan mengikuti server tujuan. Apache menggunakan `public/.htaccess` yang disertakan. Jangan melayani `tests/`, `scripts/`, atau `docs/` sebagai web root.

8. Isi nama, alamat, kontak, koordinat, visi/misi, produk, dan layanan resmi lewat CMS. Aktifkan hanya konten yang telah diperiksa. Promo membutuhkan banner serta periode yang valid.
9. Jangan mengunggah berkas berikut ke server: `.env` dan `env` dari laptop, `.git/`, `.claude/`, `build/`, `output/`, `tests/`, `scripts/`, `docs/`, serta isi `writable/session`, `writable/cache`, dan `writable/logs`. Header HSTS dikirim otomatis saat situs produksi dibuka lewat HTTPS.
10. Lakukan uji penerimaan: pengajuan baru, cek status, revisi, keputusan admin, unduhan privat, logout, dan masing-masing peran. Audit dependency secara berkala dengan `composer audit --locked`.

### Checklist hosting: domain harus ke `public/`

Domain harus menunjuk ke folder `public/`, bukan ke folder utama proyek. Di cPanel, pengaturannya biasanya bernama **Document Root** pada menu Domains. Contoh: `/home/akun/jembermart/public`. Jika hosting tidak mengizinkan Document Root diubah, tanyakan ke penyedia sebelum mengunggah proyek.

File `.htaccess` di folder utama adalah pengaman cadangan dan harus ikut diunggah. Jika domain salah diarahkan ke folder utama, Apache menjawab 403 untuk halaman depan, `.env`, dan `writable/`. Website memang tidak tampil sampai Document Root dibetulkan. Pengaman ini hanya berlaku di server yang membaca `.htaccess`. Nginx mengabaikannya, jadi `root` wajib benar.

Setelah online, buka alamat berikut dengan domain asli:

| Alamat | Hasil yang benar |
| --- | --- |
| `/` | Beranda tampil |
| `/.env` | 403 atau 404 |
| `/composer.json` | 403 atau 404 |
| `/writable/logs/` | 403 atau 404 |
| `/app/Config/Database.php` | 403 atau 404 |
| `/public/` | Bukan halaman beranda |

Jika `/.env` menampilkan isi file, matikan website, betulkan Document Root, lalu ganti semua password yang ada di `.env`.

### Scan virus dokumen vendor (ClamAV)

Fitur ini mati selama `vendorportal.clamavAddress` kosong. Untuk mengaktifkannya:

1. Pastikan server menjalankan ClamAV daemon (`clamd`) dan pembaruan definisinya (`freshclam`). Dokumentasi ClamAV menyarankan RAM 3 GiB atau lebih, jadi ini umumnya cocok untuk VPS. Untuk shared hosting, tanyakan apakah PHP boleh terhubung ke `clamd`.
2. Isi alamatnya di `.env` server, misalnya `vendorportal.clamavAddress = 'unix:///run/clamav/clamd.ctl'`. Lokasi socket mengikuti `LocalSocket` pada `clamd.conf`, dan user PHP harus boleh mengaksesnya.
3. Jika memakai `tcp://127.0.0.1:3310`, jangan buka port itu ke internet karena `clamd` tidak memakai login.
4. Jalankan `php spark app:check`. Baris "Pemindai virus ClamAV merespons" harus `[OK]`.
5. Uji dari form pengajuan dengan file PDF biasa.

Semua unggahan vendor, revisi, dan unggahan vendor oleh admin diperiksa sebelum disimpan. File yang terdeteksi ditolak. Jika `clamd` mati, unggahan juga ditolak sementara dan penyebabnya dicatat di `writable/logs`. Dokumen yang sudah tersimpan sebelum fitur aktif tidak diperiksa ulang.

Rujukan: [ClamAV](https://docs.clamav.net/), [pemindaian dan keamanan socket](https://docs.clamav.net/manual/Usage/Scanning.html).

### Batas penyimpanan berkas vendor

Semua berkas vendor (draf dan pengajuan) dibatasi total 5 GB supaya form publik tidak bisa memenuhi disk server. Unggahan juga berhenti jika ruang disk tersisa kurang dari 500 MB. Website dan admin tetap berjalan; hanya unggahan baru yang ditolak, dan penyebabnya dicatat di `writable/logs`.

Sesuaikan dengan kuota hosting di `.env` server, dalam byte. Contoh untuk 2 GB: `vendorportal.maxStorageBytes = 2147483648`. Isi angka yang lebih kecil dari kuota hosting. Jalankan `php spark app:check` untuk melihat pemakaiannya; statusnya menjadi `[PERIKSA]` setelah 80%. Satu jaringan dapat mengunggah sekitar 400 MB berkas vendor per hari; ubah dengan `vendorportal.uploadMegabytesPerDay` bila perlu.

## Backup dan pemulihan

Backup harus mencakup database **dan** seluruh `writable/uploads` karena database hanya menyimpan storage key dokumen. Simpan `.env` secara terpisah di penyimpanan rahasia. Tidak perlu menyalin sesi/cache; source dan `composer.lock` disimpan bersama versi rilis.

Untuk salinan yang konsisten, hentikan sementara penulisan aplikasi saat mengambil dump InnoDB dan salinan unggahan. Gunakan alat backup MySQL yang tersedia dengan opsi konsisten seperti `mysqldump --single-transaction`. Biarkan utilitas meminta password; hindari menuliskannya dalam command line atau repository. Simpan backup terenkripsi dengan akses terbatas dan kebijakan retensi perusahaan.

Pemulihan:

1. Pulihkan dump ke database tujuan yang benar dan pulihkan unggahan dengan struktur nama aslinya.
2. Pasang source/dependency versi yang cocok; isi `.env` untuk database tujuan dan pastikan web root serta izin direktori benar.
3. Bersihkan hanya cache dan sesi instalasi yang dipulihkan agar pengguna harus masuk lagi. Jangan menghapus `writable/uploads/vendor`.
4. Jalankan `php spark app:check`; verifikasi beberapa dokumen, produk, timeline, dan akun admin sebelum membuka kembali aplikasi.
5. Jalankan migration baru hanya setelah backup dan jalur upgrade versi telah ditinjau. Jangan menggunakan `migrate:refresh` pada database operasional.

Uji prosedur pemulihan pada lingkungan terpisah secara berkala. Runner MySQL uji memakai schema acak sendiri dan tidak merupakan backup aplikasi.

## Perawatan

- Berkas draf yang lebih tua dari 24 jam dibersihkan otomatis, paling sering sekali per jam, saat ada pengajuan baru dimulai. `php spark vendor:prune-drafts` menjalankan pembersihan yang sama secara manual. Dokumen pengajuan permanen tidak dihapus.
- Foto website yang lebih besar dari 1920 piksel diperkecil otomatis saat diunggah. `php spark media:optimize` memperkecil foto lama dan menyimpan berkas aslinya di `writable/uploads/media-asli`.
- Metadata foto website (lokasi GPS, kamera, penulis) dihapus otomatis saat diunggah tanpa mengurangi kualitas. Arah putar dan profil warna dipertahankan. Dokumen dan foto vendor tidak diubah. Jika pembersihan gagal, foto tetap tersimpan dan kegagalannya dicatat di log.
- Kelola retensi log, backup, dan dokumen sesuai kebijakan perusahaan. Log error dapat berisi konteks database dan harus diperlakukan sebagai data privat.
- Nonaktifkan akun admin yang tidak digunakan. Perubahan password/peran/status mengakhiri sesi lama.
- Peta menggunakan OpenStreetMap, dan stylesheet Bootstrap/ikon menggunakan jsDelivr. Akses internet diperlukan untuk aset eksternal tersebut; sediakan salinan lokal bila lingkungan hosting membatasinya.
- Form kontak menyimpan pesan ke menu admin Pesan Masuk (khusus Super Admin). Pesan baru tidak mengirim notifikasi email; balasan dikirim dari aplikasi email admin. Email otomatis untuk pengajuan baru, revisi, dan perubahan status hanya aktif setelah `email.fromEmail` dan pengaturan SMTP diisi pada `.env`; contohnya ada di `env.production`. Kode revisi tidak pernah dikirim lewat email.

## Masalah umum

| Gejala | Tindakan |
| --- | --- |
| Koneksi MySQL gagal | Aktifkan layanan, periksa port dan kredensial `.env`, lalu jalankan `app:check`. |
| Halaman tanpa aset atau cookie tidak konsisten | Gunakan hostname/baseURL yang sama; restart server dengan startup terbaru. |
| Status 413 | Kurangi total berkas atau sesuaikan batas PHP dan web server. Draf yang sudah disimpan tetap tersedia. |
| Dokumen di atas 2 MiB gagal | Pastikan `upload_max_filesize` SAPI web sudah 5M; CLI dan Apache dapat membaca php.ini yang berbeda. |
| Form kedaluwarsa / 403 | Buka ulang form untuk memperoleh token CSRF baru. Gunakan satu hostname; periksa masa sesi. |
| Produksi berulang redirect HTTPS | Periksa TLS dan daftar IP reverse proxy yang dipercaya. |
| Gambar promo tidak tampil | Periksa status aktif, periode WIB, storage file, serta akses ke route media. |
| Tes HTTP terinterupsi | Hentikan server QA, kemudian jalankan `python scripts/test-admin-http.py --cleanup`. |
