# Fase 5 — Cek status dan revisi vendor

Halaman `/cek-status` mengikuti pola panel pencarian, kartu hasil, badge, dan catatan pada halaman 12 PDF referensi. Desain menampilkan satu pengajuan yang sudah diverifikasi. Tautannya tersedia di navigasi, footer, dan halaman Terima Kasih.

## Alur vendor

1. Buka [Cek Status di localhost](http://localhost:8080/cek-status). Masukkan nomor registrasi dan email terdaftar. Nomor dari konfirmasi pengajuan terakhir dapat terisi otomatis jika konfirmasi masih tersedia pada sesi yang sama.
2. Lihat nama perusahaan, tanggal pengajuan dalam WIB, status, timeline, dan catatan yang dipublikasikan kepada vendor.
3. Pada status **Perlu Revisi**, lihat bagian yang diminta. Pilih **Perbaiki pengajuan** dan masukkan kode revisi dari halaman Terima Kasih.
4. Perbaiki identitas, data penawaran, atau dokumen yang diminta. Identitas dan penawaran yang bisa diedit terisi dari pengajuan sebelumnya. Email terdaftar tetap menjadi email untuk pelacakan. Kategori lama yang dinonaktifkan dapat dipertahankan pada penawaran yang sudah memakainya.
5. Setelah revisi dikirim, status menjadi **Sedang Ditinjau** dan peristiwa pengiriman perbaikan tampil pada timeline.

Akses hasil dan revisi berlaku 30 menit sejak nomor dan email diverifikasi. Berkas pengganti memakai batas dan format unggahan Fase 4. Dokumen yang diminta perlu diganti. Foto penawaran lama dapat dipertahankan jika tetap sesuai. Berkas baru dapat dipratinjau selama draf revisi aktif, dan PDF dibuka sebagai unduhan. Dokumen lama tercatat sebagai versi terdahulu setelah penggantian berhasil.

Pencarian dibatasi hingga 12 percobaan per lima menit per sesi. Verifikasi kode dibatasi hingga lima percobaan per lima menit per sesi. Throttler CI4 juga membatasi percobaan berdasarkan IP saat cache tersedia.

## Status dan integrasi pengelolaan admin

| Nilai database | Label |
| --- | --- |
| `pending_review` | Menunggu Review |
| `in_review` | Sedang Ditinjau |
| `needs_revision` | Perlu Revisi |
| `approved` | Disetujui |
| `rejected` | Ditolak |

Modul pengelolaan admin Fase 7 akan menyimpan permintaan revisi dengan menaikkan `vendor_applications.version` dan menambah baris `application_status_histories`. Baris permintaan menggunakan `actor_type = 'admin'`, `new_status = 'needs_revision'`, `public_note`, serta `revision_targets` dengan format berikut.

```json
{
  "company": true,
  "products": true,
  "documents": ["ktp", "certificate"]
}
```

Sertakan `company` atau `products` bernilai `true` untuk membuka bagian tersebut. Gunakan jenis dokumen pada `Config\VendorPortal::DOCUMENTS` untuk memilih dokumen. `public_note` ditampilkan kepada vendor. `internal_note` dipakai oleh modul admin. Revisi hanya dapat disimpan saat versi dan status masih cocok. Penyimpanan menyertakan perubahan data, relasi berkas pengganti melalui `supersedes_id`, dan catatan timeline dalam satu transaksi.

## File implementasi

| Lokasi | Fungsi |
| --- | --- |
| `app/Config/Routes.php`, `VendorPortal.php`, dan `Filters.php` | Route, masa akses 30 menit, dan pengecualian toolbar pada halaman privat. |
| `app/Controllers/Vendor/Tracking.php` | Verifikasi nomor dan email, pembatasan percobaan, akses revisi dengan kode, serta pratinjau privat. |
| `app/Models/VendorApplicationModel.php` | Label status, kueri pelacakan, timeline publik, dan permintaan revisi terbaru. |
| `app/Services/VendorRevision.php` | Lingkup revisi, penyimpanan dengan pemeriksaan versi, dan histori dokumen. |
| `app/Services/VendorFiles.php`, `VendorForm.php`, `VendorSubmission.php`, dan `app/Controllers/Vendor/Application.php` | Logika validasi dan penyimpanan yang dipakai bersama oleh pengajuan awal dan revisi. |
| `app/Views/Vendor/`, `app/Views/Public/Components/`, `app/Views/Layouts/public.php`, dan `public/assets/css/vendor.css` | Halaman status dan revisi, form yang dipakai bersama, tautan navigasi, serta tampilan responsif. |

## Verifikasi

Empat belas tes CI4 lulus dengan 217 assertion. Pengujian mencakup kredensial yang salah, kedaluwarsa sesi, batas percobaan, status terminal, pemisahan catatan publik dan internal, lingkup revisi, pratinjau privat, konflik versi, rollback, dan pengiriman ulang. Pengujian PHP CGI dengan SQLite terisolasi juga menjalankan unggahan multipart dokumen pengganti sampai status dan timeline diperbarui. Permintaan revisi admin dibuat sebagai data uji. Pengujian langsung di Apache dan MySQL Laragon atau XAMPP masih perlu dilakukan pada instalasi lokal.

Rujukan teknis mencakup [Throttler CI4](https://codeigniter.com/user_guide/libraries/throttler.html) dan [transaksi CI4](https://codeigniter.com/user_guide/database/transactions.html).
