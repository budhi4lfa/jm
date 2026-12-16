# Fase 4 — Pengajuan vendor Jember Mart

Portal mengikuti panduan, indikator tahap, panel formulir, dan konfirmasi pada halaman 7–11 PDF referensi. Tahap review ditambahkan sesuai kebutuhan proyek.

## Jalankan dan coba alurnya

1. Siapkan database, jalankan migration, dan isi kategori awal dari [panduan Fase 2](fase-2-setup-lokal.md).
2. Pastikan ekstensi `fileinfo` aktif dan proses PHP memiliki izin tulis pada `writable/session/` dan `writable/uploads/`. Arahkan Apache ke `public/`.
3. Buka [Pengajuan Vendor di localhost](http://localhost:8080/pengajuan-vendor) dan pilih **Mulai pengajuan**.
4. Isi identitas, tambahkan satu atau beberapa penawaran, unggah foto setiap penawaran dan dokumen persyaratan, lalu periksa ringkasan. Setujui pernyataan kebenaran data dan kirim.
5. Simpan nomor registrasi dan kode revisi dari halaman **Terima Kasih**. Pengajuan baru berstatus **Menunggu Review**. Cek status dan penggunaan kode revisi dikerjakan pada Fase 5.

Untuk menerima batas unggahan default, sesuaikan `php.ini` pada PHP yang melayani aplikasi. Restart Apache jika mengubah konfigurasinya.

```ini
file_uploads = On
upload_max_filesize = 5M
post_max_size = 48M
max_file_uploads = 20
```

## Aturan draf dan berkas

- Satu draf aktif disimpan per sesi selama dua jam sejak dibuat. Tombol **Kembali** pada tahap Produk dan Dokumen menyimpan isian serta unggahan yang valid sebelum berpindah. Draf dapat dibuka kembali dari browser yang sama.
- Maksimal 10 penawaran per pengajuan. Satu foto JPEG, PNG, atau WebP sampai 3 MiB diperlukan untuk tiap penawaran. Foto dari tahap Produk ikut ditampilkan pada tahap Dokumen dan Review.
- KTP penanggung jawab wajib sesuai aturan sementara. NIB, NPWP, profil perusahaan, sertifikat, dan dokumen pendukung bersifat opsional. Dokumen menerima PDF, JPEG, atau PNG sampai 5 MiB per file. Total unggahan maksimal 40 MiB. Batas ini tersedia di `app/Config/VendorPortal.php`.
- Gambar dapat dipratinjau. PDF yang sudah diunggah dibuka sebagai unduhan. Akses pratinjau membutuhkan sesi pemilik draf. Unggahan disimpan dengan nama acak di `writable/uploads/staging/`, lalu disalin ke `writable/uploads/vendor/` saat pengajuan dikirim.
- Identitas, produk, metadata dokumen, dan riwayat status awal disimpan dalam transaksi. Kunci unik pengiriman menjaga satu nomor registrasi untuk setiap draf. Kode revisi disimpan sebagai hash pada database. Halaman konfirmasi hanya tersedia pada sesi pengirim selama dua jam.
- Untuk membersihkan berkas sementara yang ditinggalkan, jalankan `php spark vendor:prune-drafts`. Dengan pengaturan bawaan perintah ini hanya memeriksa draf staging yang terakhir berubah lebih dari 24 jam lalu.

## Route dan file

| Route | Fungsi |
| --- | --- |
| `GET /pengajuan-vendor` | Panduan, akses mulai, dan lanjutkan draf. |
| `POST /pengajuan-vendor/mulai` | Membuat draf atau melanjutkan draf aktif. |
| `GET /pengajuan-vendor/tahap/{nomor}` | Membuka tahap yang sudah dapat diakses. |
| `POST /pengajuan-vendor/tahap/{nomor}` | Menyimpan data, menambah atau menghapus penawaran dan dokumen, atau kembali. |
| `GET /pengajuan-vendor/berkas/{token}` | Pratinjau gambar atau unduh PDF milik sesi draf. |
| `POST /pengajuan-vendor/submit` | Memeriksa ulang kelengkapan, mencatat persetujuan, dan menyimpan pengajuan. |
| `GET /pengajuan-berhasil` | Menampilkan nomor registrasi dan kode revisi kepada pengirim. |

| File atau direktori | Fungsi |
| --- | --- |
| `app/Config/VendorPortal.php`, `Routes.php`, `Security.php`, dan `Filters.php` | Batas portal, route, CSRF berbasis sesi, dan pengecualian toolbar debug untuk halaman sensitif. |
| `app/Controllers/Vendor/Application.php` | Alur dan akses berdasarkan sesi, pengelolaan draf, pratinjau, pengiriman, serta konfirmasi. |
| `app/Services/VendorForm.php` | Definisi kolom dan validasi data. |
| `app/Services/VendorFiles.php` | Pemeriksaan tipe dan ukuran berkas, penyimpanan privat, dan pembersihan staging. |
| `app/Services/VendorSubmission.php` dan `app/Models/VendorApplicationModel.php` | Transaksi, registrasi unik, riwayat awal, dan pencarian hasil berdasarkan kunci pengiriman. |
| `app/Commands/PruneVendorDrafts.php` | Perintah Spark untuk membersihkan staging yang kedaluwarsa. |
| `app/Views/Layouts/vendor.php`, `app/Views/Vendor/`, dan `public/assets/` | Layout, panduan, empat tahap, halaman sukses, CSS, serta JavaScript untuk pratinjau, indikator proses, dan salin kode. |

Halaman pengantar dari `app/Views/Public/vendor.php` digantikan oleh `app/Views/Vendor/index.php`.

## Verifikasi

Sebelas tes CI4 lulus dengan 136 assertion. Pengujian mencakup akses tahap, penyimpanan draf saat kembali, dua penawaran, penolakan berkas, sesi pemilik pratinjau, persetujuan, CSRF, rollback, dan pengiriman ulang. Uji PHP CGI terisolasi juga menjalankan sesi berkas dan unggahan multipart foto dan PDF hingga nomor registrasi serta arsip privat terbentuk. Pengujian memakai SQLite dan berkas sintetis. Pengujian dengan MySQL melalui Apache Laragon atau XAMPP masih perlu dilakukan pada instalasi lokal.

Rujukan teknis mencakup [unggahan CI4](https://www.codeigniter.com/user_guide/libraries/uploaded_files.html) dan [CSRF CI4](https://codeigniter.com/user_guide/libraries/security.html).
