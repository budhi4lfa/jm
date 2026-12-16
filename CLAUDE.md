# CLAUDE.md — Jember Mart

Panduan untuk Claude Code saat bekerja di repository ini. Baca juga `00-MULAI-DI-CLAUDE.md`. Jika dokumentasi fase awal (`docs/fase-*.md`) berbeda dengan kode, **kode terbaru yang menjadi acuan**. Catatan UI terbaru ada di `docs/revisi-desain-jember-mart.md`.

## Ringkasan project
Website company profile Jember Mart + portal pengajuan vendor + panel admin.

- **Stack:** CodeIgniter 4 (`codeigniter4/framework ^4.7`), PHP ^8.2, MySQL/MariaDB, Bootstrap 5, JavaScript vanilla.
- **Lokal:** Laragon/Apache, root `C:/laragon/www/jembermart`, DocumentRoot `public/`.
  - Publik: http://localhost:8080/
  - Admin: http://localhost:8080/admin/login
- `.env`, database asli, akun, dan unggahan vendor **tidak** ada di repo. Jangan membaca, menampilkan, atau mengubah `.env`.

## Struktur folder penting
| Path | Isi |
|---|---|
| `app/Config/Routes.php` | Semua route publik, vendor, dan admin (filter `adminAuth:<izin>`) |
| `app/Config/AdminContent.php` | Daftar resource CMS (homepage, kategori, produk, promo, carousel, latar produk, tentang, cabang, layanan) |
| `app/Controllers/PublicSite/` | `Website` (Beranda, Promo, Tentang), `Media` |
| `app/Controllers/Vendor/` | `Application` (Layanan + pengajuan 4 tahap), `Tracking` (Cek Status + revisi) |
| `app/Controllers/Admin/` | Login, Dashboard, Content, HomepagePreview, Vendors, VendorManagement, Accounts, Activity |
| `app/Services/` | Logika bisnis: AdminSession, AdminWrite, AdminContent, AdminVendorReview, VendorForm, VendorFiles, VendorSubmission, VendorRevision |
| `app/Models/` | AdminModel (role + izin), VendorApplicationModel (status), PublicContentModel, dll. |
| `app/Filters/` | `AdminAuthFilter` (login + izin), `RequestSafety` (header keamanan/CSP) |
| `app/Views/Public/`, `Vendor/`, `Admin/`, `Layouts/` | Tampilan; komponen di subfolder `Components/` |
| `public/assets/css/`, `public/assets/js/` | Aset statis (pakai versi `filemtime` saat di-include agar tidak kena cache lama) |
| `app/Database/Migrations/` | Histori migration — **jangan ubah** migration yang sudah diterapkan |
| `tests/feature/`, `tests/unit/`, `tests/_support/` | PHPUnit + fixture HTTP |
| `scripts/` | `test-admin-http.py`, `test-mysql.php`, `test-promo-carousel.cjs`, script start lokal |

## Role admin (`app/Models/AdminModel.php`)
| Kode | Nama | Izin |
|---|---|---|
| `super_admin` | Super Admin | dashboard, vendor, vendor_decide, vendor_manage, content, messages, admin_users, activity |
| `content_editor` | Editor Konten | dashboard, content |
| `reviewer` | Admin Vendor | dashboard, vendor, vendor_decide |

Menu **Aktivitas Admin** dan **Akun Admin** hanya untuk Super Admin. Pembatasan harus ada di route (filter) **dan** di tampilan/menu, bukan hanya menyembunyikan tombol.

## Alur pengajuan vendor 4 tahap
Route publik `/pengajuan-vendor` (form sebenarnya; panduan di `/layanan` hanya preview):
1. **Identitas Perusahaan**
2. **Informasi Produk**
3. **Kelengkapan Dokumen** (unggahan tervalidasi)
4. **Review Pengajuan** → submit → `/pengajuan-berhasil` (nomor registrasi)

Draf disimpan di sesi dan dipakai bersama antartahap. Setelah submit, vendor memantau di `/cek-status` dan dapat mengirim revisi lewat `/cek-status/revisi`.
Status (`VendorApplicationModel`): `pending_review` → `in_review` → `needs_revision` / `approved` / `rejected`. Keputusan oleh Admin Vendor/Super Admin di `/admin/pengajuan-vendor`.

## Menjalankan dan mengetes
- Jalankan lewat Laragon (Apache) di http://localhost:8080/. Jangan bergantung pada `php spark serve`.
- **PHPUnit** (memakai SQLite, tidak menyentuh database asli):
  ```
  php -d extension=sqlite3 vendor/phpunit/phpunit/phpunit --no-coverage
  ```
  Catatan terakhir: 58 tes / 846 assertion lulus.
- **HTTP QA terisolasi** (database SQLite sekali pakai di `build/`, server loopback port 8087, tidak mengubah `.env`):
  ```
  python scripts/test-admin-http.py --production
  ```
  Tambah `--php <path php.exe>` bila path PHP Laragon berbeda, `--keep-server` untuk cek di browser, `--cleanup` setelah run terputus.
- **Carousel JS:** `node scripts/test-promo-carousel.cjs`
- **MySQL QA:** `php scripts/test-mysql.php` (membuat schema sementara) — jalankan hanya bila diminta.

## Aturan tetap (wajib)
1. **Jangan** reset database, `migrate`, `migrate:refresh`, `migrate:rollback`, `db:seed`, atau menghapus data tanpa izin eksplisit pengguna.
2. **Jangan** mengubah `.env`, kredensial, atau migration yang sudah diterapkan. Jangan membuat ulang aplikasi atau mengganti framework.
3. **Revisi hanya pada bagian yang diminta.** Ubah seminimal mungkin; jangan merapikan/merefaktor bagian lain tanpa diminta.
4. Pertahankan **CSRF, validasi server, hak akses, validasi unggahan, optimistic locking (`version`), dan audit aktivitas**.
5. **Tema:** merah dan putih dengan teks gelap; kontras harus terbaca.
6. **Responsif:** setiap perubahan tampilan wajib nyaman di desktop dan ponsel (cek minimal lebar ~1366 px dan 390 px, tanpa scroll horizontal).
7. Jangan mengarang fakta perusahaan, foto, atau data layanan. Konten diisi lewat admin oleh pengguna.
8. Tanya pengguna dulu sebelum menginstal paket/skill dari internet.
9. Untuk setiap revisi, ikuti skill `/jembermart-revisi`.
