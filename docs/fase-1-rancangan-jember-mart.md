# Fase 1 — Rancangan Sistem Jember Mart

Rancangan ini menjadi dasar implementasi Company Profile, portal pengajuan vendor, dan dashboard admin dalam satu aplikasi CodeIgniter 4. Workspace sudah berisi starter CI4 v4.7.6. Perintah `spark routes` berhasil dijalankan dengan PHP 8.3.30 dari Laragon dan menampilkan route bawaan `GET /`. Folder migration dan seeder masih berisi berkas penanda. Fase ini menghasilkan spesifikasi dan ERD. Implementasi dan pengujian database dimulai pada Fase 2.

## 1. Kebutuhan dan kriteria penerimaan

| Aktor | Kemampuan | Kriteria penerimaan |
| --- | --- | --- |
| Pengunjung | Membuka beranda, promo, tentang kami, dan layanan | Beranda menampilkan hero, produk pilihan, kategori, promo, keunggulan, ringkasan profil, dan CTA. Promo memiliki daftar dan detail. Konten publik mengambil data dari database dan mengikuti status tayang, urutan, atau periode sesuai jenis konten. |
| Calon vendor | Mengajukan perusahaan dan satu atau lebih produk atau layanan | Empat tahap mencakup identitas, penawaran, dokumen, dan pemeriksaan. Data dan berkas tetap tersedia saat kembali ke tahap sebelumnya. Kirim ulang permintaan yang sama menghasilkan nomor registrasi yang sama. Halaman sukses menampilkan nomor dan akses cek status. |
| Vendor terdaftar | Melihat status dan mengirim perbaikan | Nomor registrasi dan email memberi akses ke ringkasan, timeline, dan catatan yang ditujukan kepada vendor. Saat status Perlu Revisi, vendor membuka form perbaikan dengan kode revisi dan mengirim kembali data yang diizinkan. |
| Peninjau vendor | Menilai pengajuan | Peninjau dapat mencari berdasarkan nomor atau nama perusahaan, memfilter status dan rentang tanggal, membaca detail, melihat foto, mengunduh dokumen, serta mencatat keputusan dan riwayat. |
| Editor konten | Mengelola konten publik | Editor dapat mengelola hero, keunggulan, CTA, produk pilihan, kategori, promo, profil perusahaan, dan layanan. Publikasi muncul pada halaman terkait. |
| Super Admin | Mengelola akun dan mengawasi sistem | Super Admin memiliki akses semua modul, dapat menambah, mengedit, mengubah kata sandi, menonaktifkan akun, dan menetapkan peran. Sistem mempertahankan minimal satu Super Admin aktif. |

Dashboard menampilkan total pengajuan, jumlah tiap status, grafik jumlah masuk per bulan, daftar pengajuan terbaru, aktivitas admin, dan pintasan. Isi dashboard mengikuti hak akses. Peran awal adalah `super_admin`, `reviewer`, dan `content_editor`. Riwayat aktivitas lintas admin tersedia bagi Super Admin. Peninjau melihat aktivitas vendor yang berhak ia akses, dan editor melihat aktivitas konten.

### Pemetaan PDF referensi

| Halaman PDF | Bagian | Penerapan |
| --- | --- | --- |
| 1–6 | Beranda, promo, tentang, layanan | Header horizontal, hero dengan CTA dan gambar, kartu dalam grid, ruang antarbagian yang cukup, dan footer merah. Promo mempunyai tampilan daftar dan detail. |
| 7–9 | Rangkaian pengajuan | Empat tahap dari brief menggunakan layout pengajuan yang konsisten, indikator langkah, tombol kembali, dan ringkasan sebelum kirim. |
| 10–11 | Terima kasih dan cek status | Ringkasan sukses dengan nomor registrasi dan tautan pelacakan. Cek status menampilkan formulir verifikasi dan timeline. |
| 12–13 | Login dan dashboard | Login memakai layout tersendiri. Dashboard memakai sidebar merah, area konten netral, topbar, dan kartu statistik. |
| 14–21 | Pengelolaan admin | Pola sidebar, tabel, aksi, dan formulir yang konsisten untuk pengelolaan konten dan akun. Manajemen pengajuan memakai pola yang sama dengan tambahan badge status dan panel riwayat. |

Pemetaan memakai judul halaman yang terbaca dari *design company profile jember mart.pdf* dan ketentuan visual pada brief. Warna, grid, tipografi, dan penempatan elemen dari gambar PDF masih perlu diverifikasi pada tahap desain. Sejarah, alamat, kontak, koordinat, dan logo resmi menggunakan konten yang diberikan perusahaan. Data contoh diberi label atau disimpan dalam status nonaktif.

## 2. Arsitektur aplikasi

```mermaid
flowchart TB
    B[Browser] --> R[Route dan filter CI4]
    R --> P[Controller publik]
    R --> V[Controller vendor]
    R --> A[Controller admin]
    P --> M[Model CI4]
    V --> S[Layanan pengajuan]
    A --> S
    A --> M
    S --> M
    M --> DB[(MySQL atau MariaDB)]
    S --> F[Dokumen privat]
```

Controller menerjemahkan permintaan menjadi validasi, pemanggilan model atau layanan, dan respons. Layanan pengajuan menangani transaksi, transisi status, dan otorisasi dokumen. Model CI4 dan Query Builder memetakan tabel serta membuat kueri pencarian dan agregasi. View CI4 merender HTML dengan Bootstrap 5 dan Bootstrap Icons. JavaScript menangani penambahan baris produk, pratinjau file, validasi awal, dan umpan balik pengiriman. Server memvalidasi ulang seluruh input.

Apache di XAMPP atau Laragon menunjuk `DocumentRoot` ke `public/`. CI4 membaca konfigurasi aplikasi, database, dan sesi melalui `.env`. Basis data memakai MySQLi, InnoDB, dan `utf8mb4`. Waktu disimpan dalam UTC dan ditampilkan dalam `Asia/Jakarta`. PHP untuk Apache dan CLI perlu memenuhi batas versi Composer serta memuat `intl`, `mbstring`, `mysqli`, dan `fileinfo`.

### Struktur folder target

| Lokasi | Tanggung jawab |
| --- | --- |
| `app/Config/` | Route eksplisit, filter, koneksi database, pengaturan sesi dan CSRF. |
| `app/Controllers/PublicSite/` | Beranda, promo, profil, layanan, dan aset konten jika disajikan lewat controller. `PublicSite` dipakai sebagai namespace untuk menghindari kata kunci PHP `public`. |
| `app/Controllers/Vendor/` | Form bertahap, unggahan sementara, konfirmasi, pelacakan, dan revisi. |
| `app/Controllers/Admin/` | Autentikasi, dashboard, pengajuan, konten, akun, dan unduh berkas. |
| `app/Services/`, `app/Models/`, `app/Filters/` | Aturan pengajuan dan akses dokumen, data dan kueri, serta autentikasi dan otorisasi. |
| `app/Views/Layouts/` | Layout publik, portal vendor, dashboard, dan login. |
| `app/Views/Public/`, `app/Views/Vendor/`, `app/Views/Admin/` | View halaman per modul. |
| `app/Views/Components/`, `app/Views/Admin/Components/` | Navbar, footer, alert, konfirmasi modal, pagination, sidebar, dan topbar. |
| `app/Database/Migrations/`, `app/Database/Seeds/` | Skema, kategori awal, konten contoh, dan bootstrap akun admin dari konfigurasi lokal. |
| `public/assets/css/`, `public/assets/js/`, `public/assets/images/` | Aset statis, Bootstrap, dan gaya proyek. |
| `writable/uploads/vendor/`, `writable/uploads/staging/` | Dokumen privat dan unggahan sementara yang hanya diproses oleh aplikasi. |
| `writable/uploads/media/` | Media publik CMS yang telah divalidasi, disajikan melalui route media untuk aset yang berhak tampil. |
| `tests/`, `docs/` | Pengujian aplikasi dan dokumentasi proyek. |

### Route utama

| Metode | Route | Akses dan fungsi |
| --- | --- | --- |
| GET | `/`, `/promo`, `/promo/{slug}`, `/tentang`, `/layanan` | Publik. Promo hanya tampil dalam periode aktif. |
| GET dan POST | `/pengajuan-vendor`, `/pengajuan-vendor/tahap/{nomor}` | Halaman awal dan tahap 1–4. GET menampilkan halaman. POST menyimpan tahap yang sedang diisi dan memvalidasi urutan langkah. |
| GET dan POST | `/pengajuan-vendor/berkas/{token}`, `/pengajuan-vendor/berkas`, `/pengajuan-vendor/berkas/{token}/hapus` | Pratinjau GET, unggah POST, dan hapus POST, seluruhnya dalam sesi draf yang memiliki berkas. |
| POST / GET | `/pengajuan-vendor/submit`, `/pengajuan-berhasil` | POST mengirim pengajuan. GET menampilkan konfirmasi yang terikat ke sesi pemohon. |
| GET dan POST | `/cek-status`, `/cek-status/revisi`, `/cek-status/revisi/{nomor}` | GET menampilkan formulir atau hasil sesi. POST memeriksa nomor dan email atau memverifikasi kode dan menyimpan tahap revisi. |
| POST | `/cek-status/revisi/kirim` | Mengirim perbaikan pada pengajuan yang terikat ke sesi revisi. |
| GET dan POST | `/admin/login` | GET menampilkan formulir. POST mengautentikasi akun aktif. |
| POST | `/admin/logout` | Mengakhiri sesi admin. |
| GET | `/admin/dashboard`, `/admin/pengajuan-vendor`, `/admin/pengajuan-vendor/detail/{id}` | Dashboard mengikuti peran. Daftar dan detail memerlukan akses pengajuan. |
| POST / GET | `/admin/pengajuan-vendor/detail/{id}/status`, `/admin/pengajuan-vendor/detail/{id}/dokumen/{documentId}` | POST mengubah status. GET mengunduh berkas yang benar-benar terikat ke pengajuan tersebut. |
| GET dan POST | `/admin/homepage`, `/admin/homepage/produk`, `/admin/homepage/kategori`, `/admin/promo`, `/admin/tentang`, `/admin/layanan`, `/admin/admin-users` | Route daftar dan form menggunakan GET. Simpan, perubahan, dan hapus memakai subroute POST eksplisit dengan pemeriksaan hak modul. |

### Alur dan konsistensi pengajuan

1. Server menyimpan data draf dalam sesi per formulir dan berkas dalam area staging dengan nama acak. Setiap tahap dapat dikunjungi kembali, dan submit hanya berlaku setelah seluruh tahap lolos validasi. Draf kedaluwarsa dan berkas sementara dibersihkan terjadwal.
2. Identitas menyimpan nama usaha, jenis dan bentuk usaha, NIB dan NPWP bila ada, alamat lengkap, wilayah, kode pos, dan data penanggung jawab. Tahap produk menyimpan minimal satu penawaran dengan nama, kategori, deskripsi, merek bila ada, harga, satuan, kapasitas, foto, dan keterangan tambahan.
3. Default sementara adalah KTP penanggung jawab dan minimal satu foto per produk atau layanan wajib. NIB, NPWP, profil perusahaan, dan sertifikat bersifat opsional sampai Jember Mart menetapkan syarat resmi. Foto tahap produk juga dihitung sebagai persyaratan foto di tahap dokumen. Dokumen menerima PDF, JPEG, dan PNG hingga 5 MiB per file. Foto menerima JPEG, PNG, atau WebP hingga 3 MiB. Batas jumlah dan total unggahan ditetapkan melalui konfigurasi dan diselaraskan dengan batas PHP.
4. Tahap review menampilkan data, nama berkas, dan pernyataan kebenaran data. Submit menyimpan identitas, pengajuan, penawaran, metadata berkas, dan riwayat awal dalam satu transaksi. Nomor registrasi memakai prefiks `JM-` dan nilai acak dengan unique constraint. Kunci pengiriman unik mencegah duplikasi ketika browser mengulang permintaan. Berkas disalin ke penyimpanan akhir sebelum commit. Kegagalan transaksi membersihkan salinan baru dan mempertahankan draf untuk percobaan ulang. Setelah commit, aplikasi membersihkan berkas staging.
5. Pelacakan memakai POST agar nomor dan email tidak masuk URL. Setelah keduanya cocok, akses baca terikat ke satu pengajuan dan sesi dengan masa berlaku terbatas. Tampilan berisi nomor, nama perusahaan, tanggal, status, catatan publik, dan timeline. Respons gagal bersifat umum dan percobaan dibatasi.
6. Halaman sukses memberi kode revisi acak yang perlu disimpan vendor. Database menyimpan hash kode. Saat status Perlu Revisi, kode membuka sesi edit terbatas pada pengajuan dan bagian yang diminta peninjau. Aturan ini tetap berfungsi di localhost tanpa SMTP. Email pelacakan dipertahankan selama revisi. Vendor dapat memperbarui nomor telepon dan kontak lain jika diminta.
7. Peninjau wajib mencantumkan alasan publik untuk revisi dan penolakan. Untuk revisi, ia memilih bagian identitas, produk, atau jenis dokumen yang perlu diperbaiki. Pengiriman ulang memperbarui data dan dokumen terkait, mencatat riwayat, dan mengembalikan status ke Sedang Ditinjau. Kunci baris atau pembaruan bersyarat versi mencegah admin dan vendor menimpa hasil perubahan yang lebih baru.

```mermaid
stateDiagram-v2
    state "Menunggu Review" as Menunggu
    state "Sedang Ditinjau" as Ditinjau
    state "Perlu Revisi" as Revisi
    state "Disetujui" as Disetujui
    state "Ditolak" as Ditolak
    [*] --> Menunggu
    Menunggu --> Ditinjau: Admin mulai meninjau
    Ditinjau --> Revisi: Admin meminta perbaikan
    Revisi --> Ditinjau: Vendor mengirim perbaikan
    Ditinjau --> Disetujui: Admin menyetujui
    Ditinjau --> Ditolak: Admin menolak
```

## 3. ERD dan rancangan database

### Pengajuan dan aktivitas admin

```mermaid
erDiagram
    companies ||--|| vendor_applications : identitas
    vendor_applications ||--|{ vendor_products : penawaran
    vendor_applications ||--o{ vendor_documents : dokumen
    vendor_products o|--o{ vendor_documents : foto
    vendor_applications ||--|{ application_status_histories : timeline
    admins o|--o{ application_status_histories : peninjau
    admins ||--o{ admin_activity_logs : pelaku
    product_categories ||--o{ vendor_products : kategori
```

`companies` mewakili identitas usaha per pengajuan. Usaha yang mengajukan kembali mendapat salinan identitas tersendiri agar pembaruan satu pengajuan tidak mengubah pengajuan lain. `vendor_documents` dapat memuat berkas perusahaan atau foto yang terkait ke produk dalam pengajuan yang sama. Foreign key gabungan pada foto memastikan pasangan produk dan pengajuan cocok. Dokumen pengganti mencatat berkas sebelumnya melalui FK internal `supersedes_id`.

### Konten publik

```mermaid
erDiagram
    product_categories ||--o{ products : kelompok
    homepage_contents {
        bigint id PK
        varchar section_key
        varchar item_key
    }
    company_profiles {
        bigint id PK
        varchar profile_key UK
    }
    promos {
        bigint id PK
        varchar slug UK
    }
    services {
        bigint id PK
        varchar slug UK
    }
```

Produk publik dikelola melalui modul homepage. Flag `is_featured` menentukan produk pilihan. Penyetujuan vendor mengubah status pengajuan. Publikasi produknya melalui CRUD katalog oleh admin berwenang.

### Kamus data logis

Semua tabel memiliki PK `id BIGINT UNSIGNED AUTO_INCREMENT` serta `created_at` dan `updated_at` bertipe `DATETIME`. FK menggunakan `BIGINT UNSIGNED`. `?` menandakan kolom nullable. `UQ` menandakan unique constraint. Kolom aktif memakai `BOOLEAN` dan urutan memakai `INT UNSIGNED`.

| Tabel | Kolom domain dan tipe | Indeks dan relasi |
| --- | --- | --- |
| `admins` | `name VARCHAR(120)`, `email VARCHAR(254)`, `password_hash VARCHAR(255)`, `role VARCHAR(24)`, `is_active`, `session_version INT UNSIGNED` | UQ `email`; indeks `(role, is_active)`. |
| `companies` | `name VARCHAR(180)`, `business_type VARCHAR(100)`, `legal_form VARCHAR(100)`, `nib VARCHAR(32)?`, `npwp VARCHAR(32)?`, `address TEXT`, `province VARCHAR(100)`, `regency VARCHAR(100)`, `district VARCHAR(100)`, `postal_code CHAR(5)`, `contact_name VARCHAR(120)`, `contact_title VARCHAR(100)`, `phone VARCHAR(25)`, `email VARCHAR(254)` | Indeks `name` untuk pencarian prefiks. Email dinormalisasi. NIB, NPWP, telepon, dan kode pos disimpan sebagai teks. |
| `vendor_applications` | `company_id`, `registration_number VARCHAR(40)`, `submission_key_hash CHAR(64)`, `revision_code_hash VARCHAR(255)`, `status VARCHAR(24)`, `version INT UNSIGNED`, `submitted_at DATETIME`, `consented_at DATETIME` | FK `company_id`; UQ untuk `company_id`, `registration_number`, dan `submission_key_hash`; indeks `(status, submitted_at)` dan `submitted_at`. |
| `vendor_products` | `application_id`, `category_id`, `name VARCHAR(180)`, `description TEXT`, `brand VARCHAR(120)?`, `offer_price DECIMAL(15,2)`, `unit VARCHAR(50)`, `supply_capacity VARCHAR(120)`, `additional_info TEXT?`, `removed_at DATETIME?` | FK ke pengajuan dan kategori; UQ `(application_id, id)` untuk FK gabungan dokumen; indeks `category_id`. |
| `vendor_documents` | `application_id`, `vendor_product_id?`, `supersedes_id?`, `document_type VARCHAR(30)`, `storage_key VARCHAR(255)`, `original_name VARCHAR(255)`, `mime_type VARCHAR(100)`, `size_bytes INT UNSIGNED`, `retired_at DATETIME?` | FK ke pengajuan; FK gabungan `(application_id, vendor_product_id)` ke penawaran; FK `supersedes_id` ke dokumen yang diganti; UQ `storage_key`; indeks `(application_id, document_type, retired_at)`. |
| `application_status_histories` | `application_id`, `admin_id?`, `actor_type VARCHAR(12)`, `previous_status VARCHAR(24)?`, `new_status VARCHAR(24)`, `public_note TEXT?`, `internal_note TEXT?`, `revision_targets JSON?` | FK ke pengajuan dan admin; indeks `(application_id, created_at, id)` dan `admin_id`. Penulisan hanya menambah baris. |
| `homepage_contents` | `section_key VARCHAR(40)`, `item_key VARCHAR(50)`, `title VARCHAR(180)`, `body TEXT?`, `image_key VARCHAR(255)?`, `cta_label VARCHAR(100)?`, `cta_url VARCHAR(255)?`, `display_order`, `is_active` | UQ `(section_key, item_key)`; indeks `(section_key, is_active, display_order)`. Satu baris per CTA atau item konten. |
| `products` | `category_id`, `name VARCHAR(180)`, `slug VARCHAR(180)`, `description TEXT?`, `image_key VARCHAR(255)?`, `is_featured BOOLEAN`, `display_order`, `is_active` | FK ke kategori; UQ `slug`; indeks `category_id` dan `(is_active, is_featured, display_order)`. |
| `product_categories` | `name VARCHAR(100)`, `slug VARCHAR(120)`, `image_key VARCHAR(255)?`, `display_order`, `is_active` | UQ `slug`; indeks `(is_active, display_order)`. Kategori yang masih direferensikan dapat dinonaktifkan. |
| `promos` | `title VARCHAR(180)`, `slug VARCHAR(180)`, `description TEXT`, `banner_key VARCHAR(255)`, `starts_at DATETIME`, `ends_at DATETIME`, `is_active` | UQ `slug`; indeks `(is_active, starts_at, ends_at)`. Server memvalidasi urutan periode. |
| `services` | `title VARCHAR(180)`, `slug VARCHAR(180)`, `description TEXT`, `icon_name VARCHAR(60)?`, `image_key VARCHAR(255)?`, `display_order`, `is_active` | UQ `slug`; indeks `(is_active, display_order)`. Konten pengantar layanan dapat dikelola dari modul layanan melalui baris konten yang dipetakan ke `homepage_contents`. |
| `company_profiles` | `profile_key VARCHAR(32)`, `display_name VARCHAR(120)`, `description TEXT?`, `history TEXT?`, `vision TEXT?`, `mission TEXT?`, `values_text TEXT?`, `address TEXT?`, `contact_phone VARCHAR(25)?`, `contact_email VARCHAR(254)?`, `latitude DECIMAL(9,6)?`, `longitude DECIMAL(9,6)?`, `logo_key VARCHAR(255)?`, `about_image_key VARCHAR(255)?` | UQ `profile_key`; satu profil `main` dipakai oleh halaman Tentang dan footer. |
| `admin_activity_logs` | `admin_id`, `action VARCHAR(64)`, `entity_type VARCHAR(40)`, `entity_id BIGINT UNSIGNED?`, `summary VARCHAR(255)?` | FK `admin_id`; indeks `(admin_id, created_at)`, `created_at`, dan `(entity_type, entity_id)`. Penulisan hanya menambah baris. |

Foreign key menggunakan `RESTRICT` sebagai default untuk menjaga riwayat. Admin dinonaktifkan melalui flag. Riwayat merekam perubahan status, permintaan revisi, dan pengiriman ulang. Log admin merekam tindakan seperti login berhasil, perubahan konten, pembaruan akun, unduhan dokumen, dan keputusan vendor. Ringkasan log mengecualikan kredensial dan isi dokumen. Nilai status, jenis dokumen, dan peran divalidasi dengan daftar terpusat pada aplikasi. Kategori dan konten contoh dapat diisi dengan seed berulang yang memakai kunci unik tanpa menimpa perubahan admin.

## 4. Keamanan dan verifikasi implementasi

| Area | Rancangan dan pemeriksaan |
| --- | --- |
| Autentikasi admin | `password_hash()` dan `password_verify()`, pembatasan percobaan login, regenerasi ID sesi setelah autentikasi, dan pemeriksaan ulang status serta versi sesi pada request admin. Penonaktifan atau perubahan kata sandi mencabut sesi lama. |
| Route dan input | Auto routing dinonaktifkan. Mutasi memakai POST dengan CSRF berbasis sesi. Model memakai parameter binding atau Query Builder, dan view melakukan escape sesuai konteks. Sesi memakai cookie `HttpOnly`, `SameSite`, dan `Secure` pada HTTPS. |
| File vendor | Validasi MIME aktual, ekstensi, ukuran, dan kuota. Berkas disimpan dengan nama acak di luar `public/`. Preview gambar dan unduhan memeriksa sesi, role, dan kepemilikan. PDF ditawarkan sebagai unduhan. Akses dokumen vendor diuji lewat route yang sah, sesi lain, dan role yang salah. |
| Operasi bersamaan | Pengajuan pertama diuji dengan retry. Perubahan status dan pengiriman revisi diuji dengan permintaan bersamaan. Perubahan admin diuji terhadap pencegahan penonaktifan Super Admin aktif terakhir. |
| Antarmuka | Uji navigasi, filter, pagination, tombol, pesan validasi, kondisi data kosong, dan progres pengiriman pada desktop dan ponsel. Uji kembali ke tahap sebelumnya dengan dan tanpa JavaScript, serta kirim dengan berkas valid dan tidak valid. |

## 5. Urutan implementasi

| Fase | Hasil | Syarat verifikasi |
| --- | --- | --- |
| 2 | Konfigurasi CI4, koneksi, migration, seeder | Jalankan migration pada database lokal yang disiapkan, verifikasi FK dan unique constraint, jalankan seeder dua kali, lalu periksa jalur rollback pada database uji. |
| 3 | Website publik dan layout | Cocokkan mockup PDF, buka semua halaman, dan pastikan konten aktif berasal dari database. |
| 4 | Wizard vendor, upload, dan konfirmasi | Uji pengajuan beberapa produk, navigasi mundur, file yang ditolak, pengiriman ulang, dan halaman berhasil. |
| 5 | Cek status dan revisi vendor | Uji pasangan nomor dan email, catatan publik, pembatasan akses, serta revisi menggunakan pengajuan berstatus Perlu Revisi dari data uji. |
| 6 | Login dan dashboard | Uji autentikasi, logout, cakupan peran, statistik, dan grafik. |
| 7 | CRUD dan manajemen pengajuan | Uji publikasi, pengelolaan akun, unduhan privat, perubahan status, dan histori. |
| 8 | Integrasi dan dokumentasi | Jalankan seluruh alur dari pengajuan sampai keputusan serta verifikasi panduan Apache XAMPP dan konfigurasi localhost. |

Rujukan teknis mencakup [struktur aplikasi CI4](https://codeigniter.com/user_guide/concepts/structure.html), [proteksi CSRF](https://codeigniter.com/user_guide/libraries/security.html), dan [transaksi database](https://codeigniter.com/user_guide/database/transactions.html).
