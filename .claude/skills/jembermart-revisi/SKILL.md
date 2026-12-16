---
name: jembermart-revisi
description: Checklist wajib untuk setiap revisi kode atau tampilan Jember Mart (CodeIgniter 4). Pakai sebelum mengubah file apa pun di app/, public/assets/, atau tests/.
---

# Checklist revisi Jember Mart

Ikuti urutan ini untuk setiap revisi. Aturan tetap ada di `CLAUDE.md`.

## 1. Pahami dulu, jangan langsung mengubah
- Ulangi permintaan pengguna dalam satu kalimat dan tetapkan batasnya: halaman/fitur apa saja yang boleh disentuh.
- Cari route di `app/Config/Routes.php`, lalu baca controller, service, model, view, CSS, dan JS yang terkait sampai paham alurnya.
- Cek tes yang sudah ada untuk bagian itu di `tests/feature/` atau `tests/unit/`.
- Jika permintaan ambigu atau butuh migration/perubahan database, **berhenti dan tanya pengguna**.

## 2. Ubah seminimal mungkin
- Sentuh hanya file yang diperlukan. Jangan refaktor, ganti nama, atau merapikan bagian yang tidak diminta.
- Ikuti pola yang sudah ada (service di `app/Services/`, komponen view di `Components/`, aset di `public/assets/`).
- Jangan mengubah `.env`, migration lama, seeder, atau data. Jangan menjalankan `migrate`/`db:seed`/reset.
- Aset CSS/JS yang diubah tetap di-include dengan versi `filemtime`.

## 3. Keamanan dan hak akses tetap utuh
- Setiap form POST tetap punya `csrf_field()` dan route POST tetap melewati filter CSRF.
- Route admin baru/ubahan memakai `adminAuth:<izin>` yang tepat (`content`, `vendor`, `vendor_decide`, `vendor_manage`, `admin_users`, `activity`). Cocokkan dengan `AdminModel::PERMISSIONS`:
  - Super Admin: semua izin. Editor Konten: dashboard + content. Admin Vendor (`reviewer`): dashboard + vendor + vendor_decide.
- Menu/tombol yang disembunyikan juga dibatasi di server.
- Input divalidasi di server; output di-escape (`esc()`); unggahan tetap divalidasi tipe/ukurannya.
- Optimistic locking (`version`) dan pencatatan aktivitas admin tidak boleh hilang.

## 4. Cek tampilan desktop dan ponsel
- Tema merah-putih, teks gelap, kontras terbaca.
- Cek di http://localhost:8080/ (atau server `--keep-server` dari tes HTTP) pada lebar desktop (~1366 px) dan ponsel (390 px): tidak ada scroll horizontal, teks tidak terpotong, tombol mudah disentuh, form dan preview bertumpuk rapi di ponsel.
- Bila admin punya preview, pastikan preview sama dengan halaman publik.
- Gunakan skill `webapp-testing` (Playwright) jika terpasang untuk screenshot dua lebar layar; jika tidak, minta pengguna mengecek di browser.

## 5. Jalankan tes
```
php -d extension=sqlite3 vendor/phpunit/phpunit/phpunit --no-coverage
```
- Jika ada yang gagal, perbaiki lalu jalankan ulang hanya tes yang gagal (`--filter NamaTes`), kemudian sekali lagi penuh di akhir.
- Bila perubahan menyentuh alur HTTP/admin/vendor: `python scripts/test-admin-http.py --production` (tambah `--php <path>` bila perlu).
- Bila menyentuh carousel promo: `node scripts/test-promo-carousel.cjs`.
- Tambahkan/ubah tes hanya untuk perilaku yang direvisi.

## 6. Laporkan
- Daftar file yang diubah dan alasannya singkat.
- Hasil tes (jumlah tes/assertion, lulus/gagal) dan hasil cek tampilan desktop/ponsel.
- Hal yang belum dicek atau butuh keputusan pengguna.
