# Fase 3 — Website publik Jember Mart

## Halaman dan sumber data

| URL | Isi | Data |
| --- | --- | --- |
| `/` | Hero, kategori, produk pilihan, promo terbaru, keunggulan, ringkasan profil, dan informasi pengajuan vendor | `homepage_contents`, `products`, `product_categories`, `promos`, `company_profiles` |
| `/?kategori={slug}#produk` | Produk aktif dari kategori yang dipilih | `products` dan `product_categories` |
| `/promo` dan `/promo/{slug}` | Daftar serta detail promo dengan banner, deskripsi, dan periode | `promos` dan `homepage_contents` |
| `/tentang` | Profil, sejarah, visi dan misi, nilai, lokasi, dan kontak | `company_profiles` dan `homepage_contents` |
| `/layanan` | Hero dan daftar layanan, dengan tautan ke informasi pengajuan | `services` dan `homepage_contents` |
| `/pengajuan-vendor` | Persiapan awal untuk calon vendor | `company_profiles`. Formulir empat tahap mulai dikerjakan pada Fase 4. |

Beranda mengikuti hero dua kolom, grid kategori, dan kartu produk pada halaman 1–2 PDF. Halaman promo mengikuti panel pembuka dan grid halaman 3–4. Tentang Kami menggunakan pengantar terpusat, bagian lokasi, serta kontak dari halaman 5. Halaman layanan mengikuti hero dua kolom dan kartu dari halaman 6. Header dipakai bersama, dan footer mengambil pola merah dari referensi. Monogram JM dan foto hero adalah aset sementara. Foto beranda diberi keterangan ilustrasi.

## Menjalankan di localhost

Siapkan `.env`, MySQL atau MariaDB, migration, dan konten awal mengikuti [fase-2-setup-lokal.md](fase-2-setup-lokal.md). Lalu jalankan dari root proyek.

```powershell
php spark serve --host localhost --port 8080
```

Buka `http://localhost:8080/`. Untuk Apache, arahkan `DocumentRoot` ke `public/`, aktifkan rewrite, dan cocokkan `app.baseURL` dengan URL lokal. Bootstrap 5 dan Bootstrap Icons dimuat dari jsDelivr. CSS proyek, JavaScript, dan gambar ilustrasi dilayani oleh aplikasi lokal.

Seeder Fase 2 menyediakan kategori awal dan konten beranda. Promo, produk contoh, serta layanan contoh mengikuti status tayang di database. Halaman menampilkan keadaan kosong saat konten aktif belum tersedia. Informasi seperti alamat, koordinat, sejarah, dan kontak tampil ketika sudah diisi pada profil `main`.

## Konten dan media

- `homepage_contents.section_key` mendukung `hero`, `promo_hero`, `services_hero`, `strength`, dan `vendor_cta`. Bagian yang memakai satu entri mengambil baris aktif pertama menurut `display_order` dan `id`. Keunggulan menampilkan semua entri aktif.
- Kartu produk pilihan membutuhkan kategori aktif serta `products.is_active = 1` dan `products.is_featured = 1`. Tampilan kategori menampilkan semua produk aktif pada kategori tersebut.
- Promo tampil jika aktif dan waktu UTC berada dalam periode promo. Tanggal pada tampilan menggunakan waktu Indonesia bagian barat. Detail yang belum tayang, kedaluwarsa, atau dinonaktifkan mengembalikan 404.
- Gambar CMS disimpan di `writable/uploads/media/`. Kolom media berisi nama berkas JPEG, PNG, atau WebP. Route media memeriksa tipe berkas dan apakah gambar dirujuk oleh konten yang sedang tayang. Gambar yang belum tersedia menggunakan ilustrasi atau ikon yang sesuai.
- Jika profil memiliki koordinat valid, halaman Tentang Kami menampilkan peta dan tautan lokasi. Alamat saja cukup untuk menampilkan tautan pencarian peta. Form kontak muncul jika email valid tersedia dan membuka draf di aplikasi email pengunjung.

## File implementasi

| Lokasi | Tanggung jawab |
| --- | --- |
| `app/Config/App.php` dan `app/Config/Routes.php` | URL bersih dan route GET publik. |
| `app/Controllers/PublicSite/Website.php` | Memuat konten dan merender halaman publik. |
| `app/Controllers/PublicSite/Media.php` | Menyajikan media yang diterbitkan dan menolak berkas lain. |
| `app/Models/PublicContentModel.php` | Kueri CI4 untuk profil, katalog, promo, layanan, dan status media. |
| `app/Helpers/public_site_helper.php` | Format tanggal, tautan CTA dan kontak, serta validasi nama media. |
| `app/Views/Layouts/public.php` | Layout, metadata, dependensi CSS, dan aset bersama. |
| `app/Views/Public/` | Halaman beranda, daftar dan detail promo, profil, layanan, serta pengantar vendor. |
| `app/Views/Public/Components/` | Navbar, footer, kartu promo, keunggulan, dan CTA vendor. |
| `public/assets/` | Gaya responsif, menu ponsel, pembuka draf email, ikon situs, dan foto ilustrasi ritel. |

## Verifikasi

Route berhasil didaftarkan oleh Spark. Tes CI4 dengan database SQLite terisolasi memeriksa data dinamis, filter kategori, promo aktif dan tidak aktif, data profil serta layanan, keadaan kosong, escaping teks, dan akses media. Preview browser Windows terhenti karena URL aktif tidak dapat diverifikasi. Pemeriksaan visual referensi dilakukan langsung pada PDF lokal. Pengujian halaman publik melalui browser dengan MySQL lokal masih perlu dilakukan pada instalasi Laragon atau XAMPP.
