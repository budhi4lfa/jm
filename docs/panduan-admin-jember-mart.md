# Panduan Admin Jember Mart

Panduan ini buat kamu yang mengelola website Jember Mart lewat panel admin. Nggak perlu bisa coding. Setiap bab membahas satu menu: gunanya apa, bagian website mana yang berubah, arti tiap kolom, dan cara tambah, cari, edit, serta hapus.

**Cara membaca screenshot:** kotak merah menandai bagian yang sedang dibahas. Nomor di kotak sama dengan nomor di tabel atau langkah di dekatnya.

> **Catatan:** Semua screenshot diambil dari salinan website khusus uji coba. Produk, harga, vendor, pesan, dan akun yang memakai kata "Contoh" atau "Uji" bukan data asli. Panduan ini mengikuti kondisi website per 18 Desember 2026.

## Kenalan dengan panel admin

### Masuk dan keluar

Buka `http://localhost:8080/admin` di browser. Kalau website sudah punya alamat resmi, ganti bagian depannya dengan alamat itu.

![Halaman masuk admin](panduan-admin/login.jpg)<!--80-->

1. Isi **email** admin kamu (1).
2. Isi **kata sandi**. Klik **Tampilkan** (2) kalau mau mengecek ketikan.
3. Klik tombol masuk (3).

Hal yang perlu kamu tahu:

- Sesi berakhir kalau 30 menit nggak ada aktivitas, atau paling lama 8 jam. Tinggal masuk lagi.
- Pesan "Email atau kata sandi tidak sesuai." berarti salah satunya salah ketik, atau akunnya sudah dinonaktifkan.
- Salah berkali-kali akan memunculkan "Terlalu banyak percobaan masuk." Tunggu sekitar 5 menit, lalu coba lagi.
- Lupa kata sandi? Belum ada tombol reset mandiri. Minta Super Admin membuatkan kata sandi baru lewat menu Akun Admin.
- Selesai bekerja, klik **Keluar** di kanan atas, apalagi kalau pakai komputer bersama.

### Siapa boleh buka apa

Ada tiga peran. Menu yang muncul di kiri menyesuaikan peran akun kamu.

| Menu | Super Admin | Editor Konten | Admin Vendor |
|---|---|---|---|
| Dashboard | Ya | Ya | Ya |
| Kelola Homepage (semua tab) | Ya | Ya | Tidak |
| Kelola Promo (semua tab) | Ya | Ya | Tidak |
| Halaman Tentang | Ya | Ya | Tidak |
| Halaman Layanan | Ya | Ya | Tidak |
| Animasi Judul | Ya | Ya | Tidak |
| Pengajuan Vendor | Semua fitur | Tidak | Baca, setujui, tolak |
| Pesan Masuk | Ya | Tidak | Tidak |
| Akun Admin | Ya | Tidak | Tidak |
| Aktivitas Admin | Ya | Tidak | Tidak |

![Menu Super Admin](panduan-admin/menu_superadmin.jpg)<!--26-->
![Menu Editor Konten](panduan-admin/menu_editor.jpg)<!--26-->
![Menu Admin Vendor](panduan-admin/menu_vendor.jpg)<!--26-->

Kalau seseorang membuka alamat menu yang bukan haknya, yang muncul hanya tulisan "Akses ditolak." Itu normal, bukan error.

### Dashboard

Halaman pertama setelah masuk. Isinya ringkasan, jadi nggak ada yang perlu diisi.

![Dashboard bagian atas](panduan-admin/dashboard.jpg)

| No | Bagian | Gunanya |
|---|---|---|
| 1 | Menu | Pindah ke menu lain. **Website publik** membuka website yang dilihat pengunjung. |
| 2 | Kartu jumlah pengajuan | Total dan jumlah per status. Klik kartunya untuk menyaring daftar. |
| 3 | Tabel pengajuan terbaru | Cari dan buka pengajuan vendor langsung dari sini. |
| 4 | Keluar | Keluar dari panel admin. |

![Dashboard bagian bawah](panduan-admin/dashboard2.jpg)

Di bawahnya ada grafik pengajuan 6 bulan terakhir (5), jumlah konten publik (6), dan catatan aktivitas admin terbaru (7, hanya Super Admin).

### Buka dari ponsel

Panel admin bisa dipakai di ponsel. Menunya disembunyikan dulu, jadi ketuk tombol **Menu** (1) untuk membuka daftar menu (2).

![Tampilan di ponsel](panduan-admin/hp.jpg)<!--34-->

## Aturan umum di semua menu

Baca bab ini sekali saja. Cara kerja di bawah berlaku di hampir semua menu konten, jadi bab berikutnya nggak mengulang semuanya.

### Mencari dan menyaring data

![Daftar produk dengan pencarian dan filter](panduan-admin/produk_list.jpg)

1. Tombol **Tambah** (1) dipakai untuk membuat data baru.
2. Untuk mencari, ketik sebagian nama di kolom pencarian (2).
3. Pilih filter kalau perlu. Di Produk ada filter kategori (3) dan status (4).
4. Klik **Cari** (5).
5. Klik **Reset** (6) untuk menampilkan semua data lagi.

Satu halaman menampilkan maksimal 15 data. Kalau datanya lebih banyak, pakai tombol **Berikutnya** di bawah tabel (7).

![Pindah halaman](panduan-admin/produk_halaman.jpg)

### Menambah dan mengedit

1. Klik **Tambah** untuk data baru, atau **Edit** di baris data yang mau diubah.
2. Isi kolomnya. Tanda bintang (*) berarti **wajib diisi**.
3. Lihat **pratinjau** di sebelah kanan kalau ada. Pratinjau ikut berubah selagi kamu mengetik, tapi belum mengubah website.
4. Klik **Simpan perubahan**. Tombol **Batal** membuang isian yang belum disimpan.

Kalau berhasil, muncul kotak hijau "Perubahan berhasil disimpan." dan website langsung ikut berubah.

![Tanda data berhasil disimpan](panduan-admin/produk_sukses.jpg)

### Memakai pratinjau

Pratinjau ada di Kelola Homepage, Kelola Promo, Halaman Tentang, dan Halaman Layanan. Tombol di atasnya mengatur cara melihat:

![Tombol pratinjau](panduan-admin/prev_tools.jpg)<!--60-->

| No | Tombol | Gunanya |
|---|---|---|
| 1 | **–** | Memperkecil tampilan pratinjau. |
| 2 | **+** | Memperbesar tampilan pratinjau. |
| 3 | **100%** | Menampilkan ukuran asli. Geser ke samping untuk melihat bagian yang terpotong. |
| 4 | **Sesuaikan** | Mengecilkan pratinjau supaya pas dengan kotaknya. |
| 5 | **Geser** (ikon tangan) | Menggeser pratinjau yang sedang diperbesar. Klik sekali, lalu tahan dan geser dengan mouse. Di ponsel, geser pakai jari. Klik lagi untuk mematikannya. |
| 6 | **Layar penuh** | Membuka pratinjau memenuhi layar. Klik **✕ Keluar** atau tekan Esc untuk kembali. |
| 7 | **Ukuran layar preview** | Melihat tampilan seperti di laptop, tablet, atau ponsel. |
| 8 | Area pratinjau | Klik bagian mana pun untuk melihat keterangannya. |

> **Catatan:** Selama **Geser** menyala (tombolnya merah), klik di pratinjau nggak membuka keterangan edit. Matikan dulu kalau mau mengedit.

### Edit langsung dari pratinjau

1. Klik bagian di pratinjau yang mau diubah, misalnya judul atau tombol. Muncul kotak keterangan (1) yang menjelaskan isi bagian itu dan menu tempat mengubahnya.
2. Klik **Edit bagian ini** (2).
3. Kalau kolomnya ada di halaman yang sedang dibuka, kursor langsung pindah ke kolom itu.
4. Kalau kolomnya ada di menu lain, editornya terbuka di **panel samping** tanpa pindah halaman.

![Kotak keterangan di pratinjau](panduan-admin/prev_info.jpg)

Di panel samping, judul panel (1) menunjukkan kolom yang sedang diedit. Ubah isinya di editor (3), lalu klik **Simpan perubahan**. Panel menutup sendiri dan pratinjau langsung diperbarui. Klik **Tutup** (2), area gelap di luar panel, atau tekan Esc untuk batal.

![Editor di panel samping](panduan-admin/prev_drawer.jpg)

> **Tenang:** isian yang belum disimpan di halaman utama nggak hilang saat panel samping dibuka dan ditutup.

### Kolom yang sering muncul

| Kolom | Penjelasan |
|---|---|
| **Aktif** | Kalau dicentang, data tampil di website. Kalau tidak, data tersimpan tapi disembunyikan. Di data baru, kolom ini sudah tercentang. |
| **Urutan tampilan** | Angka lebih kecil tampil lebih dulu. Isi 1, 2, 3, dan seterusnya. |
| **Alamat tautan** | Bagian akhir alamat halaman, misalnya `promo-gajian`. Opsional, dibuat otomatis dari nama. Sebaiknya jangan diubah setelah dibagikan, karena tautan lama jadi nggak bisa dibuka. |
| **Teks tombol** dan **Tujuan tombol** | Harus diisi dua-duanya atau dikosongkan dua-duanya. Tujuan ditulis sebagai alamat di website sendiri, contohnya `/promo` atau `/layanan#form-pengajuan`. Alamat website lain ditolak. |

### Aturan gambar

Format yang diterima: **JPG, PNG, atau WebP**, ukuran file **maksimal 3 MB**. Ukuran pikselnya beda-beda:

| Gambar | Minimal | Disarankan |
|---|---|---|
| Kategori produk | 800 × 800 | 1000 × 1000 (persegi) |
| Produk | 1000 × 1000 | 1200 × 1200 (persegi) |
| Keunggulan perusahaan | 800 × 800 | 1000 × 1000 (persegi) |
| Layanan | 1000 × 720 | 1280 × 960 |
| Logo | 512 × 128 | Logo yang tajam |
| Hero, promo, carousel, latar, foto perusahaan | 1280 × 720 | 1920 × 1080 |

Panel admin langsung memberi tahu kalau gambar terlalu kecil, jadi kamu bisa ganti sebelum menyimpan.

![Peringatan gambar terlalu kecil](panduan-admin/gambar_kecil.jpg)<!--56-->

- Saat edit, kosongkan pilihan file kalau gambarnya nggak mau diganti. Gambar lama tetap dipakai.
- Centang **Hapus gambar ini setelah disimpan** untuk membuang gambar lama.
- Jangan memperbesar foto kecil secara paksa supaya lolos. Hasilnya tetap buram. Pakai foto asli dari kamera ponsel.
- Foto dari WhatsApp biasanya sudah diperkecil. Minta pengirim mengirimnya sebagai **dokumen**.

### Menghapus satu data

1. Klik **Hapus** di baris datanya.
2. Baca halaman konfirmasi. Pastikan namanya benar.
3. Klik **Ya, hapus konten** (1), atau **Batal** (2) kalau berubah pikiran.

![Halaman konfirmasi hapus](panduan-admin/kategori_hapus.jpg)

### Menghapus banyak data sekaligus

![Memilih beberapa data](panduan-admin/bulk1.jpg)

1. Cari dulu datanya kalau perlu (1).
2. Centang data satu per satu (3), atau centang **Pilih semua di halaman ini** (2).
3. Klik **Hapus … konten yang dipilih** (4). Angkanya menunjukkan jumlah yang tercentang.
4. Periksa daftar namanya (5), lalu klik **Ya, hapus … konten** (6).

![Konfirmasi hapus massal](panduan-admin/bulk2.jpg)

Yang perlu diingat:

- "Pilih semua" hanya berlaku untuk halaman yang sedang dibuka, bukan seluruh data.
- Hapus massal bersifat **semua atau tidak sama sekali**. Kalau ada satu data yang nggak boleh dihapus, semuanya batal dan alasannya ditampilkan.

![Hapus massal dibatalkan](panduan-admin/produk_gagal.jpg)

> **Penting:** Konten yang dihapus hilang permanen dan nggak bisa dikembalikan dari panel admin. Kalau cuma mau menyembunyikan, buka Edit lalu hilangkan centang **Aktif**. Pengecualiannya Pengajuan Vendor, yang dipindahkan ke Arsip dan bisa dipulihkan.

### Pesan yang sering muncul

| Pesan | Artinya dan solusinya |
|---|---|
| "Gunakan JPG, PNG, atau WebP yang valid, maksimal 3 MB." | Format atau ukuran file nggak cocok. Ubah formatnya atau perkecil filenya. |
| "Resolusi gambar terlalu kecil …" | Pikselnya kurang. Pakai gambar yang lebih besar sesuai tabel di atas. |
| "Konten telah berubah. Muat ulang halaman sebelum menyimpan." | Ada admin lain yang menyimpan data yang sama lebih dulu. Salin isianmu, muat ulang halaman, lalu isi lagi. |
| "Akses ditolak." | Peran akunmu nggak punya izin ke menu itu. |

Kalau penyimpanan gagal karena ada kolom yang salah, **pilih ulang file gambarnya** sebelum menyimpan lagi. Browser memang mengosongkan pilihan file.

## Kelola Homepage: Hero beranda

### Fungsi

Mengatur banner paling atas di halaman Beranda, yaitu bagian yang pertama dilihat pengunjung.

### Yang berubah di website

Halaman **Beranda**, bagian paling atas: judul (1), deskripsi (2), tombol pertama (3), tombol kedua (5), dan gambar (7).

![Hero di Beranda](panduan-admin/hero_site.jpg)

### Arti kolom isian

![Form Hero beranda, bagian atas](panduan-admin/hero_form.jpg)

![Form Hero beranda, bagian bawah](panduan-admin/hero_form_b.jpg)<!--62-->

| No | Kolom | Wajib? | Penjelasan dan contoh |
|---|---|---|---|
| 1 | Judul | Wajib | Maksimal 180 huruf. Paling enak dibaca kalau 2 sampai 8 kata. Contoh: "Belanja Harian Jadi Lebih Mudah". |
| 2 | Deskripsi | Opsional | Satu atau dua kalimat pendek. Contoh: "Lihat promo minggu ini dan temukan cabang terdekat." |
| 3 | Teks tombol | Opsional | Maksimal 100 huruf. Contoh: "Lihat promo". |
| 4 | Tujuan tombol | Opsional | Halaman yang dibuka. Contoh: `/promo`. Isi bersama Teks tombol. |
| 5 | Teks tombol kedua | Opsional | Tombol bergaris di samping tombol pertama. Contoh: "Ajukan Produk". |
| 6 | Tujuan tombol kedua | Opsional | Contoh: `/pengajuan-vendor`. Isi bersama Teks tombol kedua. Kalau dua-duanya kosong, tombol bawaan **Ajukan Produk** ke halaman pengajuan vendor yang dipakai. |
| 7 | Gambar | Opsional | Minimal 1280 × 720, disarankan 1920 × 1080. Kalau kosong, ilustrasi bawaan dipakai. |
| 8 | Urutan tampilan | Wajib | Biarkan apa adanya karena hero cuma satu. |
| 9 | Aktif | Opsional | Kalau nggak dicentang, website memakai judul dan teks bawaan. |

### Cara pakai

**Tambah:** nggak perlu. Beranda hanya memakai satu hero, jadi cukup edit yang sudah ada.

**Lihat:** buka **Kelola Homepage**. Tab **Hero beranda** langsung terbuka, dengan pratinjau di kanan (11).

**Edit:**

1. Ubah kolom yang diperlukan.
2. Cek hasilnya di pratinjau (11). Pratinjau ikut berubah selagi kamu mengetik.
3. Klik **Simpan perubahan** (10).
4. Buka Beranda dan pastikan hasilnya sudah sesuai.

**Hapus:** hero bisa dihapus dari tab **Bagian halaman**, tapi sebaiknya jangan. Beranda akan kembali ke judul dan teks bawaan.

### Siapa yang bisa akses

Super Admin dan Editor Konten.

### Tips dan kesalahan umum

- Pilih foto dengan objek utama di **kanan**, karena sisi kiri dipakai untuk teks.
- Jangan pakai gambar yang sudah penuh tulisan. Tulisannya bisa terpotong di ponsel.
- Muncul error di tombol? Biasanya cuma salah satu dari Teks tombol dan Tujuan tombol yang terisi, atau tujuannya diawali `https://`. Aturan yang sama berlaku untuk tombol kedua.
- Efek gerak pada judul diatur di menu **Animasi Judul**, bukan di sini.

## Kelola Homepage: Bagian halaman

### Fungsi

Daftar potongan teks dan gambar di luar produk: hero, keunggulan perusahaan, dan banner halaman lain. Yang paling sering dipakai di sini adalah **Keunggulan perusahaan**.

### Yang berubah di website

Tergantung pilihan di kolom **Bagian halaman**:

| Pilihan | Tampil di |
|---|---|
| Banner utama beranda | Banner atas Beranda. Sama dengan tab Hero beranda. |
| Keunggulan perusahaan | Bagian "Keunggulan Kami" di **Beranda** dan **Tentang Kami**. Boleh lebih dari satu. |
| Banner halaman Promo | Hanya dipakai sebagai cadangan kalau nggak ada slide carousel yang aktif. |
| Banner halaman Layanan | Banner atas halaman **Layanan**. |
| Ajakan mendaftar sebagai vendor | Kotak merah ajakan jadi vendor di **Beranda**, paling bawah setelah Promo Terbaru. Hilangkan centang **Aktif** kalau nggak mau ditampilkan. |

![Keunggulan Kami di Beranda](panduan-admin/strength_site.jpg)

### Arti kolom isian

![Form Bagian halaman, bagian atas](panduan-admin/bagian_form.jpg)<!--48-->
![Form Bagian halaman, bagian bawah](panduan-admin/bagian_form_b.jpg)<!--48-->

| No | Kolom | Wajib? | Penjelasan dan contoh |
|---|---|---|---|
| 1 | Bagian halaman | Wajib | Pilih tempat tampilnya. |
| 2 | Kunci item | Wajib | Penanda untuk sistem. Isi `main` untuk hero, ajakan vendor, dan banner. Untuk keunggulan, pakai satu kata yang beda-beda, misalnya `hemat`. Hanya huruf kecil, angka, `-`, dan `_`. |
| 3 | Judul | Wajib | Maksimal 180 huruf. Contoh: "Belanja Hemat". |
| 4 | Deskripsi | Opsional | Satu kalimat penjelas. |
| 5 | Gambar | Opsional | Keunggulan minimal 800 × 800. Bagian lain minimal 1280 × 720. |
| 6 | Teks tombol | Opsional | Untuk bagian yang punya tombol. |
| 7 | Tujuan tombol | Opsional | Contoh: `/promo`. |
| 8 | Urutan tampilan | Wajib | Urutan antar keunggulan. |
| 9 | Aktif | Opsional | Centang supaya tampil. |

Kolom **Teks tombol kedua** dan **Tujuan tombol kedua** hanya muncul untuk **Banner utama beranda** dan **Banner halaman Layanan**. Bagian lain memang nggak punya tombol kedua.

### Cara pakai

![Daftar Bagian halaman](panduan-admin/bagian_list.jpg)

**Tambah keunggulan baru:**

1. Klik **Tambah Homepage** (1).
2. Pilih **Keunggulan perusahaan**.
3. Isi Kunci item dengan kata yang belum dipakai, lalu isi Judul dan Deskripsi.
4. Isi Urutan tampilan dan pastikan **Aktif** tercentang.
5. Klik **Simpan perubahan**.

**Cari dan filter:** pakai kotak pencarian dan status (2).

**Edit:** klik **Edit** (4), ubah, lalu simpan.

**Hapus:** klik **Hapus** (5) untuk satu data. Untuk banyak data, centang (3) lalu klik tombol hapus (6). Kalau semua keunggulan dihapus, bagian "Keunggulan Kami" ikut hilang dari website.

### Siapa yang bisa akses

Super Admin dan Editor Konten.

### Tips dan kesalahan umum

- Bagian "Keunggulan Kami" baru muncul kalau minimal ada satu keunggulan yang aktif.
- Jumlah 3 atau 4 keunggulan paling rapi dilihat.
- Kunci item nggak boleh kembar. Kalau ditolak, ganti katanya.
- Isi keunggulan dengan hal yang benar-benar dilakukan toko.

## Kelola Homepage: Kategori Produk

### Fungsi

Mengelompokkan produk, misalnya Makanan, Minuman, dan Kecantikan.

### Yang berubah di website

- **Beranda**, bagian "Kategori Produk": gambar (A) dan nama (B).
- **Promo**: tombol filter kategori.
- **Pengajuan vendor**: pilihan kategori saat vendor mengisi produknya.

![Kategori di Beranda](panduan-admin/kategori_site.jpg)

### Arti kolom isian

![Form Kategori, bagian atas](panduan-admin/kategori_form.jpg)<!--48-->
![Form Kategori, bagian bawah](panduan-admin/kategori_form_b.jpg)<!--48-->

| No | Kolom | Wajib? | Penjelasan dan contoh |
|---|---|---|---|
| 1 | Nama kategori | Wajib | Maksimal 100 huruf. Pendek saja, contohnya "Perawatan Rumah". |
| 2 | Alamat tautan | Opsional | Dibuat otomatis. Klik untuk membukanya kalau mau mengatur sendiri. |
| 3 | Gambar kategori | Opsional | Minimal 800 × 800, disarankan 1000 × 1000. Kalau kosong, ikon bawaan yang tampil. |
| 4 | Urutan tampilan | Wajib | Angka kecil tampil lebih dulu. |
| 5 | Aktif | Opsional | Kalau dimatikan, kategori **dan semua produknya** hilang dari website. |

### Cara pakai

![Daftar Kategori](panduan-admin/kategori_list.jpg)

**Tambah:** klik **Tambah Kategori Produk** (1), isi nama dan gambar, lalu simpan.

**Cari dan filter:** ketik nama kategori atau pilih status (2), lalu klik **Cari**.

**Edit:** klik **Edit** (3), ubah, lalu simpan.

**Hapus:** klik **Hapus** (4), atau centang beberapa untuk hapus massal, lalu konfirmasi. Kategori yang masih dipakai produk, produk vendor, atau promo **nggak bisa dihapus**:

![Kategori masih dipakai](panduan-admin/kategori_gagal.jpg)

Solusinya, pindahkan produknya ke kategori lain lewat tab **Produk**, atau cukup nonaktifkan kategorinya.

### Siapa yang bisa akses

Super Admin dan Editor Konten.

### Tips dan kesalahan umum

- Produk tiba-tiba hilang semua? Cek apakah kategorinya nonaktif.
- Pakai gaya foto yang mirip untuk semua kategori supaya Beranda kelihatan rapi.
- Buat kategori dulu, baru tambah produk.

## Kelola Homepage: Produk

### Fungsi

Daftar semua barang Jember Mart. Barang cukup ditambahkan **sekali di sini**. Kalau mau dipromokan, barangnya tinggal dipilih dari menu Kelola Promo.

### Yang berubah di website

**Beranda, "Produk Terbaru"** menampilkan maksimal 8 produk yang aktif dan dicentang sebagai produk unggulan. Kartunya berisi foto (7), kategori (1), dan nama (2), ditambah kemasan, deskripsi, dan harga.

![Produk di Beranda](panduan-admin/produk_site.jpg)

**Halaman kategori** muncul saat pengunjung mengklik salah satu kategori, dan menampilkan semua produk aktif di kategori itu. Barang yang sedang promo ada di atas (A), sisanya di "Produk Lainnya" (B).

![Produk per kategori](panduan-admin/produk_site_kat.jpg)<!--70-->

### Arti kolom isian

![Form Produk, bagian atas](panduan-admin/produk_form.jpg)<!--48-->
![Form Produk, bagian bawah](panduan-admin/produk_form2.jpg)<!--48-->

| No | Kolom | Wajib? | Penjelasan dan contoh |
|---|---|---|---|
| 1 | Kategori | Wajib | Pilih dari daftar Kategori Produk. |
| 2 | Nama produk | Wajib | Maksimal 180 huruf. Contoh: "Keripik Singkong Asin". |
| 3 | Alamat tautan | Opsional | Dibuat otomatis. |
| 4 | Ukuran atau kemasan | Opsional | Maksimal 60 huruf. Contoh: "250 gram", "1 liter", "isi 5". |
| 5 | Harga normal (Rp) | Opsional | Boleh ditulis `12500`, `12.500`, atau `Rp 12.500`. **Harus diisi** sebelum barang ikut promo. |
| 6 | Deskripsi | Opsional | Satu atau dua kalimat tentang isi, rasa, atau kegunaan. |
| 7 | Foto produk | Opsional | Minimal 1000 × 1000, disarankan 1200 × 1200. |
| 8 | Tampilkan sebagai produk unggulan | Opsional | Centang supaya masuk "Produk Terbaru" di Beranda. |
| 9 | Urutan tampilan | Wajib | Angka kecil tampil lebih dulu. |
| 10 | Aktif | Opsional | Centang supaya tampil di website. |

### Cara pakai

**Tambah:**

1. Klik **Tambah Produk**.
2. Pilih kategori, lalu isi nama, kemasan, dan harga normal.
3. Pilih foto, lalu tunggu keterangan resolusinya muncul.
4. Atur produk unggulan, urutan, dan status aktif.
5. Klik **Simpan perubahan** (11).

**Cari dan filter:** bisa berdasarkan nama, kategori, dan status. Gambarnya ada di bab Aturan umum.

**Edit:** klik **Edit** di baris produk. Perubahan nama, foto, dan harga normal otomatis ikut berubah di halaman promo.

**Hapus:** klik **Hapus**, atau centang beberapa produk untuk hapus massal. Produk yang masih terdaftar di promo **nggak bisa dihapus**. Keluarkan dulu dari **Kelola Promo, tab Produk Promo**, atau cukup nonaktifkan produknya.

### Siapa yang bisa akses

Super Admin dan Editor Konten.

### Tips dan kesalahan umum

Produk sudah disimpan tapi nggak muncul di Beranda? Cek urut dari atas:

1. Apakah **Aktif** tercentang?
2. Apakah **Tampilkan sebagai produk unggulan** tercentang?
3. Apakah kategorinya aktif?
4. Apakah sudah ada 8 produk unggulan lain dengan urutan lebih kecil?

Hal lain yang sering terjadi:

- Harga normal harus lebih tinggi dari harga promo selama barang itu masih ikut promo yang belum berakhir.
- Foto persegi dengan latar polos paling rapi di kartu produk.

## Kelola Homepage: Latar Produk

### Fungsi

Mengatur latar belakang di balik daftar produk.

### Yang berubah di website

**Beranda dan halaman kategori**, di area judul dan daftar produk. Kartu dan foto produknya nggak berubah.

![Latar bagian Produk](panduan-admin/latar_site.jpg)

### Arti kolom isian

![Form Latar Produk](panduan-admin/latar_form.jpg)

| No | Kolom | Wajib? | Penjelasan |
|---|---|---|---|
| 1 | Tampilan background | Wajib | **Otomatis** (gradien merah hitam), **Warna pilihan**, atau **Foto**. |
| 2 | Warna background | Opsional | Muncul kalau memilih Warna pilihan. Klik kotak warna atau ketik kodenya, misalnya `#b91830`. |
| 3 | Foto background | Opsional | Muncul kalau memilih Foto. Minimal 1280 × 720. Foto otomatis diberi lapisan gelap supaya judul terbaca. |

![Pilihan warna](panduan-admin/latar_warna.jpg)

### Cara pakai

**Lihat dan edit:**

1. Pilih tampilan background (1).
2. Pilih warna (2) atau foto (3).
3. Cek pratinjau (5), lalu klik **Simpan perubahan** (4).

**Tambah dan hapus:** nggak ada, karena pengaturannya cuma satu. Untuk kembali ke awal, pilih **Otomatis** lalu simpan.

### Siapa yang bisa akses

Super Admin dan Editor Konten.

### Tips dan kesalahan umum

- Warna judul menyesuaikan sendiri supaya tetap terbaca.
- Pilih foto yang nggak terlalu ramai supaya produk tetap jadi pusat perhatian.
- Kalau warna atau fotonya kosong, website kembali memakai gradien bawaan.

## Kelola Homepage: Judul Bagian

### Fungsi

Mengubah judul dan kalimat pengantar bagian di halaman Beranda, Promo, dan Layanan, misalnya "Kategori Produk" atau "Promo Aktif". Kolom yang dikosongkan memakai teks bawaan.

### Yang berubah di website

| Kelompok | Judul yang bisa diubah |
|---|---|
| Beranda | Judul Kategori Produk, Judul Produk (tanpa kategori dipilih), Subjudul produk yang sedang promo, Subjudul produk lainnya, Judul Promo Terbaru, Tautan ke semua promo |
| Beranda dan Tentang Kami | Judul Keunggulan |
| Promo | Judul Promo Aktif, Pengantar Promo Aktif |
| Detail promo | Judul barang promo |
| Layanan | Label kecil di atas judul banner, Judul daftar layanan, Pengantar daftar layanan, Judul panduan pengajuan, Judul syarat pengajuan |

### Arti kolom isian

![Tab Judul Bagian, bagian atas](panduan-admin/judul_form.jpg)

![Tab Judul Bagian, bagian bawah](panduan-admin/judul_form_b.jpg)<!--62-->

| No | Bagian | Penjelasan |
|---|---|---|
| 1 | Tab **Judul Bagian** | Ada di Kelola Homepage, paling kanan. |
| 2 | Kelompok halaman | Kolom dikelompokkan sesuai halaman tempat judulnya tampil. |
| 3 | Kolom judul | Teks samar di dalam kolom adalah teks bawaan. Ketik untuk menggantinya. Judul maksimal 120 huruf, label kecil dan tautan maksimal 60 huruf, pengantar maksimal 300 huruf. |
| 4 | **Halaman** | Memilih halaman yang tampil di pratinjau: Beranda, Promo, atau Layanan. Saat kamu klik sebuah kolom, pratinjau pindah sendiri ke halamannya. |
| 5 | Pratinjau | Judul berubah selagi kamu mengetik. |
| 6 | **Simpan perubahan** | Menyimpan semua judul sekaligus. |

### Cara pakai

**Edit:**

1. Buka **Kelola Homepage**, lalu tab **Judul Bagian** (1).
2. Klik kolom judul yang mau diganti (3) dan ketik teks baru.
3. Cek hasilnya di pratinjau (5).
4. Klik **Simpan perubahan** (6).

Cara lain: klik judulnya langsung di pratinjau menu mana pun, lalu klik **Edit bagian ini**. Kolomnya terbuka di panel samping.

**Kembali ke teks bawaan:** kosongkan kolomnya, lalu simpan.

**Tambah dan hapus:** nggak ada. Daftar judulnya tetap.

### Siapa yang bisa akses

Super Admin dan Editor Konten.

### Tips dan kesalahan umum

- Pakai judul pendek, 2 sampai 4 kata, supaya tetap rapi di ponsel.
- Judul Keunggulan dipakai di Beranda dan Tentang Kami sekaligus.
- Judul di sini nggak ikut efek gerak. Efek gerak hanya untuk judul banner di menu **Animasi Judul**.

## Kelola Promo: Daftar Promo

### Fungsi

Membuat acara promo seperti "Promo Gajian": judul, banner, periode, dan barang yang ikut.

### Yang berubah di website

**Beranda, "Promo Terbaru"** menampilkan maksimal 4 promo, yang paling baru mulai ada di depan. Terlihat judul (1), deskripsi (3), periode (7), banner (5), dan latar kartu (6).

![Promo Terbaru di Beranda](panduan-admin/promo_site_beranda.jpg)

**Halaman Promo, "Promo Aktif"** punya filter kategori (4), banner (5), dan sisa waktu (8).

![Promo Aktif](panduan-admin/promo_site_aktif.jpg)

**Halaman detail promo** terbuka saat kartu diklik, lengkap dengan daftar barangnya (A).

![Detail promo](panduan-admin/promo_site_detail.jpg)<!--66-->

### Arti kolom isian

![Form Promo, bagian atas](panduan-admin/promo_form.jpg)<!--48-->
![Form Promo, bagian bawah](panduan-admin/promo_form2.jpg)<!--48-->

| No | Kolom | Wajib? | Penjelasan dan contoh |
|---|---|---|---|
| 1 | Judul promo | Wajib | Maksimal 180 huruf. Contoh: "Promo Gajian Akhir Bulan". |
| 2 | Alamat tautan | Opsional | Dibuat otomatis. |
| 3 | Deskripsi | Wajib | Penawaran dan syaratnya. Contoh: "Diskon 20% untuk camilan pilihan. Berlaku selama persediaan masih ada." |
| 4 | Kategori promo | Opsional | Dipakai tombol filter di halaman Promo. |
| 5 | Banner promo | Wajib | Minimal 1280 × 720, disarankan 1920 × 1080. Bisa diganti, tapi nggak bisa dikosongkan. |
| 6 | Latar kartu promo di Beranda | Wajib | Otomatis, Warna pilihan, atau Foto (minimal 1280 × 720). |
| 7 | Tanggal dan jam mulai | Wajib | Waktu WIB. |
| 8 | Tanggal dan jam berakhir | Wajib | Waktu WIB, harus setelah waktu mulai. |
| 9 | Aktif selama periode promo | Opsional | Promo tampil kalau ini dicentang **dan** tanggalnya sedang berjalan. |

### Cara pakai

![Daftar Promo](panduan-admin/promo_list.jpg)

**Tambah promo:**

1. Klik **Tambah Promo** (2).
2. Isi judul, deskripsi, dan banner.
3. Isi tanggal mulai dan berakhir.
4. Pastikan **Aktif selama periode promo** tercentang, lalu klik **Simpan perubahan** (10 pada gambar form).
5. Lanjutkan dengan memilih barangnya.

**Memasukkan barang ke promo:** di Daftar Promo, klik **Pilih barang** (5 pada gambar daftar). Lalu:

![Pilih barang untuk promo](panduan-admin/promo_pilih.jpg)

1. Isi diskonnya dalam persen, dari 1 sampai 99 (1).
2. Cari barang atau pilih kategorinya (2).
3. Centang barang yang ikut (3).
4. Klik **Masukkan ke promo** (4).

Harga promo dihitung otomatis dari harga normal dan dibulatkan ke bawah ke ratusan rupiah. Barang yang sudah ikut promo ini atau belum punya harga normal nggak bisa dicentang.

![Barang berhasil masuk promo](panduan-admin/promo_pilih_ok.jpg)

**Cari dan filter:** pakai kotak pencarian dan status (3). Tab lainnya ada di atas (1).

**Edit:** klik **Edit** (4), ubah, lalu simpan.

**Hapus:** klik **Hapus** (6), atau centang beberapa kartu untuk hapus massal. Barangnya **tetap ada** di daftar Produk, yang hilang hanya keikutsertaannya di promo. Kalau promo dipakai slide carousel, muncul peringatan. Tombol di slide itu akan berubah menjadi "Jelajahi" dan mengarah ke daftar promo.

![Konfirmasi hapus promo](panduan-admin/promo_hapus.jpg)

### Siapa yang bisa akses

Super Admin dan Editor Konten.

### Tips dan kesalahan umum

- **Isi jam berakhir 23:59.** Kalau diisi 31 Desember pukul 00:00, promo sudah selesai begitu tanggal 31 dimulai.
- Format tanggal di kolom mengikuti bahasa browser. Di gambar, 12/18/2026 berarti 18 Desember 2026.
- Promo nggak tampil? Cek centang aktif, tanggal mulai, dan tanggal berakhirnya.
- Promo yang sudah lewat hilang sendiri dari website, jadi nggak perlu buru-buru dihapus.
- Diskon beda-beda per barang? Masukkan dulu semuanya, lalu ubah harganya di tab Produk Promo.

## Kelola Promo: Produk Promo

### Fungsi

Mengatur barang yang sudah masuk promo satu per satu: harga promo, urutan, dan status ikut atau tidaknya.

### Yang berubah di website

Bagian **Barang yang Promo** di halaman detail promo, serta label "Hemat", harga coret, dan harga promo di Beranda dan halaman kategori (A).

![Harga promo di halaman kategori](panduan-admin/produk_site_kat.jpg)<!--60-->

### Arti kolom isian

![Form Produk Promo](panduan-admin/pp_form.jpg)

| No | Kolom | Wajib? | Penjelasan dan contoh |
|---|---|---|---|
| 1 | Bagian dari promo | Wajib | Pilih promonya. |
| 2 | Barang | Wajib | Pilih dari daftar Produk yang sudah punya harga normal. |
| 3 | Harga promo (Rp) | Wajib | Harus lebih rendah dari harga normal. Persen hematnya dihitung otomatis. |
| 4 | Urutan tampilan | Wajib | Angka kecil tampil lebih dulu. |
| 5 | Ikutkan barang selama promonya aktif | Opsional | Hilangkan centang untuk mengeluarkan sementara. |

### Cara pakai

![Daftar Produk Promo](panduan-admin/pp_list.jpg)

**Tambah:** klik **Tambah Produk Promo** (1), pilih promo dan barang, isi harga promo, lalu simpan. Untuk banyak barang sekaligus, lebih cepat lewat **Pilih barang** di tab Daftar Promo.

**Cari dan filter:** ketik nama barang atau pilih status (2).

**Edit:** klik **Edit** (3), misalnya untuk membuat harga yang beda dari hasil hitungan diskon.

**Hapus:** klik **Hapus** (4), atau centang beberapa untuk hapus massal. Barang hanya keluar dari promo dan tetap ada di daftar Produk.

### Siapa yang bisa akses

Super Admin dan Editor Konten.

### Tips dan kesalahan umum

- Barang yang sama nggak bisa masuk dua kali ke promo yang sama.
- Kalau satu barang ikut beberapa promo, di Beranda dan halaman kategori yang tampil adalah harga termurah.
- Nama, foto, dan harga normal diubah di **Kelola Homepage, tab Produk**.

## Kelola Promo: Banner Carousel

### Fungsi

Mengatur banner besar yang bergeser di bagian atas halaman Promo.

### Yang berubah di website

**Halaman Promo**, paling atas: judul (1), deskripsi (2), gambar utama (5), tombol (9), dan titik penunjuk slide (A).

![Carousel di halaman Promo](panduan-admin/car_site.jpg)

### Arti kolom isian

![Form Carousel, bagian atas](panduan-admin/car_form.jpg)<!--48-->
![Form Carousel, bagian bawah](panduan-admin/car_form2.jpg)<!--48-->

| No | Kolom | Wajib? | Penjelasan dan contoh |
|---|---|---|---|
| 1 | Judul slide | Wajib | Maksimal 180 huruf. Contoh: "Promo Akhir Tahun". |
| 2 | Deskripsi singkat | Opsional | Satu kalimat. |
| 3 | Animasi teks | Wajib | Tanpa animasi, Fade up, Word stagger, Blur in, Typewriter, atau Marker highlight. Klik **Putar ulang di pratinjau** untuk mencobanya. |
| 4 | Durasi slide (detik) | Opsional | 3 sampai 15. Kosongkan untuk mengikuti durasi umum. |
| 5 | Gambar utama | Opsional | Minimal 1280 × 720. |
| 6 | Teks alternatif gambar | Opsional | Maksimal 255 huruf. Dibacakan untuk pengunjung tunanetra. Contoh: "Sayuran segar di dalam kantong belanja". |
| 7 | Background slide | Wajib | **Otomatis**, **Gradien pilihan** (atur warna awal, warna akhir, dan arah), atau **Foto** (minimal 1280 × 720). |
| 8 | Posisi teks | Wajib | Kiri atau Kanan. |
| 9 | Label tombol | Wajib | Maksimal 100 huruf. Contoh: "Lihat promo". |
| 10 | Tujuan tombol | Wajib | **Gulir ke daftar promo**, atau **Buka detail promo** lalu pilih **Promo tujuan**. |
| 11 | Urutan tampil | Wajib | Angka kecil tampil lebih dulu. |
| 12 | Tampilkan slide | Opsional | Centang supaya tampil. |

### Cara pakai

![Daftar Banner Carousel](panduan-admin/car_list.jpg)

**Tambah:**

1. Klik **Tambah Banner Carousel** (1).
2. Isi judul, gambar, dan tombol.
3. Cek pratinjau di kanan, lalu klik **Simpan perubahan**.

**Cari dan filter:** pakai kotak pencarian dan status di atas tabel.

**Edit:** klik **Edit** (3).

**Hapus:** klik **Hapus** (4), atau centang beberapa untuk hapus massal. Kalau nggak ada slide aktif sama sekali, halaman Promo memakai banner cadangan.

**Mengatur geser otomatis:** klik **Atur geser otomatis** (2).

![Pengaturan geser otomatis](panduan-admin/car_set.jpg)

1. Centang **Geser otomatis** (1) supaya slide berganti sendiri.
2. Isi durasi umum, 3 sampai 15 detik (2).
3. Klik **Simpan perubahan** (3).

### Siapa yang bisa akses

Super Admin dan Editor Konten.

### Tips dan kesalahan umum

- Website menampilkan **maksimal 3 slide** aktif dengan urutan terkecil. Slide keempat diberi keterangan "Belum tampil, carousel sudah berisi 3 slide".
- Kalau promo tujuan berakhir atau nonaktif, tombolnya berubah sendiri menjadi "Jelajahi" dan mengarah ke daftar promo.
- Letakkan teks di sisi yang berlawanan dengan objek utama foto.
- Durasi 5 sampai 7 detik biasanya cukup untuk membaca satu slide.

## Halaman Tentang: Profil Perusahaan

### Fungsi

Mengatur identitas Jember Mart: nama, logo, cerita perusahaan, dan kontak.

### Yang berubah di website

Menu ini berpengaruh ke **semua halaman**, karena nama, logo, dan kontak dipakai bersama. Nomor di gambar mengikuti nomor kolom.

**Bagian atas:** nama dan logo (1/11) di semua halaman, lalu pembuka Tentang Kami (2/3).

![Pembuka halaman Tentang Kami](panduan-admin/ten_site1.jpg)

**Profil Perusahaan:** Sejarah (4), Visi (5), Misi (6), Nilai (7).

![Profil Perusahaan](panduan-admin/ten_site2.jpg)

**Detail Kontak:** alamat, telepon, dan email (8/9/10), serta tombol WhatsApp (9).

![Detail kontak](panduan-admin/ten_site3.jpg)

**Bagian bawah semua halaman:** nama, deskripsi, alamat, dan kontak.

![Bagian bawah website](panduan-admin/ten_site4.jpg)

### Arti kolom isian

![Form Profil bagian 1](panduan-admin/ten_form1.jpg)

![Form Profil bagian 2](panduan-admin/ten_form2.jpg)<!--48-->
![Form Profil bagian 3](panduan-admin/ten_form3.jpg)<!--48-->

| No | Kolom | Wajib? | Penjelasan dan contoh |
|---|---|---|---|
| 1 | Nama perusahaan | Wajib | Maksimal 120 huruf. |
| 2 | Deskripsi perusahaan | Opsional | Beri satu baris kosong untuk membuat paragraf baru. |
| 3 | Background pembuka | Wajib | Otomatis, Gradien pilihan, atau Foto (minimal 1280 × 720). |
| 4 | Sejarah | Opsional | Cerita singkat berdirinya toko. |
| 5 | Visi | Opsional | Satu atau dua kalimat. |
| 6 | Misi | Opsional | Awali tiap baris dengan tanda `-` dan spasi supaya jadi daftar bertitik. |
| 7 | Nilai perusahaan | Opsional | Awali tiap baris dengan `1.`, `2.`, dan seterusnya supaya jadi daftar bernomor. |
| 8 | Alamat | Opsional | Alamat kantor utama. Satu alamat per baris. |
| 9 | Telepon | Opsional | 6 sampai 25 karakter: angka, spasi, `+`, `-`, dan kurung. Contoh: `0812-0000-0010`. |
| 10 | Email | Opsional | Contoh: `halo@contoh.com`. |
| 11 | Logo | Opsional | Minimal 512 × 128. PNG dengan latar transparan paling bagus. |
| 12 | Foto perusahaan | Opsional | Minimal 1280 × 720. Tampil di bagian Profil Perusahaan. |

### Cara pakai

**Lihat dan edit:**

1. Buka **Halaman Tentang**. Tab **Profil Perusahaan** langsung terbuka (0).
2. Ubah kolom yang diperlukan dan cek pratinjaunya.
3. Klik **Simpan perubahan** (13).

**Tambah dan hapus:** nggak ada, karena profil perusahaan cuma satu. Untuk menghilangkan satu bagian, kosongkan kolomnya.

### Siapa yang bisa akses

Super Admin dan Editor Konten.

### Tips dan kesalahan umum

- Cek ulang nomor telepon dan email. Keduanya dipakai di tombol WhatsApp, kontak, dan bagian bawah website.
- Kalau ada tulisan merah "Resolusinya masih rendah" di bawah logo, unggah logo yang lebih besar supaya tajam.
- Alamat di sini beda dengan daftar cabang. Cabang diatur di tab **Lokasi Cabang**.

## Halaman Tentang: Lokasi Cabang

### Fungsi

Mengatur daftar toko atau cabang beserta petanya.

### Yang berubah di website

**Tentang Kami, "Lokasi Cabang"**: nama (1), alamat (2), peta dan tombol Buka peta (3), telepon, dan jam buka (5).

![Lokasi Cabang di website](panduan-admin/cab_site.jpg)

### Arti kolom isian

![Form Lokasi Cabang](panduan-admin/cab_form.jpg)

| No | Kolom | Wajib? | Penjelasan dan contoh |
|---|---|---|---|
| 1 | Nama cabang | Wajib | Maksimal 180 huruf. Contoh: "Jember Mart Pusat". |
| 2 | Alamat lengkap cabang | Wajib | Maksimal 2000 huruf. Tulis jalan, nomor, kecamatan, dan kabupaten. |
| 3 | Lokasi di peta | Opsional | Dua angka dari Google Maps, contohnya `-8.172357, 113.700302`. Klik judulnya untuk membuka kolom ini. |
| 4 | Telepon cabang | Opsional | 6 sampai 25 karakter. |
| 5 | Jam operasional | Opsional | Contoh: "Setiap hari, 08.00–21.00". |
| 6 | Urutan tampilan | Wajib | Angka kecil tampil lebih dulu. |
| 7 | Tampilkan cabang di website | Opsional | Centang supaya tampil. |

**Cara mengambil titik lokasi:**

1. Buka Google Maps di komputer dan cari tokonya.
2. Klik kanan tepat di lokasi toko.
3. Klik pasangan angka di bagian atas menu. Angkanya otomatis tersalin.
4. Tempel di kolom **Titik lokasi dari Google Maps**, lalu klik **Cek titik di peta**.

### Cara pakai

![Daftar Lokasi Cabang](panduan-admin/cab_list.jpg)

**Tambah:** klik **Tambah Lokasi Cabang** (1), isi kolomnya, lalu klik **Simpan perubahan** (8 pada gambar form).

**Cari dan filter:** pakai pencarian dan status (2).

**Edit:** klik **Edit** (3).

**Hapus:** klik **Hapus** (4), atau centang beberapa untuk hapus massal. Cabang dan petanya hilang dari halaman Tentang Kami. Kalau toko cuma tutup sementara, nonaktifkan saja.

### Siapa yang bisa akses

Super Admin dan Editor Konten.

### Tips dan kesalahan umum

- Tempel **angkanya**, bukan tautan "Bagikan" dari Google Maps.
- Jangan sampai tanda minusnya hilang. Tanpa minus, petanya bisa nyasar jauh.
- Titik lokasi boleh kosong. Tombol **Buka peta** tetap bekerja memakai alamat.

## Halaman Layanan

### Fungsi

Mengatur daftar layanan toko dan banner di halaman Layanan.

### Yang berubah di website

**Banner atas halaman Layanan:** judul (A), deskripsi (B), tombol pertama (C), tombol kedua (E), dan gambar (G).

![Banner halaman Layanan](panduan-admin/lay_hero.jpg)

**Daftar "Layanan yang Tersedia":** nama (1), deskripsi (3), dan gambar (5).

![Daftar layanan](panduan-admin/lay_site.jpg)

### Arti kolom isian

![Form Layanan](panduan-admin/lay_form.jpg)

| No | Kolom | Wajib? | Penjelasan dan contoh |
|---|---|---|---|
| 1 | Nama layanan | Wajib | Maksimal 180 huruf. Contoh: "Belanja Lewat WhatsApp". |
| 2 | Alamat tautan | Opsional | Dibuat otomatis. |
| 3 | Deskripsi | Wajib | Jelaskan cara memakai layanannya. Teks yang lebih dari 320 huruf dilipat dengan tombol "Baca deskripsi lengkap". |
| 4 | Ikon layanan | Opsional | Toko, Produk/paket, Pengiriman, Belanja, Kerja sama, Pendaftaran, atau Bantuan. Hanya tampil kalau gambar kosong. |
| 5 | Gambar layanan | Opsional | Minimal 1000 × 720, disarankan 1280 × 960. |
| 6 | Urutan tampilan | Wajib | Angka kecil tampil lebih dulu. |
| 7 | Aktif | Opsional | Centang supaya tampil. |

### Cara pakai

![Daftar Layanan](panduan-admin/lay_list.jpg)

**Tambah:** klik **Tambah Layanan** (1), isi nama, deskripsi, dan gambar, lalu klik **Simpan perubahan** (8 pada gambar form).

**Cari dan filter:** pakai pencarian dan status di atas tabel.

**Edit:** klik **Edit** (3).

**Hapus:** klik **Hapus** (4), atau centang beberapa untuk hapus massal. Layanan langsung hilang dari website.

**Mengubah banner halaman Layanan:**

1. Klik **Edit hero** (2).
2. Ubah judul (A), deskripsi (B), atau gambar (G, minimal 1280 × 720).
3. Untuk tombol pertama, isi Teks tombol (C) dan Tujuan tombol (D). Kalau kosong, tombolnya memakai "Lihat layanan" ke daftar layanan.
4. Untuk tombol kedua, isi Teks tombol kedua (E) dan Tujuan tombol kedua (F). Kalau kosong, tombolnya memakai "Ajukan Produk" ke halaman pengajuan vendor.
5. Pastikan **Aktif** (H) tercentang, lalu simpan. Jangan ubah **Bagian halaman** dan **Kunci item**.

![Form banner Layanan, bagian atas](panduan-admin/lay_hero_form.jpg)

![Form banner Layanan, bagian bawah](panduan-admin/lay_hero_form_b.jpg)

### Siapa yang bisa akses

Super Admin dan Editor Konten.

### Tips dan kesalahan umum

- Pratinjau di menu ini menampilkan data yang **sudah disimpan**, jadi simpan dulu untuk melihat hasilnya.
- Judul "Layanan yang Tersedia" dan judul lain di halaman ini diubah lewat **Kelola Homepage, Judul Bagian**.
- Tulis layanan yang benar-benar tersedia, lengkap dengan cara menghubunginya.

## Animasi Judul

### Fungsi

Memilih efek gerak untuk judul besar di Beranda, Tentang Kami, dan Layanan, serta kata yang diberi marker merah.

### Yang berubah di website

Judul di bagian paling atas ketiga halaman itu. Contohnya di Beranda:

![Judul Beranda](panduan-admin/anim_site.jpg)

### Arti kolom isian

![Halaman Animasi Judul](panduan-admin/anim.jpg)

| No | Bagian | Wajib? | Penjelasan |
|---|---|---|---|
| 1 | Pakai semua rekomendasi | Opsional | Mengisi ketiga halaman dengan pilihan yang disarankan. Tetap harus disimpan. |
| 2 | Pilihan animasi | Wajib | Ada 8 pilihan, lihat tabel di bawah. |
| 3 | Kata yang diberi marker merah | Kadang | Minimal satu kata, hanya untuk dua efek yang memakai marker. |
| 4 | Contoh | | Menampilkan hasil pilihanmu. |
| 5 | Putar ulang | | Memutar contoh sekali lagi. |
| 6 | Simpan perubahan | | Menerapkan ke website. |

| Animasi | Kesan | Marker merah |
|---|---|---|
| Fade up + marker merah | Judul naik perlahan, lalu kata pilihan disapu merah | Ya |
| Marker highlight | Sapuan merah di belakang kata | Ya |
| Fade up | Judul naik perlahan | Tidak |
| Word stagger | Kata muncul satu per satu | Tidak |
| Blur in | Dari buram menjadi jelas | Tidak |
| Reveal (tirai) | Terbuka seperti tirai | Tidak |
| Typewriter | Seperti sedang diketik | Tidak |
| Tanpa animasi | Judul langsung tampil | Tidak |

### Cara pakai

**Lihat dan edit:**

1. Pilih animasi untuk tiap halaman (2).
2. Centang kata yang mau diberi marker (3), kalau efeknya memakai marker.
3. Cek contohnya (4) atau klik **Putar ulang** (5).
4. Klik **Simpan perubahan** (6).

**Tambah dan hapus:** nggak ada. Pilih **Tanpa animasi** kalau nggak mau ada gerakan.

### Siapa yang bisa akses

Super Admin dan Editor Konten.

### Tips dan kesalahan umum

- **Isi judulnya** nggak diubah di sini. Judul Beranda ada di Hero beranda, judul Tentang Kami mengikuti Nama perusahaan, dan judul Layanan ada di Edit hero pada Halaman Layanan.
- Setelah mengganti teks judul, buka lagi menu ini untuk memastikan kata yang diberi marker masih pas.
- Animasi nggak bergerak? Perangkat pengunjung mungkin memakai pengaturan "kurangi gerakan". Judul langsung tampil utuh, dan itu normal.
- Animasi teks di carousel diatur terpisah di tiap slide.

## Pengajuan Vendor

### Fungsi

Memeriksa vendor yang ingin memasok produknya ke Jember Mart, lalu menyetujui, meminta perbaikan, atau menolak.

### Yang berubah di website

Vendor mengisi formulir di halaman **Pengajuan Vendor**:

![Halaman pengajuan untuk vendor](panduan-admin/ven_site_form.jpg)

Keputusan admin tampil di halaman **Cek Status**: status terbaru (A), catatan dan tombol perbaikan (B), serta riwayatnya (C). Vendor membukanya dengan nomor registrasi dan email.

![Cek Status yang dilihat vendor](panduan-admin/ven_site.jpg)

> **Catatan:** Menyetujui pengajuan **tidak otomatis** menambahkan produk vendor ke website. Tambahkan produknya sendiri lewat Kelola Homepage, tab Produk.

### Arti status

| Status | Artinya | Langkah berikutnya |
|---|---|---|
| Menunggu Review | Baru masuk, belum diperiksa | Super Admin mengubah ke Sedang Ditinjau |
| Sedang Ditinjau | Sedang diperiksa | Setujui, minta revisi, atau tolak |
| Perlu Revisi | Menunggu perbaikan vendor | Tunggu vendor mengirim perbaikan |
| Disetujui | Pengajuan diterima | Hubungi vendor untuk kerja samanya |
| Ditolak | Pengajuan nggak dilanjutkan | Selesai. Super Admin masih bisa membuka peninjauan lagi |

Admin Vendor bisa langsung menyetujui atau menolak dari status Menunggu Review maupun Sedang Ditinjau.

### Melihat, mencari, dan menyaring

![Daftar Pengajuan Vendor](panduan-admin/ven_list.jpg)

1. Isi kata kunci (nomor registrasi, perusahaan, atau email), status, atau rentang tanggal (3).
2. Klik **Terapkan**.
3. Klik **Lihat detail** (5) untuk membuka pengajuannya.

![Detail pengajuan](panduan-admin/ven_detail.jpg)<!--72-->

Di halaman detail ada data usaha, produk, dan dokumen (1), kotak keputusan (2), serta riwayat status (3). Membuka foto atau mengunduh dokumen akan tercatat di Aktivitas Admin.

### Arti kolom keputusan

Kiri: tampilan Super Admin. Kanan: tampilan Admin Vendor.

![Kotak Tinjau Pengajuan untuk Super Admin](panduan-admin/ven_tinjau.jpg)<!--44-->
![Kotak Tinjau Pengajuan untuk Admin Vendor](panduan-admin/ven_adminvendor.jpg)<!--44-->

| No | Kolom (gambar kiri) | Wajib? | Penjelasan |
|---|---|---|---|
| 1 | Keputusan peninjauan | Wajib | Pilihannya mengikuti status sekarang dan peran kamu. |
| 2 | Catatan untuk vendor | Kadang | **Dibaca vendor.** Wajib saat minta revisi, menolak, atau membuka lagi peninjauan. Maksimal 4000 huruf. |
| 3 | Bagian yang perlu direvisi | Kadang | Wajib minimal satu saat minta revisi. Untuk foto produk, pilih "Produk / layanan". |
| 4 | Catatan internal admin | Opsional | Hanya dibaca admin. |
| 5 | Simpan status | | Klik setelah semuanya benar. |

Langkahnya:

1. Periksa data, foto, dan dokumen.
2. Pilih keputusan, lalu tulis catatannya. Contoh yang jelas: "Foto produk kurang jelas. Mohon unggah foto kemasan dari depan."
3. Klik **Simpan status**.

Admin Vendor melihat kotak yang lebih sederhana: keputusan (1), alasan (2), dan tombol simpan (3). Penolakan wajib disertai alasan.

### Tambah pengajuan (Super Admin)

Dipakai kalau vendor datang langsung atau mengirim data lewat jalur lain. Klik **Tambah pengajuan** (1 pada gambar daftar).

![Form Tambah Pengajuan, bagian 1](panduan-admin/ven_form.jpg)<!--84-->

![Form Tambah Pengajuan, bagian 2 dan 3](panduan-admin/ven_form_b.jpg)<!--84-->

**Bagian 1, Identitas perusahaan:**

| Kolom | Wajib? | Penjelasan dan contoh |
|---|---|---|
| Nama perusahaan, Jenis usaha, Bentuk badan usaha | Wajib | Contoh: "CV Contoh Pangan", "Makanan", "CV". |
| Nomor NIB | Opsional | 13 angka. |
| NPWP | Opsional | 15 atau 16 angka. |
| Alamat, Provinsi, Kabupaten atau kota, Kecamatan | Wajib | Alamat usaha yang sebenarnya. |
| Kode pos | Wajib | 5 angka. |
| Nama penanggung jawab, Jabatan, Nomor telepon | Wajib | Orang yang bisa dihubungi. |
| Email aktif | Wajib | Dipakai vendor untuk membuka Cek Status, jadi jangan sampai salah. |

**Bagian 2, Produk atau layanan** (minimal 1, maksimal 10):

| Kolom | Wajib? | Penjelasan dan contoh |
|---|---|---|
| Nama, Kategori, Deskripsi | Wajib | Kategori mengikuti daftar Kategori Produk. |
| Merek, Informasi tambahan | Opsional | Isi kalau ada. |
| Harga penawaran (Rp) | Wajib | Contoh: `12.500`. |
| Satuan produk | Wajib | Contoh: "pak", "liter". |
| Kapasitas atau jumlah pasokan | Wajib | Contoh: "100 pak per bulan". |
| Foto produk | Wajib | JPG, PNG, atau WebP, maksimal 3 MB. |

**Bagian 3, Dokumen persyaratan:** KTP penanggung jawab **wajib**. NIB, NPWP, profil perusahaan, sertifikat, dan dokumen lain opsional. Format PDF, JPG, atau PNG, maksimal 5 MB per file, dan total semua file maksimal 40 MB.

Klik **Simpan pengajuan** (4). Setelah itu muncul nomor registrasi dan kode revisi. **Catat dan kirim ke vendor saat itu juga**, karena kode revisi hanya ditampilkan sekali.

### Edit dan kode revisi baru (Super Admin)

![Tombol edit, hapus, dan kode revisi](panduan-admin/ven_kode.jpg)

- **Edit data pengajuan** (1): setelah disimpan, statusnya **kembali ke Menunggu Review** dan keputusan sebelumnya nggak berlaku lagi. Kalau email vendor diganti, kode revisi lama ikut hangus dan kode baru langsung muncul sekali. Catat, lalu kirim ke vendor.
- **Hapus pengajuan** (2): memindahkan pengajuan ke Arsip.
- **Vendor kehilangan kode revisi?** (3): buka bagian ini, lalu buat kode baru. Pastikan dulu yang menghubungi memang penanggung jawabnya. Kode lama langsung hangus.

### Hapus dan pulihkan (Super Admin)

Menghapus pengajuan berarti **memindahkannya ke Arsip**. Datanya nggak hilang, tapi Admin Vendor dan vendor nggak bisa melihatnya lagi.

1. Klik **Hapus** di daftar, atau centang beberapa lalu pakai tombol hapus massal (4 pada gambar daftar).
2. Klik tombol konfirmasi (1 pada gambar berikut).

![Konfirmasi pindah ke Arsip](panduan-admin/ven_hapus.jpg)

Untuk mengembalikannya, klik **Arsip** (2 pada gambar daftar). Buka pengajuannya lewat **Lihat detail** (1), lalu klik **Pulihkan pengajuan** (2).

![Arsip Pengajuan Vendor](panduan-admin/ven_arsip.jpg)

![Memulihkan dari Arsip](panduan-admin/ven_pulih.jpg)

### Siapa yang bisa akses

- **Super Admin:** semua fitur di bab ini.
- **Admin Vendor:** melihat pengajuan, membuka dokumen, menyetujui, dan menolak.
- **Editor Konten:** nggak bisa membuka menu ini.

### Tips dan kesalahan umum

- Baca lagi **Catatan untuk vendor** sebelum menyimpan. Jangan tertukar dengan Catatan internal.
- Vendor nggak bisa menemukan pengajuannya? Cocokkan nomor registrasi dan emailnya, lalu cek apakah pengajuan itu ada di Arsip.
- Pemberitahuan email otomatis baru jalan setelah layanan email website diatur. Sebelum itu, hubungi vendor secara manual.
- KTP dan dokumen vendor itu data pribadi. Jangan dibagikan ke luar, dan hapus file unduhan kalau sudah nggak dipakai.

## Pesan Masuk

### Fungsi

Membaca pesan dari pengunjung website.

### Yang berubah di website

Nggak ada yang berubah di website. Pesannya datang dari formulir **Kontak Kami** di halaman Tentang Kami:

![Formulir Kontak Kami](panduan-admin/pes_site.jpg)

### Arti data dan status

| Data | Penjelasan |
|---|---|
| Pengirim | Nama dan email yang diisi pengunjung. |
| Pesan | Potongan isi pesan. |
| Dikirim | Tanggal dan jam dalam WIB. |
| Belum dibaca | Pesan baru. Jumlahnya muncul di menu kiri. |
| Sudah dibaca | Otomatis berubah saat pesan dibuka. |
| Sudah dibalas | Kamu tandai sendiri setelah membalas. |

### Cara pakai

![Daftar Pesan Masuk](panduan-admin/pes_list.jpg)

**Tambah:** nggak ada, karena pesan hanya datang dari pengunjung. Isinya juga nggak bisa diedit.

**Cari dan filter:** cari nama, email, atau isi pesan, lalu saring dengan status dan tanggal (2). Angka di menu (1) adalah jumlah pesan yang belum dibaca.

**Baca dan balas:** klik **Buka pesan** (4 pada gambar daftar). Lalu:

![Detail pesan](panduan-admin/pes_detail.jpg)

1. Klik **Balas via email** (1). Aplikasi email di perangkatmu akan terbuka.
2. Tulis dan kirim balasannya dari sana.
3. Kembali ke halaman ini, lalu klik **Tandai sudah dibalas** (2).

Klik **Tandai belum dibaca** (3) kalau mau ditangani nanti.

**Hapus:** klik **Hapus pesan** (4 pada gambar detail), atau centang beberapa di daftar lalu pakai tombol hapus massal (3 pada gambar daftar). Pesan yang dihapus hilang permanen.

### Siapa yang bisa akses

Hanya Super Admin.

### Tips dan kesalahan umum

- Mengklik **Balas via email** belum mengirim apa pun dan belum mengubah status.
- Tombol balas nggak bereaksi? Mungkin perangkatmu belum punya aplikasi email bawaan. Salin alamat emailnya dan balas dari layanan email yang biasa kamu pakai.
- Jangan klik tautan mencurigakan di dalam pesan.

## Akun Admin

### Fungsi

Membuat akun untuk tim, mengatur perannya, mengganti kata sandi, dan mencabut akses.

### Yang berubah di website

Nggak ada yang berubah untuk pengunjung. Menu ini hanya mengatur siapa yang bisa masuk ke panel admin.

### Arti kolom isian

![Halaman Akun Admin](panduan-admin/akun.jpg)

| No | Kolom | Wajib? | Penjelasan dan contoh |
|---|---|---|---|
| 1 | Nama | Wajib | Maksimal 120 huruf. Contoh: "Budi Contoh". |
| 2 | Email | Wajib | Dipakai untuk masuk. Satu email hanya untuk satu akun. |
| 3 | Peran | Wajib | Super Admin, Editor Konten, atau Admin Vendor. |
| 4 | Akun aktif | Opsional | Kalau nggak dicentang, akunnya nggak bisa dipakai masuk. |
| 5 | Kata sandi | Wajib | 12 sampai 72 karakter. Pakai gabungan beberapa kata supaya gampang diingat. |
| 6 | Konfirmasi kata sandi | Wajib | Ketik ulang kata sandi yang sama. |

### Cara pakai

**Tambah:** isi kolom 1 sampai 6, lalu klik **Buat akun admin** (7). Sampaikan kata sandinya secara pribadi.

**Lihat, cari, dan filter:** jumlah akun per peran ada di atas (A). Cari nama atau email, lalu saring peran dan status (B).

**Edit atau ganti kata sandi:**

1. Klik **Edit akun** (C).
2. Ubah datanya. Kosongkan kata sandi baru kalau nggak mau diganti.
3. Klik **Simpan akun**. Pemilik akun harus masuk lagi setelahnya.

![Form Edit Akun](panduan-admin/akun_edit.jpg)

**Hapus:** akun **nggak bisa dihapus**, supaya riwayat kerjanya tetap jelas. Untuk mencabut akses, hilangkan centang **Akun aktif** lalu simpan.

### Siapa yang bisa akses

Hanya Super Admin.

### Tips dan kesalahan umum

- Kamu nggak bisa mengubah peran atau menonaktifkan akunmu sendiri. Minta Super Admin lain melakukannya.
- Harus selalu ada minimal satu Super Admin yang aktif. Idealnya dua, supaya ada cadangan kalau salah satunya lupa kata sandi.
- Beri peran secukupnya. Yang mengurus promo cukup Editor Konten.
- Buat satu akun untuk satu orang, dan nonaktifkan akun anggota yang sudah keluar.

## Aktivitas Admin

### Fungsi

Catatan otomatis tentang siapa melakukan apa dan kapan. Berguna kalau ada perubahan yang perlu ditelusuri.

### Yang berubah di website

Nggak ada yang berubah di website.

### Arti data

| Data | Penjelasan |
|---|---|
| Nama admin | Akun yang melakukan tindakan. |
| Isi aktivitas | Misalnya masuk ke panel, menyimpan konten, menghapus data, atau membuka foto pengajuan vendor. |
| Waktu | Tanggal dan jam dalam WIB. |

### Cara pakai

![Daftar Aktivitas Admin](panduan-admin/akt_list.jpg)

**Tambah dan edit:** nggak ada, karena semuanya dicatat otomatis.

**Cari dan filter:** ketik nama admin atau isi aktivitas, pilih rentang tanggal, lalu klik **Terapkan** (1).

**Hapus:**

1. Centang catatan yang mau dihapus (2).
2. Klik **Hapus … catatan yang dipilih** (3).
3. Konfirmasi di halaman berikutnya.

Catatan yang dihapus hilang permanen, dan tindakan menghapusnya ikut dicatat.

### Siapa yang bisa akses

Hanya Super Admin.

### Tips dan kesalahan umum

- Sebaiknya jangan hapus catatan kalau nggak perlu, karena ini bukti kalau nanti ada masalah.
- Ada aktivitas yang mencurigakan? Ganti kata sandi akun itu lewat menu Akun Admin. Sesi lamanya langsung berakhir.

## Contekan cepat

### Mau ubah apa, buka menu mana

| Yang mau diubah | Buka menu |
|---|---|
| Gambar atau judul besar di Beranda | Kelola Homepage, Hero beranda |
| Tombol kedua di banner Beranda | Kelola Homepage, Hero beranda |
| Judul bagian seperti "Kategori Produk" atau "Promo Aktif" | Kelola Homepage, Judul Bagian |
| Keunggulan toko | Kelola Homepage, Bagian halaman |
| Barang, harga normal, foto barang | Kelola Homepage, Produk |
| Latar di balik daftar produk | Kelola Homepage, Latar Produk |
| Diskon atau acara promo | Kelola Promo, Daftar Promo |
| Harga promo satu barang | Kelola Promo, Produk Promo |
| Banner bergeser di halaman Promo | Kelola Promo, Banner Carousel |
| Nama, logo, telepon, email, alamat utama | Halaman Tentang, Profil Perusahaan |
| Toko cabang dan jam buka | Halaman Tentang, Lokasi Cabang |
| Banner atau daftar layanan | Halaman Layanan |
| Efek gerak judul | Animasi Judul |
| Kata sandi anggota tim | Akun Admin |

### Data nggak tampil di website?

1. Apakah muncul kotak hijau "Perubahan berhasil disimpan."?
2. Apakah **Aktif** tercentang?
3. Untuk produk: apakah kategorinya aktif dan produknya ditandai unggulan?
4. Untuk promo: apakah tanggal sekarang ada di dalam periodenya?
5. Untuk carousel: apakah sudah ada 3 slide lain yang aktif?
6. Sudah muat ulang halaman website dengan **Ctrl + F5**?
