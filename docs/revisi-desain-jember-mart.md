# Revisi desain dan alur Jember Mart

Revisi desain awal memakai **design company profile jember mart.pdf** (21 halaman) sebagai acuan dan tidak memerlukan migrasi database. CodeIgniter 4 dan konfigurasi MySQL/MariaDB tetap digunakan. Pembaruan verifikasi vendor tanggal 3 Desember 2026 menambahkan migration arsip dan versi akses. Pembaruan tanggal 7 Desember 2026 menambahkan pengelolaan cabang dan menyesuaikan bagian promo. Pengujian mutasi memakai database uji terpisah; bagian bertanggal di bawah mencatat hasil pada masing-masing revisi.

## Perubahan yang dapat dilihat

- **Admin → Homepage**: pengaturan hero, bagian halaman, Kategori Produk, dan Produk Unggulan dikelompokkan dalam satu menu. Daftar, tambah, edit, hapus, gambar, urutan, dan status aktif tetap tersedia. Kategori yang masih dirujuk produk atau pengajuan vendor tetap dilindungi dari penghapusan.
- **Pratinjau Homepage**: form di kiri dan pratinjau di kanan pada desktop, dengan panel bertumpuk pada layar sempit. Pratinjau memakai template beranda publik dan mencerminkan perubahan teks, CTA, gambar yang dipilih, kategori, produk unggulan, status aktif, dan urutan dari form yang sedang diedit. Perubahan diterbitkan ketika admin menyimpan.
- **Aktivitas Admin**: menu, ringkasan di dashboard, dan daftar hanya tersedia bagi Super Admin. Route juga membatasi akses langsung. Aktivitas dari peran lain tetap tercatat.
- **Layanan**: panduan dan formulir tampil dalam bagian yang sama. Tahap Identitas Perusahaan, Produk atau Layanan, Dokumen Persyaratan, dan Review serta Kirim memakai draf sesi yang sama dengan halaman Pengajuan Vendor. Navigasi antartahap mempertahankan data dan dokumen. Konfirmasi menampilkan nomor registrasi dan akses ke Cek Status.

## Pemetaan referensi dan perbedaan

| PDF | Penerapan | Perbedaan yang masih terlihat |
| --- | --- | --- |
| 1–2: Beranda | Hero foto dan teks, kategori, kartu promo, grid produk, blok diskon dan footer | Kartu, foto, serta jumlah item mengikuti data aktif. Foto cadangan dari PDF memiliki resolusi sumber yang terbatas. Harga contoh dari PDF tidak dimasukkan. |
| 3–5: Promo dan Tentang Kami | Tata letak hero dan kartu promo, profil, keunggulan, area lokasi dan kontak | Banner, informasi kontak, dan lokasi bergantung pada data CMS yang diisi; konten contoh dalam PDF tidak diterbitkan sebagai data perusahaan. |
| 6–12: Layanan, pengajuan, konfirmasi, cek status | Hero, kartu layanan, pintasan, panduan di samping formulir, persyaratan, bantuan, dan konfirmasi | Formulir memakai empat tahap yang diminta dan bidang/dokumen dari sistem yang berjalan. Cek Status tetap memakai verifikasi yang sudah ada. Tidak ada tautan atau berkas Figma yang disertakan. |
| 13–16: Login, dashboard dan Homepage admin | Login dua panel, ringkasan dan tabel dashboard, serta editor dan pratinjau Homepage | Tab tambahan menampung kategori dan produk. Dashboard tetap memuat status dan akses peninjauan yang dipakai aplikasi; ringkasan aktivitas disembunyikan bagi peran lain. |
| 17–21: Promo, Tentang, Layanan dan Akun Admin | Kartu promo, panel pengaturan dengan pratinjau tersimpan untuk Tentang dan Layanan, ringkasan akun serta form tambah di samping tabel | Form edit akun tetap di halaman tersendiri. Label dan data memakai peran yang sudah ada. |

Susunan pada ponsel disesuaikan agar form dan pratinjau tetap dapat dipakai; posisi kolom desktop tidak dipaksakan pada layar sempit.

## Pengujian

- **Browser desktop dan viewport ponsel 390 px:** beranda, Layanan, dan editor Homepage diperiksa terhadap PDF. Di browser, perubahan judul hero, berkas gambar pilihan, nama kategori, dan urutan kategori terlihat sebelum simpan. Form dan pratinjau di editor, serta panduan dan form Layanan, bertumpuk di ponsel tanpa meluber secara horizontal. Halaman Promo, Tentang Kami, dan panel admin terkait juga diperiksa pada desktop.
- **PHPUnit:** 31 tes, 200 assertion lulus. Cakupannya termasuk CRUD kategori/produk, perlindungan relasi vendor, respons pratinjau tanpa menulis data, serta akses Aktivitas Admin untuk Super Admin, Reviewer, dan Editor Konten.
- **HTTP mode produksi, database uji terpisah:** pengajuan dimulai dari Layanan, melewati empat tahap, kembali dan lanjut dengan draf yang sama, menyimpan dokumen, menampilkan konfirmasi dan nomor registrasi, lalu menjalani cek status, revisi, dan persetujuan admin. Pemeriksaan akses dokumen, unggahan, dan CSRF juga lulus.
- **MySQL:** 14 pemeriksaan integrasi lulus. Skema pengujian sementara sudah dihapus. Pemeriksaan sintaks PHP dan JavaScript juga lulus.

## File yang diubah

| Bagian | File |
| --- | --- |
| Routing dan izin | `app/Config/AdminContent.php`, `app/Config/Filters.php`, `app/Config/Routes.php`, `app/Filters/AdminAuthFilter.php`, `app/Filters/RequestSafety.php` |
| Controller admin | `app/Controllers/Admin/Accounts.php`, `app/Controllers/Admin/Activity.php`, `app/Controllers/Admin/Content.php`, `app/Controllers/Admin/Dashboard.php`, `app/Controllers/Admin/HomepagePreview.php` |
| Controller publik dan vendor | `app/Controllers/PublicSite/Website.php`, `app/Controllers/Vendor/Application.php` |
| Model | `app/Models/AdminActivityModel.php`, `app/Models/AdminModel.php`, `app/Models/PublicContentModel.php` |
| Tampilan admin | `app/Views/Admin/account_form.php`, `app/Views/Admin/accounts.php`, `app/Views/Admin/activity.php`, `app/Views/Admin/confirm_delete.php`, `app/Views/Admin/content_form.php`, `app/Views/Admin/content_list.php`, `app/Views/Admin/dashboard.php`, `app/Views/Admin/Components/account_fields.php`, `app/Views/Admin/Components/head.php`, `app/Views/Admin/Components/homepage_preview.php`, `app/Views/Admin/Components/homepage_tabs.php`, `app/Views/Admin/Components/pagination.php`, `app/Views/Admin/Components/sidebar.php`, `app/Views/Layouts/admin_login.php` |
| Tampilan publik dan vendor | `app/Views/Layouts/public.php`, `app/Views/Public/home.php`, `app/Views/Public/promos.php`, `app/Views/Public/services.php`, `app/Views/Public/Components/footer.php`, `app/Views/Public/Components/strengths.php`, `app/Views/Public/Components/vendor_cta.php`, `app/Views/Vendor/step.php`, `app/Views/Vendor/Components/wizard.php` |
| Aset | `public/assets/css/admin.css`, `public/assets/css/public.css`, `public/assets/js/homepage-preview.js`, `public/assets/images/beranda-referensi.png`, `public/assets/images/kategori-makanan.png`, `public/assets/images/kategori-minuman.png` |
| Pengujian | `tests/feature/AdminManagementTest.php`, `scripts/test-admin-http.py` |

## Pembaruan verifikasi vendor dan gambar — 3 Desember 2026

### Hak akses dan CRUD pengajuan

| Tindakan | Super Admin | Admin Vendor | Editor Konten |
| --- | --- | --- | --- |
| Baca pengajuan dan dokumen aktif | Ya | Ya | Tidak |
| Tambah pengajuan, edit identitas/produk/dokumen | Ya | Tidak | Tidak |
| Hapus ke Arsip dan pulihkan | Ya | Tidak | Tidak |
| Menyetujui atau menolak pengajuan yang siap diputuskan | Ya, melalui peninjauan | Ya, langsung dari Menunggu Review atau Sedang Ditinjau | Tidak |
| Meminta revisi atau membuka kembali peninjauan | Ya | Tidak | Tidak |

Peran lama `reviewer` tetap dipakai dalam database, dengan label tampilan **Admin Vendor**. Akun yang sudah ada tetap berlaku. Pembatasan diperiksa pada route dan service; menyembunyikan tombol bukan satu-satunya pengamanan.

Form khusus Super Admin tersedia melalui **Pengajuan Vendor → Tambah pengajuan**. Form memuat identitas perusahaan, satu sampai sepuluh produk beserta foto, serta dokumen persyaratan. KTP dan foto produk wajib tersedia. Saat mengedit, gambar dan dokumen yang tidak diganti tetap dipertahankan. Dokumen pengganti menyimpan hubungan dengan versi terdahulu; produk yang dikeluarkan ditandai sebagai versi lama.

Perubahan data oleh Super Admin mengembalikan status menjadi Menunggu Review, menambah versi record, dan mencatat riwayat. Form lama ditolak agar tidak menimpa perubahan admin atau vendor lain. Membuka kembali keputusan akhir memerlukan alasan. Catatan internal tetap tidak masuk ke halaman Cek Status.

Penghapusan memindahkan pengajuan ke Arsip. Data tidak hilang secara permanen: dokumen dan riwayat dipertahankan, dan Super Admin dapat memulihkannya. Pengajuan dalam Arsip tidak terlihat oleh Admin Vendor, tidak dihitung di dashboard aktif, dan tidak dapat dibuka melalui Cek Status. Pengarsipan, pemulihan, serta perubahan email vendor mencabut akses Cek Status yang lama.

Migration `2026-12-03-090001_AddVendorArchiveAndAccessVersion.php` menambahkan `deleted_at` dan `access_version`. Migration sudah dijalankan pada database lokal. Untuk pemasangan pada salinan lain, jalankan `php spark migrate --all` sebelum memakai kode terbaru. Tidak ada penyemaian ulang atau penghapusan data lokal.

### Standar kualitas gambar konten

Unggahan baru diperiksa pada browser dan server. JPG, PNG, atau WebP maksimal 3 MB tetap didukung, dengan batas maksimum 40 megapiksel. Berkas asli disimpan dan dilayani tanpa mengecilkan resolusi atau mengompres ulang.

| Gambar | Resolusi minimum | Saran |
| --- | --- | --- |
| Banner beranda/promo dan foto perusahaan | 1280 × 720 | Full HD 1920 × 1080 |
| Foto produk unggulan | 1000 × 1000 | 1200 × 1200 |
| Kategori dan gambar keunggulan | 800 × 800 | 1000 × 1000 |
| Gambar layanan | 1000 × 720 | 1280 × 960 |
| Logo | 512 × 128 | Sesuaikan proporsi logo asli |

Gambar cadangan beranda beresolusi 522 × 258 diganti dengan aset ilustrasi yang sudah tersedia berukuran 1440 × 960. Gambar cadangan kategori berukuran sekitar 146 × 146 diganti ikon yang tetap tajam pada berbagai ukuran. Gambar unggahan milik pengguna tetap dipertahankan.

Audit baca-saja menemukan tujuh gambar tersimpan di bawah ketentuan baru: kategori ID 4 (1203 × 400), produk ID 2 (1348 × 508), promo ID 1 (572 × 155), promo ID 2 dan 3 (719 × 516), logo profil ID 1 (447 × 447), dan foto perusahaan profil ID 1 (192 × 142). Editor menampilkan ukuran dan peringatan untuk gambar tersebut. Ketujuh gambar ini masih perlu diganti dengan sumber berkualitas tinggi; memperbesar piksel tidak memulihkan detail sumber.

Standar gambar ini berlaku untuk konten website. Berkas identitas, persyaratan, dan foto penawaran pada pengajuan vendor tetap memakai batas unggahan privat yang sudah ada.

### Hasil verifikasi terbaru

- PHPUnit: **37 tes, 277 assertion lulus**, termasuk larangan CRUD dan permintaan revisi bagi Admin Vendor, keputusan langsung, pemulihan arsip, konflik versi, dan rollback transaksi saat audit gagal.
- HTTP mode produksi: pengajuan empat tahap dari Layanan sampai persetujuan tetap lulus. CRUD manual Super Admin juga lulus, termasuk tambah/hapus produk, penggantian dokumen dengan versi lama dipertahankan, penolakan ID produk milik pengajuan lain, penolakan form lama, pengarsipan/pemulihan, dan pencabutan akses Cek Status setelah email berubah.
- Unggahan Full HD diterima dan hasil unduh identik dengan berkas asal; gambar terlalu kecil, isi berkas palsu, dan ukuran berlebih ditolak.
- MySQL: **18 pemeriksaan lulus**, termasuk migration, transaksi, relasi, pengarsipan, dan pemulihan. Skema pengujian sementara sudah dihapus.
- Browser: tombol CRUD dan form tambah Super Admin diperiksa pada desktop, termasuk penambahan baris produk. Panel Admin Vendor hanya menawarkan persetujuan dan penolakan. Panel detail diperiksa pada viewport ponsel 390 px tanpa halaman meluber secara horizontal.

File tambahan/berubah pada pembaruan ini: `app/Database/Migrations/2026-12-03-090001_AddVendorArchiveAndAccessVersion.php`, `app/Controllers/Admin/VendorManagement.php`, `app/Controllers/Admin/Vendors.php`, `app/Controllers/Admin/Content.php`, `app/Controllers/Vendor/Tracking.php`, `app/Services/AdminVendorManagement.php`, `app/Services/AdminVendorReview.php`, `app/Services/AdminWrite.php`, `app/Services/AdminAccessDenied.php`, `app/Services/AdminContent.php`, `app/Services/VendorRevision.php`, `app/Models/AdminModel.php`, `app/Models/AdminVendorModel.php`, `app/Models/AdminDashboardModel.php`, `app/Models/VendorApplicationModel.php`, `app/Config/Routes.php`, `app/Config/AdminContent.php`, `app/Commands/CheckInstallation.php`, tampilan admin `vendor_form.php`, `vendor_delete.php`, `vendor_detail.php`, `vendor_list.php`, `content_form.php`, komponen `vendor_product_fields.php` dan `account_fields.php`, `app/Views/Public/home.php`, `public/assets/js/admin.js`, `tests/feature/VendorPermissionsTest.php`, `tests/feature/AdminManagementTest.php`, `tests/_support/admin_http_fixture.php`, `scripts/test-admin-http.py`, dan `scripts/test-mysql.php`.

## Pembaruan cabang dan promo — 7 Desember 2026

### Lokasi cabang di Tentang Kami

Menu **Halaman Tentang → Lokasi Cabang** menyediakan daftar, pencarian, filter status, tambah, edit, hapus, urutan tampil, dan status aktif. Super Admin serta Editor Konten dapat mengelolanya sesuai hak akses konten yang sudah berlaku. Admin Vendor ditolak, termasuk melalui URL dan POST langsung.

Setiap cabang aktif tampil dalam kartu berisi nama, alamat, peta jika koordinat tersedia, tombol Buka peta, serta telepon dan jam operasional jika diisi. Kartu memakai dua kolom pada desktop dan satu kolom di ponsel. Peta OpenStreetMap dan tautan Google Maps memakai koordinat dari cabang yang sama. Tanpa koordinat, tombol Buka peta mencari alamat lengkap cabang; titik peta tidak dikarang.

Migration `2026-12-07-090001_CreateCompanyBranches.php` membuat tabel `company_branches` dan menyalin lokasi utama yang sudah tersimpan sebagai lokasi awal. Data profil asal tetap dipertahankan. Migration sudah diterapkan di database lokal, tanpa menyemai ulang atau menghapus data lama. Pada salinan instalasi lain, jalankan `php spark migrate --all` sebelum memakai versi ini.

Alamat kontak utama pada profil tetap dipakai di footer dan Detail Kontak. Lokasi publik setiap cabang kini dikelola melalui tab Lokasi Cabang. Form cabang menggunakan satu kolom untuk menempel koordinat dari Google Maps, dengan validasi pasangan angka, rentang, dan pesan kesalahan berbahasa Indonesia. Versi record mencegah form lama menimpa perubahan terbaru. CSRF dan pencatatan aktivitas memakai mekanisme CMS yang sudah ada.

**Data yang masih diperlukan:** database asli saat pemeriksaan berisi satu lokasi aktif yang disalin dari profil. Belum ada data cabang tambahan yang diberikan. Untuk cabang berikutnya, lengkapi nama, alamat lengkap, dan koordinat yang benar; telepon dan jam operasional bersifat opsional. Cabang sintetis untuk pengujian hanya dibuat dalam database QA terpisah.

### Promo Terbaru dan tombol Jelajahi

Blok ajakan vendor di bagian paling bawah Beranda diganti Promo Terbaru. Data blok lama tetap tersimpan; pengajuan vendor dari navigasi dan halaman Layanan tetap berjalan. Promo Terbaru mengambil maksimal empat promo aktif dengan waktu mulai yang sudah lewat dan waktu berakhir yang belum lewat. Pengurutan memakai tanggal mulai terbaru, lalu ID terbaru sebagai pembeda. Data dikelola melalui Kelola Promo, tanpa kartu contoh yang di-hardcode.

Setiap promo ditampilkan sebagai banner dua kolom mengikuti screenshot Figma: panel abu-abu muda berisi judul, ringkasan, periode, dan tombol kecil Lihat Promo di kiri; gambar besar membulat di kanan. Lebar kolom menggunakan perbandingan 1,17:1 dengan posisi vertikal di tengah. Beberapa promo disusun per baris, maksimal empat. Pada ponsel, panel teks diikuti gambar dalam satu kolom. Tombol Lihat Semua Promo menuju halaman Promo. Jika berkas gambar tidak tersedia, hanya informasi promo dan tautan ditampilkan tanpa gambar rusak. Jika tidak ada promo berjalan, blok menampilkan pesan singkat. Beranda serta pratinjau Homepage memakai template dan pemilihan promo yang sama.

Acuan visual untuk banner adalah screenshot Figma yang dilampirkan pengguna; tautan file/node Figma belum tersedia sehingga ukuran tidak diambil langsung dari file Figma. Judul Promo Terbaru, periode, dan Lihat Semua Promo dipertahankan sesuai permintaan sebelumnya. Tombol menggunakan abu-abu sedikit lebih gelap agar tulisan putih mudah dibaca. Foto mengikuti unggahan admin, bukan placeholder dari referensi. Gambar promo asli yang diperiksa masih berukuran 719 × 516 piksel; untuk ketajaman HD diperlukan penggantian dengan berkas asli beresolusi tinggi melalui admin.

Tombol **Jelajahi** selalu tersedia di hero halaman Promo, termasuk saat daftar sedang kosong. Tautan native `#promo-aktif` menuju daftar promo di halaman yang sama dan tetap berfungsi tanpa JavaScript. Jarak gulir diatur agar judul daftar tetap terbaca.

### Hasil pengujian terbaru

- **PHPUnit: 42 tes, 324 assertion lulus.** Pengujian mencakup CRUD cabang, pembatasan peran, penolakan koordinat dan alamat tidak valid, retensi input saat gagal, urutan, status aktif, konflik versi, migrasi lokasi awal, empat promo terbaru, pengecualian promo terjadwal/kedaluwarsa/nonaktif, halaman kosong, detail promo, dan anchor Jelajahi.
- **HTTP produksi:** CRUD cabang, CSRF, hak akses, koordinat, pengarsipan dan verifikasi vendor, unggahan gambar, serta pemisahan catatan privat/publik tetap lulus. Pembuatan dan penghapusan cabang serta promo uji memakai database dan unggahan QA yang terpisah dari data asli.
- **MySQL: 22 pemeriksaan lulus**, termasuk penyalinan lokasi awal dan CRUD cabang. Skema uji sementara sudah dihapus.
- **Browser desktop dan ponsel 390 px:** dua kartu lokasi dengan titik peta yang berbeda, halaman daftar/form admin cabang, serta tombol Jelajahi diperiksa. Pemeriksaan banner terbaru memastikan empat baris promo dua kolom di desktop, gambar QA 1920 piksel termuat, tombol menuju detail yang benar, dan susunan teks di atas gambar pada ponsel tanpa halaman meluber. Kondisi promo kosong juga diperiksa. Pada database asli, satu promo yang sedang tayang tampil dengan susunan banner baru dan gambar unggahan yang tersedia; blok vendor bawah tidak lagi muncul.
- Sintaks PHP dan JavaScript yang berubah diperiksa. Tidak ada perubahan stack, akun, atau alur pengajuan vendor.

### File yang berubah pada revisi ini

| Bagian | File |
| --- | --- |
| Migration dan konfigurasi CMS | `app/Database/Migrations/2026-12-07-090001_CreateCompanyBranches.php`, `app/Config/AdminContent.php` |
| Controller, model, dan validasi | `app/Controllers/Admin/Content.php`, `app/Controllers/PublicSite/Website.php`, `app/Models/AdminContentModel.php`, `app/Models/PublicContentModel.php`, `app/Services/AdminContent.php`, `app/Helpers/public_site_helper.php`, `app/Commands/CheckInstallation.php` |
| Halaman publik | `app/Views/Public/about.php`, `app/Views/Public/home.php`, `app/Views/Public/promos.php`, `app/Views/Public/Components/promo_banner.php` |
| Panel admin | `app/Views/Admin/content_form.php`, `app/Views/Admin/content_list.php`, `app/Views/Admin/Components/about_tabs.php`, `app/Views/Admin/Components/map_location.php` |
| Aset | `public/assets/css/public.css`, `public/assets/js/admin.js` |
| Pengujian dan laporan | `tests/feature/BranchesAndPromosTest.php`, `tests/feature/AdminManagementTest.php`, `scripts/test-admin-http.py`, `scripts/test-mysql.php`, `docs/revisi-desain-jember-mart.md` |

## Pemulihan tampilan — 11 Desember 2026

Sesuai permintaan terbaru, revisi nomor 1, 2, 3, 4, dan 6 dikembalikan ke kondisi sebelum revisi tersebut. Halaman Layanan kembali menggunakan formulir pengajuan empat tahap yang berfungsi. Banner halaman Promo kembali statis dengan tombol Jelajahi. Hero Tentang Kami, kartu profil, dan kartu promo bagian atas Beranda kembali memakai tampilan sebelumnya, tanpa gradien/animasi/foto tambahan dari revisi yang dibatalkan. Bagian Promo Terbaru dua kolom pada Beranda tetap dipertahankan seperti sebelumnya.

Hanya revisi nomor 5 dipertahankan: peta cabang memakai Google Maps jalan standar, dengan koordinat atau alamat dari database dan tombol Buka peta yang mengarah ke lokasi sama. Referrer policy/dukungan layar penuh pada iframe serta izin domain Google yang spesifik di CSP tetap dipakai. Tidak ada perubahan data cabang, database, akun, hak akses, atau konfigurasi Apache/startup.

Komponen pratinjau, carousel, serta pengujian khusus keduanya dihapus. Routing, controller, template, CSS, JavaScript, dan runner HTTP yang terkait dikembalikan. Perubahan yang tersisa untuk peta ada pada `app/Helpers/public_site_helper.php`, `app/Views/Public/about.php`, `app/Filters/RequestSafety.php`, pengujian lokasi di `tests/feature/BranchesAndPromosTest.php`, serta pemeriksaan Google Maps pada `scripts/test-admin-http.py`.

Validasi setelah pemulihan: PHPUnit 42 tes / 324 assertion lulus. Runner HTTP mode produksi dengan database dan unggahan QA terpisah lulus, termasuk pengajuan dari Layanan sampai konfirmasi, Cek Status, revisi, dan persetujuan, serta CRUD/hak akses/CSRF cabang. Browser memastikan formulir Layanan kembali dapat diisi, carousel dan efek profil tidak lagi tampil, kartu Beranda kembali abu-abu, serta dua peta Google Maps benar-benar termuat. Berkas QA dibersihkan oleh runner setelah selesai.

## Perapihan Kategori Produk — 11 Desember 2026

Perubahan hanya menyasar kartu Kategori Produk pada Beranda dan pratinjau Homepage. Kartu memakai latar putih, border tipis, area visual netral yang lebih pendek, ikon merah muda/merah yang seragam, nama rata kiri, serta panah kecil. Area visual setinggi 132 piksel pada desktop dan 106 piksel pada ponsel menggantikan kotak persegi besar. Grid menampilkan empat kolom pada desktop, tiga pada tablet, dan dua pada layar kecil; tinggi kartu dalam grid tetap konsisten.

Gambar dari admin ditampilkan dengan `object-fit: contain` agar utuh tanpa distorsi. Jika belum ada gambar atau berkas tidak ditemukan, ikon yang relevan dipakai. Jika permintaan gambar gagal saat dimuat browser, gambar disembunyikan sehingga ikon tetap terlihat. Penanganan yang sama tersedia dalam iframe preview admin, termasuk saat gambar draf yang baru dipilih menggantikan gambar lama yang gagal dimuat.

Hover memberi border merah, bayangan ringan, dan pergeseran tiga piksel. Fokus keyboard terlihat jelas, dan pergeseran dinonaktifkan pada preferensi reduced motion. Kategori yang dipilih tetap memakai `aria-current` dan tautan filter produk yang sama. Nama, gambar, urutan, status aktif, serta relasi kategori menggunakan data lama tanpa perubahan database. Isi foto yang tersimpan tidak diganti; perbaikan ini mengatur cara gambar ditampilkan.

Hasil pemeriksaan:

- PHPUnit: **42 tes / 324 assertion lulus**. Runner HTTP produksi terisolasi juga lulus, termasuk alur vendor dan pengelolaan konten yang sudah ada.
- Browser desktop 1280 piksel: empat kolom, tinggi kartu sekitar 195 piksel, gambar utuh, ikon cadangan, panah, fokus keyboard, dan tautan filter diperiksa. Memilih Makanan menampilkan produk kategori tersebut; memilih kategori tanpa produk menampilkan pesan kosong yang benar.
- Browser ponsel 390 piksel: dua kolom, tinggi kartu sekitar 169 piksel, nama serta panah tidak terpotong, dan tidak ada overflow horizontal.
- Preview admin diuji menggunakan akun Editor Konten dan database QA terpisah. Mengubah nama kategori serta memilih gambar 1440 × 960 piksel langsung memperbarui preview dengan desain kartu yang sama; halaman publik tetap menampilkan nama asli karena belum disimpan.
- Gambar rusak disimulasikan hanya pada data QA. Fallback ikon tampil di Beranda dan preview admin. Setelah memilih gambar draf yang valid, gambar kembali terlihat dan tetap memakai contain. Data/berkas simulasi dan server QA sudah dibersihkan.
- Sintaks PHP serta kedua berkas JavaScript diperiksa. Tidak ada dependensi baru, migration, atau perubahan pada Google Maps, Promo, formulir vendor, maupun konfigurasi startup.

File yang diubah: `app/Views/Public/home.php`, `public/assets/css/public.css`, `public/assets/js/public.js`, `public/assets/js/homepage-preview.js`, serta dokumen ini.

## Latar kartu promo Beranda — 11 Desember 2026

Kelola Promo sekarang menyediakan pilihan Otomatis (gradien merah hitam), Warna pilihan (pemilih warna dan kode hex), atau Foto untuk kartu promo bagian atas Beranda. Warna kosong/tidak sesuai dan foto yang tidak tersedia memakai gradien bawaan. Teks otomatis menjadi hitam atau putih berdasarkan luminans warna; foto mendapat lapisan gelap dan memakai object-fit cover tanpa distorsi. Tombol putih tetap terbaca pada semua mode.

Foto latar memakai kolom dan unggahan terpisah dari banner promo. Banner, halaman Promo, detail promo, blok Promo Terbaru bagian bawah, kategori, Google Maps, dan formulir vendor dipertahankan. Komponen kartu Beranda dan CSS yang sama dipakai pada pratinjau editor. Pratinjau langsung memperbarui judul, periode, mode, warna, dan foto pilihan sebelum disimpan; desktop menempatkannya di kanan dan layar kecil menumpuknya di bawah form. Data draf tidak dikirim ke database sampai Simpan perubahan ditekan.

Migration tambahan `2026-12-11-090001_AddPromoCardBackgrounds.php` sudah diterapkan pada database project. Kolom `card_background_mode`, `card_background_color`, dan `card_background_key` ditambahkan tanpa menyemai ulang. Pemeriksaan sidik data sebelum/sesudah memastikan baris lama di 13 tabel tetap sama. Edit judul/jadwal tanpa pengaturan latar baru juga mempertahankan latar sebelumnya.

Unggahan memakai validasi server yang sudah ada: JPG/PNG/WebP asli, maksimal 3 MB, minimal 1280 × 720 piksel, serta batas jumlah piksel. Kode warna dibatasi hex enam digit; nilai CSS/URL tidak diterima. Hak akses konten, CSRF, versi rekaman, dan pencatatan aktivitas tetap berlaku. Foto latar yang nonaktif, di luar periode promo, sudah diganti, atau tidak digunakan dalam mode Foto tidak diterbitkan melalui endpoint media publik.

Hasil pemeriksaan:

- PHPUnit: **44 tes / 372 assertion lulus**; sintaks PHP dan tiga berkas JavaScript yang berubah valid.
- MySQL: **22 pemeriksaan integrasi lulus** pada skema sementara, termasuk seluruh migration.
- HTTP produksi terisolasi: otomatis/warna/foto, penggantian dan penghapusan foto, pemeliharaan banner, foto hilang, penolakan MIME palsu/resolusi kecil/berkas besar, penolakan mode tidak valid, privasi media, Editor Konten dan Super Admin, penolakan Admin Vendor, serta CSRF lulus. Alur vendor dan pemeriksaan lama juga lulus.
- Browser desktop sekitar 1280 piksel: dua kartu sejajar; warna terang menghasilkan teks hitam, warna kosong kembali ke gradien, foto draf memakai Blob lokal dan judul langsung berubah. Foto baru disimpan melalui form QA lalu tampil pada Beranda; tombol membuka detail promo.
- Browser ponsel 390 piksel: form dan pratinjau bertumpuk tanpa overflow horizontal; foto dan gradien tampil jelas, kartu satu kolom dan tombol tetap dapat digunakan. Tidak ada dependensi tambahan.
- Project asli `http://localhost:8080/`, `/admin/login`, dan `/promo` merespons HTTP 200 setelah migration; kartu lama memakai gradien bawaan. Pengujian unggahan dan perubahan isi menggunakan database QA terpisah; data asli tidak dipakai untuk percobaan.

File yang diubah/ditambahkan:

- Data: `app/Config/AdminContent.php`, `app/Services/AdminContent.php`, `app/Models/PublicContentModel.php`, `app/Helpers/public_site_helper.php`, dan migration tambahan di atas.
- Tampilan: `app/Views/Public/home.php`, `app/Views/Public/Components/home_promo_card.php`, `app/Views/Layouts/public.php`, `app/Views/Admin/content_form.php`, `app/Views/Admin/Components/head.php`, `app/Views/Admin/Components/promo_background.php`, dan `app/Views/Admin/Components/promo_preview.php`.
- Aset: `public/assets/css/promo-card.css`, `public/assets/css/admin.css`, `public/assets/js/promo-preview.js`, `public/assets/js/public.js`, dan `public/assets/js/homepage-preview.js`.
- Pengujian: `tests/feature/AdminManagementTest.php`, `scripts/test-admin-http.py`, serta dokumen ini.

Permintaan berikutnya mengenai latar kartu produk baru dibuatkan prompt; fitur produk belum diubah.

## Background seluruh bagian Produk — 11 Desember 2026

Permintaan yang dilaksanakan adalah latar seluruh area Produk (judul dan daftar), bukan latar masing-masing kartu. Pengaturannya tersedia pada **Kelola Homepage → Latar Produk**, URL `/admin/homepage/latar-produk`. Satu pengaturan berlaku di Beranda serta semua hasil pemilihan kategori.

Pilihan yang tersedia: Otomatis (gradien merah hitam yang sama dengan promo), Warna pilihan melalui pemilih warna/kode hex, dan Foto yang bisa diunggah, diganti, atau dihapus. Warna kosong/tidak valid atau foto yang tidak tersedia memakai gradien bawaan. Judul otomatis berwarna hitam/putih sesuai luminans warna; foto menggunakan cover tanpa distorsi dan overlay gelap. Selector CSS hanya memengaruhi latar dan judul bagian Produk. Markup kartu, foto produk, teks, ukuran serta grid tetap sama.

Preview memakai halaman Beranda publik yang sama dalam iframe editor Homepage. Warna dan foto draf langsung diperbarui sebelum disimpan, termasuk gambar Blob lokal yang belum diunggah. Editor mengarahkan preview ke bagian Produk. Panel bertumpuk pada layar kecil. Unggahan memakai validasi server JPG/PNG/WebP asli, maksimal 3 MB, minimal 1280 × 720 piksel, dan batas jumlah piksel yang sudah berlaku. Pengaturan memakai CSRF, izin pengelolaan konten, audit, dan record_version untuk menolak form lama. Tidak ada rute tambah/hapus pengaturan: hanya satu halaman pengaturan yang dapat diperbarui.

Migration tambahan `2026-12-11-100001_CreateHomepageProductBackgrounds.php` membuat tabel `homepage_product_backgrounds` beserta satu pengaturan awal Otomatis. Migration sudah diterapkan ke database project. Sidik data seluruh baris pada 13 tabel lama sebelum/sesudah identik; akun, produk, kategori, promo, cabang, dan data vendor dipertahankan. Foto background disimpan terpisah dari foto produk. Media background hanya diterbitkan saat digunakan dalam mode Foto.

Hasil pemeriksaan:

- **46 tes / 405 assertion PHPUnit lulus**, dan **23 pemeriksaan integrasi MySQL lulus** pada skema sementara. Sintaks PHP/JavaScript yang berubah diperiksa.
- Runner HTTP produksi dengan database QA terpisah lulus: default, warna terang/gelap, warna tidak valid, preview tanpa menyimpan, kategori Makanan/Minuman, foto, penggantian/penghapusan, fallback, penolakan MIME palsu/resolusi rendah/berkas besar, privasi media, stale form, Editor Konten/Super Admin, penolakan Admin Vendor, dan CSRF. HTML kartu produk dan data produknya tetap identik selama perubahan latar.
- Browser desktop sekitar 1280 piksel: latar memenuhi seluruh area Produk, kartu tetap putih dan teks produk tetap gelap. Preview warna terang memakai judul hitam; foto pilihan 1440 × 960 piksel muncul sebagai Blob lokal sebelum disimpan. Penyimpanan melalui akun Editor Konten QA berhasil dan foto tampil pada Beranda serta filter Makanan.
- Browser ponsel 390 piksel: form dan preview bertumpuk tanpa overflow horizontal; foto mencakup area Produk dengan proporsi terjaga, judul terbaca, dan kartu tetap seperti sebelumnya. Viewport pengujian sudah dikembalikan.
- Project asli `/`, `/?kategori=makanan`, `/admin/login`, dan `/promo` pada `http://localhost:8080` merespons HTTP 200. Default gradien dan kartu produk asli diperiksa melalui browser. Pilihan warna/foto untuk percobaan hanya disimpan di database QA. Server dan data QA dibersihkan setelah pemeriksaan.

File yang ditambahkan/diubah:

- Data/server: `app/Database/Migrations/2026-12-11-100001_CreateHomepageProductBackgrounds.php`, `app/Config/AdminContent.php`, `app/Config/Routes.php`, `app/Services/AdminContent.php`, `app/Models/PublicContentModel.php`, `app/Controllers/Admin/HomepagePreview.php`, `app/Helpers/public_site_helper.php`.
- Tampilan: `app/Views/Public/home.php`, `app/Views/Admin/content_form.php`, `app/Views/Admin/Components/products_background.php`, `app/Views/Admin/Components/homepage_tabs.php`, `app/Views/Admin/Components/homepage_preview.php`, `app/Views/Admin/Components/head.php`.
- Aset: `public/assets/css/public.css`, `public/assets/css/admin.css`, `public/assets/js/products-background.js`, `public/assets/js/public.js`, `public/assets/js/homepage-preview.js`.
- Pengujian/dokumentasi: `tests/feature/AdminManagementTest.php`, `scripts/test-admin-http.py`, `scripts/test-mysql.php`, dan dokumen ini.

Tidak ada library baru atau perubahan pada halaman Promo, kategori, Google Maps, formulir vendor, akun, maupun pengaturan server.

### Pembaruan cache aset background Produk

Setelah laporan background masih putih, HTML localhost port 80 dan 8080 diperiksa: pengaturan sudah Otomatis dan CSS server sudah berisi gradien, tetapi URL aset belum memakai versi. Layout publik dan head admin sekarang menambahkan versi waktu perubahan file pada CSS publik/admin serta JavaScript publik, preview Homepage, dan pengaturan latar Produk. Browser dapat mengambil versi baru tanpa terus menggunakan aset lama yang tersimpan. Tidak ada perubahan data atau warna yang dipilih admin.

Sintaks dua template PHP dan respons HTTP aset berversi lulus. Pemeriksaan browser pada `http://localhost:8080/?kategori=makanan#produk` memastikan background bagian Makanan berupa gradien merah hitam, judul putih, dan kartu produk tetap putih.

## Pilihan latar untuk kartu Promo Terbaru — 11 Desember 2026

Kartu teks pada blok Promo Terbaru kini menggunakan pengaturan latar promo yang sama dengan kartu Ambil Promo: Otomatis, Warna pilihan, atau Foto. Pengaturan ada di Kelola Promo → Edit → Latar kartu promo di Beranda. Satu perubahan berlaku pada kedua penempatan promo yang sama. Tanpa pilihan, kartu menggunakan gradien merah hitam. Warna teks mengikuti kontras warna dan foto menggunakan overlay yang sama. Banner di sisi kanan, susunan konten, periode, dan tautan detail dipertahankan.

Editor menampilkan dua pratinjau. Warna, foto pilihan, judul, periode, serta deskripsi Promo Terbaru langsung diperbarui sebelum disimpan. Panel preview desktop dapat digulir agar kedua kartu tetap dapat diperiksa; ponsel menggunakan susunan bertumpuk. CSS kartu dan JavaScript preview diberi versi pada URL aset untuk menghindari style lama yang tersimpan di browser. Tidak ada migration atau perubahan data lama.

Pemeriksaan: 46 tes / 405 assertion PHPUnit lulus dan seluruh runner HTTP produksi terisolasi lulus, termasuk verifikasi warna dan foto pada blok Promo Terbaru. Browser project asli memastikan gradien merah hitam serta teks putih tampil. Pada data QA, kedua preview berubah ke warna #fff0cc dengan teks hitam, deskripsi draf ikut berubah, dan foto 1440 × 960 tampil sebagai Blob pada keduanya sebelum disimpan. Pilihan warna disimpan melalui Editor Konten QA lalu tampil pada Beranda. Layar 390 piksel tidak mengalami overflow horizontal dan tombol Lihat Promo membuka detail yang benar. Server/database QA dibersihkan setelah pemeriksaan.

File yang berubah: `app/Views/Public/Components/promo_banner.php`, `public/assets/css/promo-card.css`, `app/Views/Admin/Components/promo_background.php`, `app/Views/Admin/Components/promo_preview.php`, `public/assets/js/promo-preview.js`, `public/assets/css/admin.css`, `app/Views/Layouts/public.php`, `app/Views/Admin/Components/head.php`, `scripts/test-admin-http.py`, dan dokumen ini.

## Panduan Layanan menjadi preview empat tahap — 11 Desember 2026

Bagian Panduan Pengajuan Produk di `/layanan#form-pengajuan` sekarang hanya pratinjau. Pengunjung dapat memilih Identitas, Produk, Dokumen, dan Review melalui tautan tahap atau tombol Tahap sebelumnya/berikutnya. Tautan memakai GET `?tahap=1..4` sehingga tetap bekerja tanpa JavaScript. Seluruh kolom, pilihan kategori, unggahan, persetujuan, dan tombol kirim contoh dinonaktifkan. Tidak ada elemen form, nama input pengiriman, atau identitas draf pada Panduan.

Nama kolom identitas dan produk diambil dari `VendorForm`, sedangkan daftar dokumen memakai `VendorPortal::DOCUMENTS`, agar panduan mengikuti persyaratan formulir sebenarnya. Tahap Review menjelaskan ringkasan yang diperiksa dan akses Cek Status setelah pengajuan sebenarnya berhasil. Keterangan Pratinjau menjelaskan bahwa kolom tidak dapat diisi atau menyimpan data.

Membuka Layanan tidak lagi membuat draf dan tidak membaca/menampilkan isi draf yang sudah ada. Tombol Ajukan Produk membuka `/pengajuan-vendor`, tempat formulir pengajuan sebenarnya tetap berjalan. Tautan GET tahap Layanan yang lama diarahkan ke portal pengajuan; POST dari formulir lama tetap diproses melalui alur vendor sebenarnya untuk menjaga kompatibilitas halaman yang sudah terbuka.

Pemeriksaan:

- **49 tes / 549 assertion PHPUnit lulus**, termasuk empat tahap tanpa input aktif, tidak membuat pengajuan/draf, tidak mengubah/membocorkan draf lama, tautan lama, dan formulir sebenarnya yang tetap dapat diisi.
- Seluruh runner HTTP produksi terisolasi lulus. Alur aktual dimulai melalui portal vendor, dilanjutkan identitas, dua produk/foto, kembali/lanjut dengan draf tetap tersimpan, dokumen wajib, persetujuan, pengiriman, nomor registrasi, Cek Status, revisi, serta persetujuan admin. Pemeriksaan keamanan dan fitur lain tetap lulus.
- Website asli localhost:8080 merespons HTTP 200 pada seluruh tahap Panduan, tanpa form aktif atau draft_id. Sintaks empat file PHP yang berubah valid.
- Browser desktop dan ponsel 390 piksel: tahap 1–4 dapat dibuka, kolom identitas terkunci, enam unggahan dokumen terkunci, dan tombol Kirim pengajuan (contoh) terkunci. Tidak ada overflow horizontal. Tombol Ajukan Produk membuka portal sebenarnya dengan tombol Mulai pengajuan yang aktif. Tidak ada pengajuan uji dikirim ke database asli.
- Tidak ada migration, library baru, atau perubahan data/konten halaman lain. Server dan database QA dibersihkan setelah pemeriksaan.

File yang berubah/ditambahkan: `app/Controllers/Vendor/Application.php`, `app/Config/Routes.php`, `app/Views/Public/services.php`, `app/Views/Public/Components/vendor_guide.php`, `public/assets/css/public.css`, `tests/feature/ServicesGuideTest.php`, `scripts/test-admin-http.py`, dan dokumen ini.

### Perpindahan tahap Panduan tanpa reload

Keempat panel preview sekarang tersedia pada halaman yang sama. JavaScript khusus Layanan menampilkan panel yang dipilih, memperbarui judul, indikator tahap, serta tombol sebelumnya/berikutnya tanpa memuat ulang halaman atau mengikuti anchor. Posisi gulir dipertahankan. URL tahap diperbarui dengan replaceState agar tahap yang dipilih tetap terbuka ketika halaman sengaja di-refresh. Tautan GET tetap disediakan sebagai fallback tanpa JavaScript; seluruh kolom preview tetap disabled dan tanpa form pengiriman.

Pemeriksaan browser localhost:8080 pada desktop dan ponsel 390 piksel berhasil. Klik tahap Dokumen dan Review mempertahankan posisi desktop sekitar 1194,67 piksel. Pada ponsel, seluruh urutan 1→2→3→4 mempertahankan posisi 1392,67 piksel. Hanya satu panel yang terlihat, indikator aktif mengikuti tahap, dan tidak ada overflow horizontal. Navigasi sebelumnya/berikutnya melalui Enter berhasil; tombol kirim contoh tetap terkunci. Refresh manual pada tahap 4 membuka kembali panel 4. PHPUnit lulus **49 tes / 729 assertion** dan sintaks JavaScript valid. Tidak ada perubahan pada alur pengajuan sebenarnya atau data.

File yang berubah: `app/Views/Public/Components/vendor_guide.php`, `public/assets/js/vendor-guide.js` (baru), `app/Views/Layouts/public.php`, `public/assets/css/public.css`, dan dokumen ini.

## Background pembuka dan kartu Profil Perusahaan di Tentang Kami

Bagian pembuka `/tentang` kini memakai gradien merah–hitam secara otomatis. Di Admin → Halaman Tentang → Background Tentang Jember Mart, pengelola konten dapat memilih Otomatis, Gradien pilihan (dua warna dan arah 0–360°), atau Foto. Foto latar terpisah dari Foto perusahaan. Foto dapat diganti atau dihapus; foto yang tidak tersedia kembali memakai gradien bawaan. Judul dan deskripsi menggunakan warna teks berdasarkan kontras, dengan overlay untuk foto atau gradien yang membutuhkan bantuan keterbacaan. Foto memakai object-fit cover tanpa distorsi. Paragraf rata kiri, lebar baca dibatasi, dan padding/ukuran huruf menyesuaikan layar.

Pratinjau langsung memakai template halaman publik yang sama. Nama, deskripsi, isi profil, gradien, arah, dan foto pilihan diperbarui sebelum Simpan perubahan; foto pilihan menggunakan Blob lokal dan preview tidak menulis ke database. Desktop memakai form kiri dan preview kanan, sedangkan ponsel bertumpuk. Preview serta penyimpanan memerlukan CSRF dan hak kelola konten. Unggahan diperiksa MIME/ekstensi, maksimal 3 MB, minimal 1280 × 720 piksel; disarankan 1920 × 1080. Nama penyimpanan dibuat oleh server. Pemeriksaan versi data mencegah formulir lama menimpa perubahan terbaru.

Kartu Sejarah, Visi, Misi, dan Nilai Perusahaan memakai ikon seragam, latar putih, border tipis, sudut membulat, serta bayangan ringan. Desktop dua kolom dan ponsel satu kolom. Hover berdurasi 220 ms mengangkat kartu 4 piksel dan memberi aksen border merah. Kartu informatif tidak diberi peran tombol atau fokus palsu; kontrol interaktif mempertahankan indikator fokus. prefers-reduced-motion meniadakan transisi dan pergeseran. Teks/database tidak ditulis ulang; format daftar hanya merapikan penanda poin yang sudah tersimpan, dan seluruh teks di-escape.

### Hasil pengujian

- PHPUnit: **53 tes / 800 assertion lulus**. Mencakup kontras gradien, fallback, isi profil dan kontak tetap, preview tanpa penyimpanan, validasi, hak akses, serta escaping/format daftar.
- MySQL: **24 pemeriksaan lulus**, termasuk kolom baru. Migration tambahan sudah diterapkan pada database project. Fingerprint seluruh data lama di **14 tabel** sebelum/sesudah sama; tidak ada penghapusan, reseed, atau perubahan isi data lama.
- Runner HTTP mode production dengan database terisolasi: seluruh pemeriksaan lulus. Mencakup preview tanpa simpan, gradien terang/gelap/campuran, foto/ganti/hapus/fallback, penolakan unggahan tidak valid/terlalu kecil/terlalu besar, hak peran, stale form, CSRF, serta kesamaan HTML lokasi/kontak/footer. Pengujian regresi Promo, Produk, cabang, login, dan pengajuan vendor hingga verifikasi juga lulus.
- Browser project asli: gradien otomatis dan deskripsi rata kiri tampil. Desktop menampilkan kartu dua kolom; hover terukur translateY(-4px), border merah, dan durasi 0.22s. Ponsel 390 × 844 menampilkan satu kolom dengan isi utuh dan tanpa overflow horizontal.
- Browser admin pada data QA: gradien #fff0cc → #ffffff arah 90° dan nama draf berubah di preview sebelum disimpan. Foto 1440 × 960 muncul dari Blob lokal dengan overlay dan object-fit cover. Simpan berhasil, foto tampil pada halaman publik QA di desktop dan ponsel. Form/preview admin menjadi satu kolom pada 390 piksel tanpa overflow horizontal. Tidak ada konten uji disimpan ke database asli.
- Reduced motion diperiksa melalui aturan CSS yang menonaktifkan transisi dan transform hover. Browser pengujian tidak menyediakan emulasi prefers-reduced-motion, sehingga perubahan preferensi sistem tidak diuji secara visual. Ukuran viewport pengujian dikembalikan setelah pemeriksaan.
- Sintaks PHP dan JavaScript yang berubah valid. Aset yang berubah memakai versi waktu modifikasi file. Tidak ada library baru. Server dan database QA dibersihkan setelah pemeriksaan.

### File yang diubah atau ditambahkan

- Data/server: `app/Database/Migrations/2026-12-11-110001_AddAboutHeroBackground.php` (baru), `app/Config/AdminContent.php`, `app/Config/Routes.php`, `app/Services/AdminContent.php`, `app/Models/PublicContentModel.php`, `app/Helpers/public_site_helper.php`, `app/Controllers/Admin/Content.php`.
- Tampilan: `app/Views/Public/about.php`, `app/Views/Public/Components/profile_copy.php` (baru), `app/Views/Admin/content_form.php`, `app/Views/Admin/Components/about_background.php` (baru), `app/Views/Admin/Components/homepage_preview.php`, `app/Views/Admin/Components/head.php`.
- Aset: `public/assets/css/public.css`, `public/assets/css/admin.css`, `public/assets/js/about-background.js` (baru), `public/assets/js/homepage-preview.js`, `public/assets/js/public.js`.
- Pengujian/dokumentasi: `tests/feature/AboutAppearanceTest.php` (baru), `scripts/test-admin-http.py`, `scripts/test-mysql.php`, dan dokumen ini.

Lokasi cabang, Google Maps, kontak, navigasi, footer, Promo, Panduan, dan alur pengajuan/vendor dipertahankan. Tidak ada pengaturan background tambahan yang perlu diisi agar tampilan baru muncul: mode kosong otomatis memakai gradien bawaan.

## Perapian Kontak Kami — 12 Desember 2026

Bagian `#kontak` pada Tentang Kami diperbarui dengan pengantar singkat, kartu putih bersudut membulat/border/bayangan ringan, serta ikon merah seragam. Desktop memakai formulir kiri dan Detail Kontak kanan dengan bagian atas sejajar. Ponsel memakai satu kolom. Label tetap terhubung ke input; placeholder menjelaskan isi yang diperlukan. Tombol merah Buka aplikasi email memiliki ikon amplop dan keterangan bahwa pesan harus diperiksa serta dikirim melalui aplikasi email.

Data nomor telepon, email, dan alamat tetap bersumber dari profil admin. Baris alamat yang sudah tersimpan dipisahkan dengan jarak dan garis tipis, tanpa menambah nama cabang atau mengubah alamat. Tautan telepon/email dipertahankan. Tidak ada perubahan database, migration, layanan email, penyimpanan pesan, atau library baru.

Validasi JavaScript menolak kolom kosong/berisi spasi, email tidak valid, dan panjang berlebih; petunjuk berbahasa Indonesia terhubung melalui aria-describedby, status kesalahan menggunakan aria-invalid, dan fokus diarahkan ke kolom pertama yang perlu diperbaiki. Tanpa JavaScript, validasi HTML required/type/email/maxlength serta action mailto yang sudah ada dipertahankan. Nama, email, dan pesan tetap diencode sebelum dimasukkan ke mailto. Tautan Buka kembali aplikasi email disediakan setelah pesan disiapkan, tanpa mengklaim pesan telah terkirim. Perubahan input menyembunyikan status lama. Fokus keyboard terlihat dan transisi tombol dihentikan saat reduced motion aktif.

### Hasil pemeriksaan Kontak Kami

- **53 tes / 800 assertion PHPUnit lulus**. Sintaks template PHP dan JavaScript valid.
- Browser desktop: dua kartu sejajar, ikon tampil, tombol merah, dua alamat terpisah, dan informasi kontak sesuai data yang sudah tersimpan.
- Browser ponsel **390 × 844**: form dan Detail Kontak bertumpuk, seluruh isi/tombol/alamat terbaca, tidak ada overflow horizontal. Viewport dikembalikan setelah pemeriksaan.
- Kolom kosong maupun hanya spasi ditolak; email `email-salah` menampilkan petunjuk Indonesia. Fokus berpindah ke kolom pertama yang salah. Navigasi Tab dari Nama lengkap menuju Email berhasil dan outline fokus terlihat.
- Form valid menghasilkan `mailto:halo@jembermart.id` dengan subject dan body berisi nama, email, serta pesan. Encoding terverifikasi untuk `&`, `+`, `%`, `?`, baris baru, `#`, `=`, dan emoji. Tautan telepon tetap `tel:+6281234567890`, sesuai data profil saat pengujian.
- **Batas pengujian:** browser pengujian memblokir navigasi ke aplikasi email eksternal. Tautan mailto yang dihasilkan sudah diperiksa, tetapi aplikasi email sistem tidak dibuka dan tidak ada email yang dikirim. Tautan telepon diperiksa tanpa melakukan panggilan. Reduced motion diperiksa pada aturan CSS; emulasi preferensi tersebut tidak tersedia di browser pengujian.
- Aset CSS/JavaScript tetap memakai versi filemtime melalui layout yang sudah ada, sehingga perubahan mendapatkan URL versi baru. Pembuka Tentang Kami, kartu Profil Perusahaan, Maps/cabang, navigasi, footer, Promo, Panduan, dan alur vendor tidak diubah.

File yang diubah: `app/Views/Public/about.php` (hanya bagian Kontak Kami), `public/assets/css/public.css` (style kontak), `public/assets/js/public.js` (handler formulir kontak), serta dokumen ini.

## Banner carousel teratas halaman Promo — 12 Desember 2026

Banner teratas `/promo` kini menggunakan komponen carousel dengan satu slide terlihat, panah, indikator, keyboard kiri/kanan, dan gesture swipe. Menu Kelola Promo memiliki tab **Banner Carousel** (`/admin/promo/banner-carousel`) untuk daftar/tambah/edit/hapus, urutan, dan status aktif. Pengaturan desain meliputi judul, deskripsi, gambar utama/teks alternatif, background otomatis merah–hitam/gradien dua warna beserta arah/foto, posisi teks kiri/kanan, label tombol, dan tujuan daftar promo atau detail promo internal. Foto menggunakan overlay, gambar utama object-fit contain, dan teks mengikuti kontras. Jika promo tujuan tidak lagi tersedia/aktif/berlaku, tombol kembali ke daftar promo. Tidak ada URL bebas dari input admin.

Migration tambahan membuat `promo_slides` dan `promo_carousel_settings`. Banner promo yang tersimpan pada `homepage_contents` disalin tanpa mengubah sumbernya. Pada database project ini tidak ada record `promo_hero` yang tersimpan; banner sebelumnya berasal dari template bawaan, sehingga halaman tetap menggunakan judul/deskripsi/foto lama sebagai fallback sampai admin menambahkan slide. Tidak ada konten promo baru atau data contoh yang ditambahkan ke database asli. Data lama pada **15 tabel** memiliki fingerprint sebelum/sesudah migration yang sama. Tidak ada reseed.

Preview admin memakai komponen publik yang sama, dengan viewport preview desktop 1100 piksel yang diperkecil agar muat. Dua gambar pilihan menggunakan Blob lokal; draft tidak ditulis ke database. Form/preview bertumpuk pada ponsel. Preview hanya mengizinkan iframe same-origin pada endpoint khusus, tetap memerlukan login/hak kelola konten, CSRF untuk POST, dan cache private/no-store. Semua konten teks di-escape, warna dibatasi hex, arah/urutan/divalidasi server, dan unggahan memakai pemeriksaan MIME/ekstensi/ukuran/resolusi yang sudah ada (maksimal 3 MB, minimal 1280 × 720).

Autoplay nonaktif secara bawaan; admin dapat mengaktifkan dengan interval 5–30 detik pada **Atur putar otomatis**. Pengunjung mendapatkan tombol jeda/putar. Rotasi berhenti saat hover, fokus berada dalam carousel, tab tidak terlihat, atau reduced motion aktif. Slide tersembunyi memakai hidden, inert, dan visibility hidden; tinggi semua panel tetap diperhitungkan setelah JavaScript aktif agar pergantian tidak menggeser halaman. Kontrol disembunyikan saat hanya ada satu slide; tanpa JavaScript slide pertama dan anchor Jelajahi tetap tersedia. Aset baru/perubahan memakai versi filemtime.

### Pengujian carousel

- **58 tes / 846 assertion PHPUnit lulus**, termasuk CRUD dan audit, hak Super Admin/Editor Konten/penolakan Admin Vendor, stale form, preview tanpa simpan, escaping, validasi tujuan/warna/arah/interval, urutan/status, fallback promo tujuan terhapus, serta migration penyalinan banner lama.
- **26 pemeriksaan MySQL lulus** pada schema sementara; schema tersebut dibersihkan.
- Runner HTTP production terisolasi lulus untuk CRUD carousel, CSRF, role, stale form, preview, header same-origin/no-store, unggahan tidak valid/terlalu kecil/terlalu besar, foto/hapus/fallback, dan kerahasiaan gambar slide nonaktif. HTML daftar/detail promo setelah banner tetap sama. Pemeriksaan regresi vendor sampai verifikasi, cabang/Maps, background Produk/Promo/Tentang Kami, login, serta header keamanan lulus.
- `node scripts/test-promo-carousel.cjs` lulus: panah/indikator/wrap, keyboard/fokus preventScroll, swipe horizontal/vertikal/pembatalan, satu slide, autoplay, jeda/lanjut, hover/fokus, tab tidak terlihat, dan reduced motion. Pengujian menggunakan model DOM sementara tanpa library.
- Browser project asli: fallback menampilkan gambar lama 6000 piksel tanpa kotak kosong, kontrol satu slide tersembunyi, dan Jelajahi menggulir ke judul Promo Aktif yang tetap terlihat.
- Browser admin QA: gradien #fff0cc → #ffffff arah 90° muncul di preview dengan teks hitam dan posisi teks kanan. Gambar utama dan foto background 1440 × 960 yang baru dipilih muncul bersamaan dari Blob sebelum disimpan. Penggantian gambar disimpan melalui Editor Konten, lalu foto tampil di publik. Tombol internal membuka detail Promo Terbaru Uji 0 yang benar.
- Browser desktop dan ponsel 390 × 844: hanya satu slide terlihat, kontrol dan Enter/panah keyboard bekerja, slide lain inert, autoplay 5 detik berpindah, dan tombol jeda berubah menjadi Putar otomatis. Perpindahan pada ponsel mempertahankan scroll 119.33 piksel serta tinggi 485.42 piksel. Tidak ada overflow horizontal; editor ponsel satu kolom. Viewport dikembalikan setelah pemeriksaan.
- Batas pengujian: gesture sentuh dan reduced motion diverifikasi melalui pengujian event/timer JavaScript serta aturan CSS; browser pengujian tidak menyediakan emulasi sentuhan atau preferensi reduced motion untuk pengujian visual perangkat nyata. Tanpa JavaScript diverifikasi melalui HTML awal: hanya slide pertama terbuka dan tujuan tombol berupa anchor biasa.
- Tidak ada library baru. Server, database, dan unggahan QA dibersihkan setelah pemeriksaan. Daftar Promo Aktif pada screenshot permintaan berikutnya belum diubah.

### File carousel yang ditambahkan/diubah

- Data/server: `app/Database/Migrations/2026-12-12-000001_CreatePromoCarousel.php` (baru), `app/Config/AdminContent.php`, `app/Config/Routes.php`, `app/Services/AdminContent.php`, `app/Models/AdminContentModel.php`, `app/Models/PublicContentModel.php`, `app/Controllers/PublicSite/Website.php`, `app/Controllers/Admin/Content.php`, `app/Filters/RequestSafety.php`, `app/Helpers/public_site_helper.php`.
- Tampilan: `app/Views/Public/promos.php`, `app/Views/Public/Components/promo_carousel.php` (baru), `app/Views/Layouts/public.php`, `app/Views/Admin/content_form.php`, `app/Views/Admin/content_list.php`, `app/Views/Admin/Components/head.php`, `app/Views/Admin/Components/homepage_preview.php`, `app/Views/Admin/Components/promo_tabs.php` (baru), `app/Views/Admin/Components/carousel_fields.php` (baru), `app/Views/Admin/carousel_preview_document.php` (baru).
- Aset: `public/assets/css/promo-carousel.css` (baru), `public/assets/css/admin.css`, `public/assets/js/promo-carousel.js` (baru), `public/assets/js/carousel-editor.js` (baru), `public/assets/js/homepage-preview.js`.
- Pengujian/dokumentasi: `tests/feature/PromoCarouselTest.php` (baru), `tests/feature/AdminManagementTest.php`, `scripts/test-promo-carousel.cjs` (baru), `scripts/test-admin-http.py`, `scripts/test-mysql.php`, dan dokumen ini.

## Perapian bagian Promo Aktif — 12 Desember 2026

Bagian `#promo-aktif` memakai kartu putih bersudut membulat, border tipis, bayangan ringan, serta tombol merah Lihat detail. Ditambahkan pengantar singkat. Satu promo memakai kartu lebar dengan gambar kiri/informasi kanan pada desktop; dua promo memakai dua kolom; tiga atau lebih memakai tiga kolom pada desktop dan dua pada tablet. Layar hingga 780 piksel memakai satu kolom dengan gambar di atas. Susunan status, judul, periode, ringkasan, dan tombol dipertahankan konsisten. Ringkasan dibatasi tiga baris dan tombol berada di bagian bawah kartu.

Gambar memakai object-fit contain agar poster tetap utuh tanpa distorsi. Media yang tidak tersedia memakai ikon promo seragam. Bila file ada tetapi gagal dimuat, JavaScript khusus bagian ini menyembunyikan gambar rusak dan memperlihatkan ikon cadangan. Kondisi tanpa promo menggunakan pesan singkat dan ikon tanpa kartu produk kosong. Hover hanya mengubah border/bayangan selama 220 ms, fokus keyboard mendapat outline merah, dan reduced motion meniadakan transisi.

Seluruh teks penawaran, periode, status, gambar, serta tautan tetap menggunakan data dan helper yang sudah ada. Query pemilihan promo tidak diubah. Tidak ada migration atau perubahan database asli, hak akses, pengelolaan admin, maupun library tambahan. CSS dan JavaScript baru hanya menargetkan `#promo-aktif` dan memakai versi filemtime. Carousel, blok Promo pilihan, halaman detail, kartu Beranda, navigasi, footer, Maps, dan vendor dipertahankan.

### Hasil pemeriksaan Promo Aktif

- **58 tes / 846 assertion PHPUnit lulus**, termasuk pemeriksaan pemilihan promo aktif/periode dan tautan detail yang sudah ada. Sintaks dua template PHP serta JavaScript baru valid.
- Seluruh runner HTTP production terisolasi lulus, termasuk regresi carousel (CRUD/preview/akses/unggahan/CSRF), pemilihan promo, cabang, vendor hingga verifikasi, background Produk/Promo/Tentang Kami, dan login/keamanan respons.
- Website asli: satu promo tampil horizontal pada desktop dengan gambar utuh, tombol merah, dan isi dari database. Navigasi Shift+Tab menampilkan outline fokus merah pada tombol; Enter membuka `/promo/desember-sale` dengan konten detail yang benar. Pada 390 × 844, kartu menjadi vertikal tanpa overflow horizontal.
- Data QA: tiga promo menampilkan tiga kolom masing-masing sekitar 378.67 piksel pada viewport 1280. Tombol ketiganya memiliki posisi vertikal yang sama meskipun panjang ringkasan berbeda; computed line-clamp bernilai 3. Dua promo menampilkan dua kolom masing-masing sekitar 580 piksel. Susunan beberapa promo pada 390 piksel menjadi satu kolom tanpa overflow.
- Data QA: file hilang dan file yang sengaja berisi bukan gambar sama-sama memakai ikon cadangan; gambar rusak tidak ditampilkan. Tombol pada kartu tanpa gambar tetap membuka detail promo yang sesuai. Foto QA 1440 × 960 memakai contain, sehingga tidak terpotong.
- Hover pada browser menghasilkan border merah dan bayangan 10px/28px dengan durasi 0.22s. Reduced motion diperiksa melalui aturan CSS; emulasi preferensi tersebut tidak tersedia pada browser pengujian.
- Kondisi nol promo diuji pada desktop/ponsel: pesan kosong tampil, tanpa kartu promo maupun elemen img di bagian Promo Aktif. Data pengujian hanya di SQLite/unggahan QA terisolasi; tidak ada promo contoh ditambahkan ke database asli. Viewport dikembalikan dan server/database/unggahan QA dibersihkan.

File yang diubah: `app/Views/Public/promos.php` (hanya bagian Promo Aktif), `app/Views/Public/Components/promo_card.php`, `app/Views/Layouts/public.php` (pemuatan aset berversi), `public/assets/css/active-promos.css` (baru), `public/assets/js/active-promos.js` (baru), serta dokumen ini.

## Daftar layanan dan navigasi pintas — 12 Desember 2026

Bagian `#daftar-layanan` kini memakai latar lembut, pengantar singkat, kartu putih dengan sudut membulat, border tipis, bayangan ringan, serta aksen merah. Satu layanan tampil melebar dengan gambar kiri dan teks kanan pada desktop; dua layanan memakai dua kolom; tiga atau lebih memakai tiga kolom desktop/dua tablet. Ponsel satu kolom dengan gambar di atas. Gambar memakai object-fit contain tanpa distorsi/pemotongan. Gambar hilang atau gagal dimuat menampilkan ikon layanan yang seragam; ikon mengambil pilihan admin yang dikenali atau fallback toko.

Deskripsi singkat ditampilkan utuh. Deskripsi di atas 320 karakter memiliki ringkasan dan kontrol native details/summary **Baca deskripsi lengkap / Ringkas deskripsi**. Kontrol ini benar-benar membuka seluruh isi yang tersimpan, dapat dipakai melalui keyboard, dan bekerja tanpa JavaScript. Teks lengkap tidak diubah dan tetap di-escape. Tidak ada tautan halaman detail layanan buatan, pointer pada kartu noninteraktif, atau tombol tanpa fungsi. Keadaan tanpa layanan menampilkan pesan singkat dan ikon tanpa kartu kosong/gambar rusak.

Bar hitam diganti empat kartu navigasi pintas berikon dan keterangan singkat. Desktop empat item sejajar dan ponsel dua kolom. Tujuan tetap: Layanan → `#daftar-layanan`, Produk → `/#produk`, Panduan → `#form-pengajuan`, Bantuan → `/tentang#kontak`. Anchor internal mendapat scroll-margin agar judul tujuan terlihat. Hover 220 ms hanya pada tautan; fokus keyboard berupa outline merah. Reduced motion menonaktifkan transisi. Style hanya menargetkan daftar layanan dan nav dengan class khusus, sehingga hero, Panduan, dan bagian lain tidak ikut berubah.

### Hasil pemeriksaan Layanan

- **58 tes / 846 assertion PHPUnit lulus**. Setelah menambahkan buka/ringkas deskripsi, pemeriksaan khusus Panduan kembali lulus **3 tes / 324 assertion**. Sintaks template PHP, layout, dan JavaScript valid.
- Seluruh runner HTTP production terisolasi lulus, termasuk Panduan empat tahap read-only dan alur pengajuan vendor sebenarnya sampai verifikasi, serta regresi carousel, cabang, Promo, Produk, Tentang Kami, CSRF, hak akses, dan keamanan respons.
- Website asli: satu layanan tampil horizontal di desktop, gambar object-fit contain, serta judul/deskripsi dari admin tetap sama. Pada 390 × 844, kartu vertikal dan nav dua kolom, tanpa overflow horizontal. Kartu layanan singkat tidak memiliki anchor/tombol palsu.
- Semua pintasan diuji di browser. Produk membuka bagian Produk Terbaru di Beranda; Bantuan membuka Kontak Kami. Judul Layanan terlihat sekitar 156.9 piksel dari atas setelah scroll selesai; judul Panduan sekitar 199.7 piksel. Navigasi Tab menuju Produk berhasil dengan outline fokus yang terlihat. Tahap Dokumen tetap hanya menampilkan satu panel dan kolom tetap disabled.
- Data QA terisolasi: tiga layanan tampil dalam tiga kolom sekitar 378.67 piksel; dua layanan dalam dua kolom sekitar 580 piksel. Media hilang dan media yang sengaja rusak menampilkan ikon; ikon tidak dikenal kembali ke ikon toko. Gambar normal 1440 × 960 tampil proporsional. Pada ponsel grid beberapa layanan menjadi satu kolom tanpa overflow.
- Deskripsi QA yang panjang dapat dibuka/ringkas melalui Enter; teks paling akhir tampil utuh tanpa clipping dan summary mendapat outline fokus. Tampilan tertutup menjaga kartu tetap proporsional.
- Keadaan tanpa layanan diuji desktop/ponsel: tidak ada kartu atau img dalam daftar, pesan kosong tetap rapi. Status aktif, urutan, query database, akun, dan data project asli tidak diubah. Data sintetis hanya berada di SQLite/unggahan QA sementara. Viewport dikembalikan, server/database/unggahan QA dibersihkan.
- Reduced motion diperiksa melalui aturan CSS; browser pengujian tidak menyediakan emulasi preferensi tersebut untuk uji visual. Tidak ada migration atau library baru. CSS/JS baru dimuat dengan versi filemtime, hanya untuk halaman Layanan.

### Konten admin yang perlu dilengkapi

Database asli masih menampilkan judul **Contoh layanan** dengan deskripsi **Isi dengan deskripsi layanan sebelum dipublikasikan.njbhb**. Nama layanan, penjelasan, dan kecocokan fotonya perlu dilengkapi melalui **Kelola Layanan** (`/admin/layanan`) menggunakan informasi perusahaan yang benar. Konten tersebut tidak diganti atau dihapus otomatis.

File yang diubah/ditambahkan: `app/Views/Public/services.php` (daftar layanan/nav pintas), `app/Views/Layouts/public.php` (aset khusus berversi), `public/assets/css/services-list.css` (baru), `public/assets/js/services-list.js` (baru), serta dokumen ini. Hero, template/JavaScript Panduan, formulir vendor, carousel Promo, Beranda, Maps, navigasi utama, dan footer tidak diubah.

## Kartu Produk Terbaru dan preview Homepage — 12 Desember 2026

Kartu produk memakai komponen bersama pada Beranda publik dan preview Homepage. Kartu putih bersudut membulat, border tipis, bayangan ringan, label kategori merah lembut, nama produk menonjol, dan deskripsi tertata. Satu produk horizontal pada desktop, dua produk dua kolom, tiga atau lebih tiga kolom desktop/dua tablet. Pada ponsel di atas 360 piksel digunakan dua kolom untuk beberapa produk; produk tunggal dan layar hingga 360 piksel satu kolom. Area foto memiliki rasio 4:3 untuk kartu grid, dengan object-fit contain serta padding agar seluruh foto tetap terlihat tanpa distorsi.

Media yang belum tersedia atau gagal dimuat menggunakan ikon kategori (makanan/minuman/kecantikan/rumah tangga atau ikon paket). Fallback yang sama ditangani pada iframe preview melalui JavaScript parent. Deskripsi pendek tetap utuh; deskripsi di atas 280 karakter memiliki ringkasan dan details/summary native Baca deskripsi lengkap / Ringkas deskripsi. Pada ponsel ringkasan dibatasi tiga baris, dengan seluruh isi tetap bisa dibuka. Kontrol ini dapat digunakan dengan keyboard dan tanpa JavaScript. Kartu statis tidak memiliki tautan/tombol pembelian, harga, diskon, atau halaman detail buatan. Tidak ada animasi gerak pada kartu; hanya kontrol deskripsi yang memiliki hover/fokus.

Perubahan hanya pada kartu/grid dan aset pendukungnya. Background seluruh bagian Produk tidak disentuh, termasuk template pembungkus, helper, CSS background, dan pengaturan admin warna/foto/gradien. Database, produk, berkas gambar, kategori/relasinya, urutan/status aktif, query penyaringan, serta alur vendor dipertahankan. Tidak ada migration atau library baru. Aset memakai versi filemtime; preview menggunakan partial kartu dan stylesheet yang sama dengan publik.

### Hasil pemeriksaan kartu produk

- **58 tes / 846 assertion PHPUnit lulus**. Sintaks PHP komponen serta JavaScript publik/preview valid. Seluruh runner HTTP production terisolasi lulus, termasuk preview draf, filter kategori, pengaturan background Produk (warna/foto/fallback), privasi unggahan, CSRF/hak akses, serta regresi vendor, carousel, Promo, cabang, dan Tentang Kami.
- Website asli: Mie goreng tampil pada kartu horizontal desktop, foto lama terlihat utuh dengan contain, dan kartu singkat tidak memiliki elemen interaktif palsu. Background tetap warna tersimpan **#f3eded** (rgb 243,237,237) sebelum/sesudah pemeriksaan. Makanan menampilkan produk yang benar; Minuman menampilkan pesan kategori kosong.
- Browser ponsel 390 × 844: produk tunggal menjadi vertikal tanpa overflow. Data QA tiga produk menggunakan dua kolom sekitar 164.54 piksel pada 390 piksel; pada 320 piksel menjadi satu kolom sekitar 272.67 piksel. Desktop 1280 memakai tiga kolom sekitar 378.67 piksel. Filter Makanan menghasilkan dua produk dalam dua kolom sekitar 580 piksel; Minuman menghasilkan satu produk dengan ikon minuman.
- Media QA yang hilang maupun file sengaja bukan gambar menampilkan ikon kategori, dan elemen gambar rusak disembunyikan. Deskripsi panjang dapat dibuka/ringkas melalui Enter; bagian akhir isi lengkap tetap terlihat tanpa clipping. Fokus summary mendapat outline. Pada ponsel ringkasan memakai line-clamp 3; pembukaan isi lengkap tetap tidak menyebabkan overflow horizontal.
- Preview admin melalui Editor Konten QA: nama, kategori, dan deskripsi draf langsung tercermin pada kartu putih dengan foto contain. Foto PNG QA 2000 × 2000 yang baru dipilih muncul dari Blob lokal sebelum disimpan. Ikon cadangan juga tampil di preview. Setelah meninggalkan editor tanpa Simpan, publik tetap menampilkan Produk QA 1 pada kategori Makanan; tidak ada draf dipublikasikan.
- Keadaan nol produk dan kategori tanpa produk diperiksa melalui browser: tidak ada kartu kosong; pesan masing-masing Produk pilihan belum tersedia / Belum ada produk aktif dalam kategori ini tetap sesuai. Data pengujian hanya pada SQLite/unggahan QA sementara; tidak ada perubahan data asli. Viewport dikembalikan dan server/database/unggahan QA dibersihkan.
- Tidak ada animasi/transisi baru pada kartu; kontrol deskripsi menggunakan perubahan tampilan instan dan mengikuti aturan reduced-motion global. Browser tidak menyediakan emulasi preferensi tersebut untuk pemeriksaan visual.

### Foto admin yang perlu diperbaiki

Foto produk **Mie goreng** pada database asli masih berupa tangkapan layar informasi kontak/footer perusahaan. Berkas ini tetap dipertahankan sesuai permintaan. Admin perlu menggantinya dengan foto produk yang benar melalui **Homepage → Produk Unggulan** (`/admin/homepage/produk`). Tidak ada penggantian otomatis atau informasi produk baru yang dikarang.

File yang diubah/ditambahkan: `app/Views/Public/home.php` (grid/partial kartu), `app/Views/Public/Components/product_card.php` (baru), `app/Views/Layouts/public.php` (aset kartu berversi), `public/assets/css/product-cards.css` (baru), `public/assets/js/product-cards.js` (baru), `public/assets/js/homepage-preview.js` (fallback foto kartu dalam preview), serta dokumen ini. Background Produk, kategori, Promo, carousel, Layanan, Panduan, Maps, navigasi, footer, dan alur vendor tidak diubah.

## Animasi teks dan geser otomatis carousel Promo — 17 Desember 2026

Setiap slide memiliki pilihan **Animasi teks** (tanpa animasi, fade up, word stagger, blur in, typewriter, marker highlight) untuk judul dan deskripsi. Animasi diputar setiap kali slide tampil. **Atur geser otomatis** berlaku untuk seluruh carousel: aktif/nonaktif dan durasi 3–15 detik, bawaan aktif 5 detik (menggantikan bawaan lama nonaktif 5–30 detik). Geser otomatis berhenti sementara saat kursor di atas carousel, saat disentuh, saat fokus keyboard berada di dalamnya, dan saat tab tidak terlihat. Reduced motion mematikan animasi dan geser otomatis.

Migration `2026-12-17-090001_AddPromoSlideTextAnimation` menambah kolom `promo_slides.text_animation` (bawaan `none`) dan menerapkan bawaan baru pada `promo_carousel_settings` hanya jika admin belum pernah menyimpannya. Pratinjau admin memutar animasi saat pilihannya diganti atau tombol **Putar ulang di pratinjau** ditekan, bukan setiap kali mengetik.

Durasi juga dapat diisi per slide (3–15 detik) pada form slide. Jika kosong, slide mengikuti durasi umum di Atur geser otomatis. Migration `2026-12-17-100001_AddPromoSlideDuration` menambah kolom `promo_slides.duration_seconds` yang boleh kosong.

Tombol panah dan tombol putar/jeda otomatis dihapus dari carousel publik. Navigasi manual memakai titik, geser di ponsel, atau panah keyboard.

## Animasi judul halaman — 17 Desember 2026

Menu admin **Animasi Judul** (`/admin/animasi-judul`, izin `content`) mengatur animasi judul Beranda, Tentang Kami, dan Layanan. Judul Promo Aktif sengaja tanpa animasi (dihapus 18 Desember 2026). Pilihan: fade up + marker, marker, fade up, word stagger, blur in, reveal, typewriter, dan tanpa animasi. Setiap halaman punya rekomendasi dan contoh langsung. Sebelum pernah disimpan, semua halaman memakai fade up + marker.

Pengaturan disimpan sebagai satu baris `homepage_contents` (`section_key = title_animation`, JSON di `body`), sehingga tidak perlu migration. Baris ini tidak muncul di daftar Bagian halaman. Penyimpanan tetap memakai CSRF, `record_version`, dan catatan aktivitas. Daftar efek ada di `app/Config/TitleAnimation.php`.

Admin juga memilih kata yang diberi marker merah per halaman (kunci `words` pada JSON yang sama). Kata yang berdampingan menyatu dalam satu marker. Jika semua kata dipilih, seluruh judul tetap ditandai walaupun judulnya diganti. Jika kata pilihan tidak ada lagi di judul baru, kata terakhir yang ditandai.

## Pesan Masuk dari Kontak Kami — 17 Desember 2026

Form **Tulis pesan** di `/tentang#kontak` mengirim nama, email, dan pesan ke `POST /tentang/kontak`, lalu menyimpannya di tabel `contact_messages`. Validasi server: nama maksimal 120 karakter, email valid, pesan 10–1.500 karakter. Anti-spam: kolom tersembunyi `situs_tambahan` dan batas 3 pesan per 10 menit per IP. Hash IP hanya disimpan sementara di cache.

Menu admin **Pesan Masuk** (`/admin/pesan-masuk`, izin `messages`) hanya untuk Super Admin. Membuka pesan mengubah status Belum dibaca menjadi Sudah dibaca. Perubahan status manual dan penghapusan memakai CSRF, `record_version`, dan catatan aktivitas tanpa data pengirim. Penghapusan bersifat permanen.

Daftar pesan dapat disaring menurut kata kunci (nama, email, isi), status, dan tanggal WIB. Beberapa pesan pada satu halaman (maksimal 15) dapat dipilih lalu dihapus lewat `POST /admin/pesan-masuk/hapus` setelah halaman konfirmasi. Jika salah satu pesan sudah berubah, tidak ada yang dihapus.

Tombol **Chat WhatsApp** memakai Telepon di Halaman Tentang (`contact_phone`). Tombol hanya tampil untuk nomor berawalan 0, 62, atau +; nomor layanan pendek seperti 1500 169 tidak memiliki tautan WhatsApp.

Migration `2026-12-17-110001_CreateContactMessages` membuat tabel `contact_messages` dan tidak mengubah tabel lain.

## Filter dan hapus beberapa data di daftar admin — 17 Desember 2026

Pola pilih banyak di Pesan Masuk juga berlaku untuk Pengajuan Vendor, Promo, Banner Carousel, Layanan, Lokasi Cabang, Kategori Produk, Produk Unggulan, dan Bagian halaman Homepage. Pilihan (maksimal 15, satu halaman) dikirim ke `POST <alamat daftar>/hapus` (Bagian halaman: `/admin/homepage/hapus`), lalu dikonfirmasi. Jika salah satu data sudah berubah atau kategori masih dipakai produk, tidak ada yang dihapus. Filter aktif dipertahankan.

- **Pengajuan Vendor** (izin `vendor_manage`, hanya Super Admin): data dipindahkan ke Arsip seperti hapus satuan, dokumen dan riwayat tetap tersimpan, dan dapat dipulihkan satu per satu.
- **Konten** (izin `content`): dihapus permanen seperti hapus satuan.
- **Aktivitas Admin** (izin `activity`, hanya Super Admin; filter kata kunci dan tanggal WIB): catatan dihapus permanen. Setiap penghapusan menambah satu catatan baru berisi pelaku dan jumlahnya.
- **Akun Admin** (filter peran dan status) tidak memiliki hapus; akun cukup dinonaktifkan.

## Carousel Promo selebar layar — 18 Desember 2026

Carousel memenuhi lebar layar. Gambar utama mengisi sisinya (bagian bawah di ponsel) dengan `object-fit: cover` dan memudar ke gradasi slide di belakang teks, sehingga tepi gambar dapat terpotong.

## Gaya banner menyatu di halaman lain — 18 Desember 2026

Gaya carousel Promo dipakai juga di hero Beranda, kartu Promo Terbaru di Beranda, serta hero Layanan (kelas `.blend-hero` dan `.blend-media`). Hero Tentang Kami dengan latar "Foto" juga memudarkan fotonya ke gradasi, menggantikan lapisan gelap. Blok promo pilihan di bawah carousel halaman Promo sengaja tetap memakai tampilan dua kolom berlatar abu-abu.

Kartu Promo Terbaru tersusun dua ke samping mulai lebar 641 px dan satu per baris di ponsel. Tata letak tiap kartu mengikuti lebarnya sendiri (container query): banner di samping teks bila lebar, di bawah teks bila sempit. Kartu terakhir yang sendirian di barisnya mengisi seluruh baris.

Blok lebar yang menampilkan promo aktif ketiga di Beranda (di bawah Produk Terbaru) dihapus dari tampilan. Data promonya tidak berubah dan tetap muncul di Promo Terbaru dan halaman Promo.

Dua kartu kecil "Ambil Promo" di bawah Kategori Produk juga dihapus, beserta komponennya dan pratinjaunya di form promo. Pengaturan Latar kartu promo sekarang hanya berlaku untuk kartu Promo Terbaru.
