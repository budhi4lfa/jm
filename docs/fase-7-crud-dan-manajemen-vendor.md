# Fase 7 — CRUD dan manajemen pengajuan vendor

Fase ini melanjutkan aplikasi CI4 dari Fase 6. Seluruh menu menggunakan database dan filter peran yang sama dengan login sebelumnya. Desain mempertahankan sidebar merah, area kerja terang, tabel, serta form pada referensi desain admin.

## Menjalankan aplikasi

Migration `2026-11-12-100001_AddAdminRecordVersions` sudah diterapkan pada database MySQL lokal saat pengerjaan. Migration hanya menambahkan `record_version` pada tabel konten dan admin untuk mendeteksi perubahan bersamaan.

Jika menyalin kode ke instalasi lain, jalankan dari Terminal Laragon:

```powershell
php spark migrate
```

Gunakan server yang sudah berjalan, atau jalankan:

```powershell
.\scripts\start-local.ps1
```

Masuk lewat [login admin](http://localhost:8080/admin/login) menggunakan akun yang dibuat pada fase sebelumnya. Untuk instalasi baru yang belum memiliki admin, gunakan `start-local.ps1 -BootstrapAdmin` sesuai panduan Fase 6. Tidak ada kata sandi admin bawaan baru pada database lokal.

## Modul yang tersedia

| Menu | Route | Fungsi |
| --- | --- | --- |
| Pengajuan Vendor | `/admin/pengajuan-vendor` | Cari nomor registrasi, perusahaan, email; filter status dan tanggal WIB; pagination 15 data. |
| Detail vendor | `/admin/pengajuan-vendor/detail/{id}` | Identitas perusahaan, produk, foto, dokumen, catatan publik/internal, status, serta riwayat. |
| Homepage | `/admin/homepage` | CRUD hero beranda, CTA vendor, keunggulan, hero promo, dan hero layanan. |
| Kategori Produk | `/admin/kategori` | CRUD kategori, gambar, urutan, dan status aktif. |
| Produk Unggulan | `/admin/produk` | CRUD produk, kategori, foto, urutan, status aktif, dan penanda unggulan. |
| Promo | `/admin/promo` | CRUD judul, deskripsi, banner, periode WIB, dan status aktif. |
| Tentang Kami | `/admin/tentang` | Edit profil utama, sejarah, visi, misi, nilai, alamat, kontak, koordinat, logo, dan foto. |
| Layanan | `/admin/layanan` | CRUD layanan, ikon Bootstrap, gambar, urutan, dan status aktif. |
| Akun Admin | `/admin/admin-users` | Tambah/edit akun, ganti kata sandi, atur peran, dan nonaktifkan akun. |

Profil perusahaan tetap satu record `main` karena dipakai bersama navbar, footer, dan halaman Tentang Kami. Profil diperbarui tanpa penghapusan. Akun admin dinonaktifkan tanpa dihapus agar referensi riwayat dan aktivitas tetap utuh.

## Alur pemeriksaan vendor

1. Buka detail pengajuan berstatus **Menunggu Review**, pilih **Sedang Ditinjau**, lalu simpan.
2. Periksa data, foto, dan dokumen. Dokumen diambil dari penyimpanan non-public melalui route yang memeriksa hak akses dan kepemilikan dokumen pada pengajuan.
3. Pilih **Perlu Revisi**, **Disetujui**, atau **Ditolak**. Alasan publik wajib diisi untuk revisi dan penolakan.
4. Untuk revisi, pilih identitas perusahaan, produk/foto produk, atau jenis dokumen yang harus diperbaiki. Target ini langsung digunakan portal revisi Fase 5.
5. Setelah vendor mengirim perbaikan, status kembali menjadi **Sedang Ditinjau**. Riwayat tetap memuat permintaan revisi dan pengiriman ulang vendor.

Keputusan disetujui/ditolak mengakhiri proses. Saat perlu revisi, admin dapat mengembalikan pengajuan ke sedang ditinjau untuk membatalkan permintaan revisi. Perubahan status, riwayat, kenaikan versi, dan aktivitas disimpan dalam satu transaksi. Form lama ditolak apabila admin lain atau vendor sudah memperbarui pengajuan.

Catatan untuk vendor muncul di cek status setelah verifikasi vendor. Catatan internal hanya muncul dalam detail admin. File dan riwayat pengajuan vendor tidak memiliki tombol hapus untuk menjaga jejak pemeriksaan.

## Mengelola konten

- Hero dan CTA memakai kunci item `main`; keunggulan memakai kunci unik seperti `pelayanan`. Kombinasi bagian/kunci dan slug tidak boleh duplikat.
- Gambar menerima JPG, PNG, WebP maksimal 3 MB, memeriksa isi MIME dan dimensi, kemudian memakai nama acak di `writable/uploads/media`.
- Banner promo wajib tersedia. Periode diisi dalam WIB dan disimpan sebagai UTC; promo publik tampil hanya saat aktif dan berada dalam periode tersebut.
- Gambar konten nonaktif masih bisa dipratinjau oleh editor melalui route admin, tetapi tidak dilayani melalui route media publik.
- Kosongkan input gambar untuk mempertahankan gambar, centang hapus gambar untuk melepasnya, atau pilih berkas baru untuk mengganti. Jika validasi gagal, berkas harus dipilih ulang.
- Kategori yang masih digunakan produk publik atau produk vendor tidak dapat dihapus. Gunakan nonaktif atau pindahkan produk publik ke kategori lain.
- Gambar lama yang sudah dilepas dari record tidak langsung dihapus dari disk untuk menghindari penghapusan berkas yang mungkin masih dirujuk. Pembersihan berkas yatim merupakan pekerjaan pemeliharaan terpisah.

## Peran dan akun

| Peran | Pengajuan/dokumen | Konten | Akun admin |
| --- | --- | --- | --- |
| Super Admin | Ya | Ya | Ya |
| Peninjau Vendor | Ya | Tidak | Tidak |
| Editor Konten | Tidak | Ya | Tidak |

Seluruh akses GET dan POST diperiksa server. Form perubahan memakai CSRF. Kata sandi baru minimal 12 karakter, maksimal 72 byte, dikonfirmasi dua kali, dan disimpan sebagai hash. Kosongkan kata sandi pada form edit untuk mempertahankannya. Penyimpanan akun menaikkan `session_version` agar sesi sebelumnya berakhir. Peran/status aktif akun sendiri tidak dapat diubah, dan Super Admin aktif terakhir dilindungi. Perubahan hak akses diserialkan menggunakan kunci baris pada MySQL.

## File dan fungsi

| File / kelompok | Fungsi |
| --- | --- |
| `app/Config/AdminContent.php` | Definisi modul, field, label, jenis input, dan aturan validasi yang diizinkan. |
| `app/Config/Routes.php` | Route pengelolaan dan filter `adminAuth:vendor/content/admin_users`. |
| `app/Controllers/Admin/Manage.php` | Render layout, identitas admin, pembacaan input, dan versi form. |
| `app/Controllers/Admin/Content.php` | Daftar, tambah/edit, validasi unggahan, pratinjau privat, konfirmasi dan proses hapus konten. |
| `app/Controllers/Admin/Vendors.php` | Filter pengajuan, detail, pembaruan status, dan unduhan dokumen. |
| `app/Controllers/Admin/Accounts.php` | Daftar dan form akun admin tanpa mengekspos hash/kata sandi. |
| `app/Models/AdminContentModel.php`, `AdminVendorModel.php` | Query konten/pengajuan, filter, pagination, dan relasi detail. |
| `app/Models/AdminDashboardModel.php` | ID pengajuan pada ringkasan untuk tautan detail. |
| `app/Services/AdminWrite.php` | Transaksi serta pencatatan aktivitas yang ikut rollback jika gagal. |
| `app/Services/AdminContent.php` | Validasi konten, unggahan, keunikan, relasi, versi, serta simpan/hapus. |
| `app/Services/AdminVendorReview.php` | Aturan perpindahan status, target revisi, riwayat, dan versi pengajuan. |
| `app/Services/AdminAccounts.php` | Validasi akun, hashing, pencabutan sesi, dan perlindungan Super Admin. |
| `app/Database/Migrations/2026-11-12-100001_AddAdminRecordVersions.php` | Kolom versi untuk admin dan enam tabel konten. |
| `app/Database/JemberMartMigration.php` | Tetap memakai InnoDB pada MySQL; mengabaikan atribut engine pada database tes SQLite. |
| `app/Views/Admin/`, `app/Views/Layouts/admin.php` | Form, daftar, detail, pagination, navigasi peran, dan notifikasi. |
| `public/assets/css/admin.css`, `public/assets/js/admin.js` | Form responsif, pratinjau gambar, indikator penyimpanan, target revisi, menu ponsel, konfirmasi kata sandi. |
| `tests/feature/AdminManagementTest.php` | Tes integrasi modul admin, transaksi status/revisi, publikasi, peran, CSRF, akun, dan konflik versi. |
| `scripts/test-admin-http.py`, `tests/_support/admin_http_*.php` | Login dan multipart HTTP nyata pada database SQLite terisolasi, dengan pembersihan data uji. |

Kode lengkap seluruh file fase ini tersedia dalam [lampiran kode](fase-7-kode-lengkap.md). Paket source juga memuat aplikasi, dependency lockfile, aset, dan panduan instalasi; tidak memuat `.env`, dependency `vendor`, dokumen vendor, atau sesi lokal.

## Verifikasi

Hasil akhir: **22 tes, 126 assertion lulus**, ditambah pengujian HTTP nyata berikut:

- Login dan dashboard menggunakan sesi web nyata.
- Dokumen privat dapat diunduh admin; pengunjung anonim diarahkan ke login; ID dokumen di luar pengajuan menghasilkan 404.
- Gambar multipart dipindahkan oleh `move_uploaded_file`, disimpan, dan ditampilkan melalui promo publik.
- Isi berkas palsu dan unggahan melebihi 3 MB ditolak.
- Media promo nonaktif ditolak dari publik namun tersedia pada CMS.
- POST tanpa CSRF ditolak.
- Tampilan detail pengajuan dan form CMS diperiksa di browser pada desktop dan lebar 390 px; menu ponsel dan pilihan target revisi bekerja.
- Migration tambahan berhasil diterapkan pada MySQL lokal. Uji fungsional otomatis memakai SQLite terisolasi; pengujian beban atau konkurensi banyak koneksi MySQL belum dilakukan.

Perintah tes dari Terminal Laragon:

```powershell
php -d extension=sqlite3 vendor/phpunit/phpunit/phpunit --no-coverage
python scripts/test-admin-http.py --php "C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe"
```

Jika SQLite sudah dimuat oleh PHP, hilangkan `-d extension=sqlite3` dari perintah PHPUnit. Skrip HTTP memakai SQLite yang tersedia di distribusi PHP Laragon. `--keep-server` dapat digunakan untuk QA browser pada port 8087; buat berkas `build/admin-http-stop` untuk mengakhiri server dengan pembersihan otomatis. Setelah interupsi paksa, pastikan server QA berhenti lalu jalankan `python scripts/test-admin-http.py --cleanup`. Skrip tidak mengubah `.env` dan tidak menambahkan akun uji ke MySQL lokal.

Fase 8 tetap menjadi tahap berikutnya untuk audit integrasi menyeluruh, pengujian tambahan, hardening produksi, dan dokumentasi akhir.
