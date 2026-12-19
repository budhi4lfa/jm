<?php

namespace Config;

use App\Models\AdminModel;
use App\Models\PublicContentModel;
use App\Services\AdminVendorReview;

/** Help text for admin views. Keep button names and rules aligned with the application. */
final class AdminGuide
{
    private static function guide(string $purpose, string $impact, array $tasks, array $notes = []): array
    {
        $guide = compact('purpose', 'impact', 'tasks', 'notes');
        array_walk_recursive($guide, static function (&$text): void { $text = str_replace('WIB', jm_timezone_code(), $text); });
        return $guide;
    }

    public static function content(string $resource, string $mode, array $row = [], bool $heroEditor = false): array
    {
        $section = $row['section_key'] ?? '';
        $key = $resource === 'homepage' && $heroEditor ? 'hero' : $resource;
        if ($resource === 'homepage' && $mode === 'form' && $section === 'services_hero') {
            $key = 'services-hero';
        }
        $definitions = self::contentDefinitions();
        $data = $definitions[$key];
        if ($mode === 'list') {
            $label = AdminContent::RESOURCES[$resource]['label'];
            $tasks = [
                'Menambah data' => ['Klik Tambah ' . $label . ', isi kolom yang diperlukan, lalu klik Simpan perubahan.'],
                'Mencari dan mengedit' => ['Isi pencarian atau pilih filter yang tersedia, lalu klik Cari. Klik Reset untuk mengosongkan filter.', 'Klik Edit pada data yang ingin diubah. Periksa isian, lalu klik Simpan perubahan.'],
                'Menghapus data' => ['Klik Hapus pada data yang dipilih, baca konfirmasinya, lalu klik Ya, hapus konten. Klik Batal jika tidak jadi.', 'Untuk beberapa data, centang baris atau kartu, gunakan tombol hapus di atas daftar, lalu periksa daftar pada halaman konfirmasi.'],
            ];
            if ($resource === 'promo') {
                $tasks['Memasukkan barang ke promo'] = ['Klik Pilih barang pada kartu promo, centang barang, isi persentase diskon, lalu klik Masukkan ke promo.', 'Untuk mengganti harga satu barang, buka tab Produk Promo dan klik Edit.'];
            }
            if ($resource === 'banner-promo') {
                $tasks['Mengatur perpindahan slide'] = ['Klik Atur geser otomatis, atur geser otomatis dan durasi umum, lalu klik Simpan perubahan.'];
            }
            if ($resource === 'layanan') {
                $tasks['Mengubah banner Layanan'] = ['Klik Edit hero, atau Tambah hero jika banner belum dibuat. Ubah judul, deskripsi, dan gambar, lalu klik Simpan perubahan.'];
            }
            $notes = array_merge($data['notes'], [
                'Pilih semua di halaman ini hanya memilih data di halaman yang sedang dibuka. Daftar menampilkan maksimal 15 data per halaman; gunakan Berikutnya jika tersedia.',
                'Penghapusan konten bersifat permanen. Untuk menyembunyikan sementara, klik Edit dan hilangkan centang status aktif. Hapus massal dibatalkan seluruhnya jika ada data yang tidak boleh dihapus.',
            ]);
        } else {
            $tasks = ['Langkah penggunaan' => $data['form']];
            $notes = array_merge($data['notes'], [
                'Kolom bertanda * wajib diisi. Perubahan baru diterapkan setelah disimpan; pratinjau belum mengubah website.',
                'Jika ada kesalahan isian, perbaiki kolom yang ditandai dan pilih ulang berkas unggahan sebelum menyimpan lagi.',
                'Jika muncul pesan data telah berubah, salin isian penting, muat ulang halaman, lalu ulangi perubahan pada data terbaru.',
            ]);
        }
        return self::guide($data['purpose'], $data['impact'], $tasks, $notes);
    }

    private static function contentDefinitions(): array
    {
        $slideLimit = PublicContentModel::PROMO_SLIDE_LIMIT;
        return [
            'hero' => [
                'purpose' => 'Mengatur judul, deskripsi, gambar, dan tombol utama pada banner pembuka Beranda.',
                'impact' => 'Mengubah bagian paling atas Beranda. Tombol Ajukan Produk mengikuti pengaturan bawaan website.',
                'form' => ['Ubah judul dan deskripsi banner.', 'Jika memakai tombol, isi Teks tombol dan Tujuan tombol bersamaan, misalnya Lihat promo dan /promo.', 'Pilih gambar jika ingin mengganti, periksa pratinjau, lalu klik Simpan perubahan.', 'Buka Beranda untuk memeriksa hasil yang sudah disimpan.'],
                'notes' => ['Beranda memakai satu hero. Pertahankan urutan yang ada; jika hero dinonaktifkan, judul dan teks bawaan dipakai.', 'Pilih gambar dengan objek utama di kanan agar tidak tertutup teks. Efek gerak judul diatur di Animasi Judul.'],
            ],
            'homepage' => [
                'purpose' => 'Mengelola potongan teks dan gambar untuk keunggulan perusahaan serta banner halaman.',
                'impact' => 'Keunggulan aktif tampil di Beranda dan Tentang Kami. Banner mengikuti Bagian halaman yang dipilih; banner Promo menjadi cadangan carousel.',
                'form' => ['Pilih Bagian halaman. Untuk menambah keunggulan, pilih Keunggulan perusahaan.', 'Isi Kunci item yang unik, misalnya hemat. Gunakan main untuk banner utama atau ajakan vendor.', 'Isi judul, deskripsi, dan gambar sesuai kebutuhan. Jika memakai tombol, isi teks dan tujuan bersamaan.', 'Atur Urutan tampilan dan Aktif, lalu klik Simpan perubahan.'],
                'notes' => ['Kunci item memakai huruf kecil, angka, tanda - atau _. Kunci yang sama tidak boleh dipakai dua kali dalam bagian yang sama.', 'Keunggulan Kami muncul jika ada keunggulan aktif. Menghapus semua keunggulan menghilangkan bagian tersebut.', 'Ajakan mendaftar sebagai vendor saat ini belum dipasang di halaman publik. Tombol banner Layanan mengikuti bawaan website.'],
            ],
            'services-hero' => [
                'purpose' => 'Mengubah banner pembuka pada halaman Layanan.',
                'impact' => 'Mengubah judul, deskripsi, dan gambar di bagian paling atas halaman Layanan.',
                'form' => ['Pertahankan Bagian halaman sebagai Banner halaman Layanan dan Kunci item sebagai main.', 'Ubah judul, deskripsi, atau gambar. Gambar minimal 1280 × 720 piksel.', 'Pastikan Aktif dicentang, lalu klik Simpan perubahan.', 'Buka halaman Layanan untuk memeriksa hasilnya.'],
                'notes' => ['Tombol pada banner Layanan mengikuti bawaan website. Mengisi Teks tombol dan Tujuan tombol tidak mengubah tombol tersebut.'],
            ],
            'kategori' => [
                'purpose' => 'Mengelompokkan produk agar pengunjung dan vendor mudah memilih jenis barang.',
                'impact' => 'Mengubah Kategori Produk di Beranda, filter kategori di Promo, serta pilihan kategori pada pengajuan vendor.',
                'form' => ['Isi nama kategori yang singkat, misalnya Perawatan Rumah.', 'Tambahkan gambar jika tersedia. Alamat tautan dapat dibiarkan dibuat otomatis.', 'Atur urutan dan Aktif, lalu klik Simpan perubahan.'],
                'notes' => ['Kategori nonaktif menyembunyikan kategori dan produk di dalamnya dari website.', 'Kategori yang masih dipakai produk, produk vendor, atau promo tidak dapat dihapus. Pindahkan pemakaiannya lebih dahulu atau nonaktifkan kategorinya.'],
            ],
            'produk' => [
                'purpose' => 'Mengelola daftar barang, foto, kemasan, dan harga normal Jember Mart.',
                'impact' => 'Mengubah produk di halaman kategori dan Produk Terbaru di Beranda. Nama, foto, serta harga normal juga dipakai pada promo barang tersebut.',
                'form' => ['Pilih kategori, lalu isi nama, ukuran atau kemasan, dan harga normal jika tersedia.', 'Pilih foto produk dan periksa keterangan resolusinya.', 'Centang Tampilkan sebagai produk unggulan jika ingin memasukkan barang ke Produk Terbaru di Beranda.', 'Atur urutan dan Aktif, lalu klik Simpan perubahan.'],
                'notes' => ['Produk Terbaru menampilkan maksimal 8 produk unggulan aktif dari kategori aktif, sesuai urutan tampilan.', 'Harga normal wajib diisi sebelum barang ikut promo dan harus lebih tinggi dari harga promo yang belum berakhir.', 'Produk yang masih dipakai di Produk Promo tidak dapat dihapus. Keluarkan dari promo lebih dahulu atau nonaktifkan produk.'],
            ],
            'latar-produk' => [
                'purpose' => 'Mengatur latar belakang di balik judul dan daftar produk.',
                'impact' => 'Mengubah latar bagian Produk di Beranda dan halaman kategori. Foto serta isi kartu produk tetap mengikuti data produk.',
                'form' => ['Pilih Tampilan background: Otomatis, Warna pilihan, atau Foto.', 'Jika memilih warna, pilih warna atau isi kode seperti #b91830. Jika memilih foto, unggah foto yang memenuhi ketentuan.', 'Periksa pratinjau, lalu klik Simpan perubahan.', 'Untuk kembali ke tampilan bawaan, pilih Otomatis lalu simpan.'],
                'notes' => ['Pengaturan ini hanya satu, sehingga tidak perlu menambah atau menghapus data. Foto diberi lapisan gelap agar judul mudah dibaca.'],
            ],
            'promo' => [
                'purpose' => 'Membuat penawaran promo, menentukan jadwalnya, dan memilih barang yang ikut promo.',
                'impact' => 'Mengubah kartu Promo Terbaru di Beranda, daftar Promo Aktif, dan halaman detail promo.',
                'form' => ['Isi judul, deskripsi penawaran, serta syarat promo. Pilih kategori jika diperlukan.', 'Unggah Banner promo dan pilih latar kartu promo di Beranda.', 'Isi tanggal dan jam mulai serta berakhir dalam WIB. Waktu berakhir harus setelah waktu mulai.', 'Centang Aktif selama periode promo, periksa pratinjau, lalu klik Simpan perubahan.', 'Di Daftar Promo, klik Pilih barang untuk memasukkan barang dan menentukan diskonnya.'],
                'notes' => ['Promo hanya tampil ketika aktif dan berada dalam jadwalnya. Beranda menampilkan maksimal 4 promo yang sedang berjalan, mulai dari yang paling baru dimulai.', 'Banner promo wajib tersedia. Barang promo harus berasal dari tab Produk dan sudah memiliki harga normal.', 'Menghapus promo menghapus keikutsertaan barang, sementara barang tetap ada di Produk. Jika promo dipakai carousel, tombol slide beralih ke daftar promo.'],
            ],
            'produk-promo' => [
                'purpose' => 'Mengatur keikutsertaan barang dan harga diskonnya dalam suatu promo.',
                'impact' => 'Mengubah daftar dan harga barang di detail promo serta bagian promo pada halaman kategori.',
                'form' => ['Pilih Bagian dari promo dan Barang yang sudah memiliki harga normal.', 'Isi Harga promo lebih rendah dari harga normal. Persentase hemat dihitung otomatis.', 'Atur urutan dan Ikutkan barang selama promonya aktif, lalu klik Simpan perubahan.'],
                'notes' => ['Nama, foto, kemasan, dan harga normal diambil dari tab Produk. Barang yang sama tidak boleh dimasukkan dua kali ke promo yang sama.', 'Harga diskon tampil jika promo sedang berjalan, keikutsertaan barang aktif, serta produk dan kategorinya aktif.', 'Menghapus data ini hanya mengeluarkan barang dari promo. Setelah promo berakhir, barang tetap dapat tampil di kategorinya dengan harga normal.', 'Untuk menambahkan banyak barang sekaligus, gunakan Pilih barang pada kartu di Daftar Promo.'],
            ],
            'banner-promo' => [
                'purpose' => 'Mengelola banner bergeser di bagian paling atas halaman Promo.',
                'impact' => 'Mengubah judul, gambar, latar, animasi, dan tombol pada carousel halaman Promo.',
                'form' => ['Isi judul dan deskripsi singkat, lalu pilih animasi teks dan durasi slide jika diperlukan.', 'Tambahkan gambar utama dan teks alternatifnya jika tersedia. Pilih background dan posisi teks.', 'Isi Label tombol. Pilih Gulir ke daftar promo atau Buka detail promo, lalu pilih Promo tujuan jika diperlukan.', 'Atur Urutan tampil dan Tampilkan slide. Periksa pratinjau atau klik Putar ulang di pratinjau.', 'Klik Simpan perubahan dan periksa halaman Promo.'],
                'notes' => ["Hanya {$slideLimit} slide aktif dengan urutan terkecil yang tampil. Slide lainnya tetap tersimpan.", 'Gambar utama boleh kosong. Slide dapat memakai teks dan latar saja. Jika tidak ada slide aktif, website memakai banner cadangan.', 'Durasi khusus 3–15 detik; kosongkan untuk mengikuti durasi umum. Animasi carousel diatur terpisah dari Animasi Judul.', 'Jika promo tujuan tidak aktif atau sudah berakhir, tombol di website beralih ke daftar promo.'],
            ],
            'pengaturan-carousel' => [
                'purpose' => 'Mengatur perpindahan otomatis dan durasi bawaan seluruh slide carousel Promo.',
                'impact' => 'Mengubah cara banner Promo bergeser. Durasi khusus pada masing-masing slide tetap didahulukan.',
                'form' => ['Centang Geser otomatis jika slide ingin berpindah sendiri.', 'Isi Durasi umum per slide antara 3 dan 15 detik.', 'Klik Simpan perubahan, lalu buka halaman Promo untuk memeriksa hasilnya.'],
                'notes' => ['Geser otomatis berhenti sementara saat carousel diarahkan kursor atau disentuh. Pengaturan kurangi gerakan pada perangkat menonaktifkan gerak otomatis dan animasi teks.'],
            ],
            'tentang' => [
                'purpose' => 'Mengelola identitas, cerita, kontak, dan tampilan pembuka perusahaan.',
                'impact' => 'Mengubah Tentang Kami, nama dan logo di navigasi, kontak, tombol WhatsApp, serta bagian bawah website.',
                'form' => ['Isi nama dan deskripsi perusahaan, lalu pilih background pembuka.', 'Lengkapi sejarah, visi, misi, dan nilai perusahaan sesuai informasi yang benar.', 'Periksa alamat, telepon, dan email. Tambahkan logo atau foto perusahaan bila diperlukan.', 'Periksa pratinjau, klik Simpan perubahan, lalu cek kontak dan halaman Tentang Kami.'],
                'notes' => ['Profil perusahaan dipakai bersama oleh beberapa halaman. Periksa kontak dengan teliti karena dipakai untuk menghubungi toko.', 'Gunakan baris kosong untuk paragraf, awalan - dan spasi untuk daftar misi, serta 1., 2., dan seterusnya untuk daftar nilai.', 'Alamat profil adalah kontak utama. Daftar toko beserta petanya dikelola di tab Lokasi Cabang.'],
            ],
            'cabang' => [
                'purpose' => 'Mengelola lokasi toko, alamat, peta, telepon, dan jam buka setiap cabang.',
                'impact' => 'Mengubah bagian Lokasi Cabang pada halaman Tentang Kami.',
                'form' => ['Isi nama dan alamat lengkap cabang.', 'Jika memakai titik peta, buka Google Maps, klik kanan lokasi toko, lalu salin pasangan angkanya.', 'Buka Lokasi di peta, tempel pasangan angka seperti -8.172357, 113.700302, lalu klik Cek titik di peta.', 'Isi telepon dan jam operasional jika diketahui. Atur urutan dan Tampilkan cabang di website, lalu klik Simpan perubahan.'],
                'notes' => ['Tempel pasangan angka titik lokasi, bukan tautan Bagikan. Pertahankan tanda minusnya.', 'Titik lokasi boleh kosong; tombol Buka peta memakai alamat cabang. Jika tutup sementara, nonaktifkan cabang.'],
            ],
            'layanan' => [
                'purpose' => 'Mengelola layanan yang tersedia di toko dan banner pembuka halaman Layanan.',
                'impact' => 'Mengubah daftar Layanan yang Tersedia. Banner pembuka diatur melalui Edit hero pada daftar layanan.',
                'form' => ['Isi nama layanan dan deskripsi yang menjelaskan cara menggunakan layanan tersebut.', 'Pilih ikon atau unggah gambar layanan. Ikon dipakai jika gambar kosong.', 'Atur urutan dan Aktif, lalu klik Simpan perubahan.', 'Buka halaman Layanan untuk memeriksa hasil yang sudah disimpan.'],
                'notes' => ['Tulis layanan yang benar-benar tersedia beserta cara menghubunginya. Deskripsi panjang dapat dibuka pengunjung melalui Baca deskripsi lengkap.', 'Pratinjau pada daftar Layanan menampilkan data yang sudah disimpan. Simpan dahulu untuk melihat hasil perubahan.'],
            ],
        ];
    }

    public static function page(string $page, array $context = []): array
    {
        switch ($page) {
            case 'dashboard':
                $admin = $context['admin'];
                $tasks = ['Mulai bekerja' => ['Pilih menu di samping sesuai pekerjaan. Pada ponsel, ketuk Menu untuk membuka daftar menu.', 'Gunakan Website publik untuk melihat hasil di website. Setelah selesai, klik Keluar.']];
                if (AdminModel::can($admin, 'vendor')) {
                    $tasks['Memantau pengajuan'] = ['Klik kartu jumlah pengajuan untuk menyaring daftar menurut status.', 'Isi pencarian atau pilih status pada tabel, klik Terapkan, lalu klik Tinjau untuk memeriksa pengajuan. Grafik di bawah merangkum pengajuan 6 bulan terakhir.'];
                }
                if (AdminModel::can($admin, 'content')) {
                    $tasks['Mengelola website'] = ['Lihat ringkasan jumlah konten, lalu buka menu pengelolaan yang sesuai untuk mengubahnya.'];
                }
                if (AdminModel::can($admin, 'activity')) {
                    $tasks['Menelusuri perubahan'] = ['Baca aktivitas terbaru. Buka Aktivitas Admin untuk mencari catatan lebih lengkap.'];
                }
                return self::guide('Melihat ringkasan pekerjaan dan membuka menu sesuai hak akses akun Anda.', 'Halaman ini menampilkan ringkasan; tidak ada isian yang perlu disimpan.', $tasks);
            case 'login':
                return self::guide('Masuk ke panel admin untuk mengelola Jember Mart sesuai peran akun.', 'Setelah masuk, menu yang tersedia mengikuti izin akun Anda.', ['Cara masuk' => ['Isi Email administrator dan Kata sandi. Klik Tampilkan jika ingin memeriksa ketikan.', 'Klik Masuk ke dashboard.', 'Setelah selesai bekerja, klik Keluar, terutama di komputer bersama.']], ['Jika lupa kata sandi, minta Super Admin menggantinya melalui Akun Admin.', 'Jika terlalu banyak percobaan masuk, tunggu sekitar 5 menit sebelum mencoba lagi. Sesi berakhir setelah 30 menit tanpa aktivitas atau paling lama 8 jam.']);
            case 'title-animations':
                return self::guide('Memilih efek gerak judul dan kata yang diberi marker merah.', 'Mengubah animasi judul pembuka Beranda, Tentang Kami, dan Layanan.', ['Mengatur animasi' => ['Pilih animasi untuk setiap halaman, atau klik Pakai semua rekomendasi.', 'Untuk efek marker, centang minimal satu kata yang ingin ditandai merah.', 'Periksa contoh dan klik Putar ulang bila perlu.', 'Klik Simpan perubahan. Pilih Tanpa animasi jika ingin judul langsung tampil.']], ['Teks judul diubah di Hero beranda, Nama perusahaan, atau banner Layanan. Setelah mengganti teks, periksa kembali pilihan kata marker.', 'Pakai semua rekomendasi belum menyimpan perubahan. Animasi carousel Promo diatur pada masing-masing slide.', 'Perangkat dengan pengaturan kurangi gerakan langsung menampilkan judul tanpa animasi.']);
            case 'promo-pick':
                return self::guide('Memasukkan beberapa barang sekaligus ke promo yang sedang dibuka.', 'Harga promo dihitung dari harga normal dan persentase diskon untuk barang baru yang dipilih.', ['Memilih barang' => ['Isi Diskon untuk barang yang dicentang (%) dengan angka 1–99.', 'Gunakan pencarian atau kategori untuk menemukan barang, lalu centang barang yang ingin dimasukkan.', 'Klik Masukkan ke promo. Untuk mengubah harga per barang sesudahnya, buka Produk Promo atau klik Ubah harga.']], ['Barang tanpa harga normal belum dapat dipilih; klik Isi harga lebih dahulu.', 'Barang yang sudah ada dalam promo ini ditandai dan tidak ditambahkan ulang. Pencarian tidak membatalkan pilihan barang yang sudah dicentang.', 'Setelah promo berakhir, barang tetap dapat tampil di kategori dengan harga normal.']);
            case 'vendors':
                $archived = $context['archived'] ?? false;
                $manage = $context['canManage'] ?? false;
                $tasks = ['Mencari pengajuan' => ['Isi nomor registrasi, perusahaan, atau email; pilih status dan rentang tanggal jika diperlukan.', 'Klik Terapkan, lalu klik Lihat detail pada pengajuan yang ingin diperiksa.']];
                $tasks['Mencetak rekap'] = ['Klik Laporan rekap untuk membuka ringkasan seluruh pengajuan yang sesuai filter di tab baru.', 'Pilih status dan tanggal pengajuan dalam WIB, lalu klik Terapkan filter. Klik Cetak / Simpan PDF untuk mencetak hasilnya.'];
                $notes = ['Menyetujui pengajuan tidak otomatis menambahkan produk vendor ke website.'];
                if ($archived) {
                    $tasks['Memulihkan pengajuan'] = ['Buka Lihat detail, periksa identitas pengajuan, lalu klik Pulihkan pengajuan.', 'Kembali ke Daftar aktif untuk melanjutkan peninjauan.'];
                    $notes[] = 'Arsip hanya dapat dibuka Super Admin. Data dan dokumen tetap tersimpan, tetapi disembunyikan dari Admin Vendor dan Cek Status.';
                } elseif ($manage) {
                    $tasks['Menambah dan mengubah data'] = ['Klik Tambah pengajuan untuk data dari jalur lain, atau Edit untuk memperbarui data yang sudah ada.', 'Pengajuan yang disimpan perlu ditinjau kembali.'];
                    $tasks['Memindahkan ke Arsip'] = ['Klik Hapus, atau centang beberapa pengajuan lalu gunakan tombol hapus. Periksa konfirmasi sebelum melanjutkan.', 'Buka Arsip jika ingin memulihkan pengajuan.'];
                } else {
                    $notes[] = 'Admin Vendor dapat membaca dokumen, menyetujui, atau menolak pengajuan. Penolakan wajib disertai alasan.';
                }
                return self::guide($archived ? 'Mencari dan memulihkan pengajuan yang sudah dipindahkan ke Arsip.' : 'Memeriksa dan memproses pengajuan kerja sama vendor.', 'Keputusan yang disimpan tampil pada Cek Status milik vendor. Arsip menyembunyikan pengajuan dari Cek Status.', $tasks, $notes);
            case 'vendor-detail':
                return self::vendorDetail($context);
            case 'vendor-form':
                $editing = $context['editing'] ?? false;
                return self::guide($editing ? 'Memperbarui identitas, produk, dan dokumen pengajuan vendor.' : 'Mencatat pengajuan vendor yang diterima langsung atau melalui jalur lain.', 'Pengajuan disimpan dengan status Menunggu Review. Mengedit pengajuan membatalkan keputusan sebelumnya dan memulai peninjauan ulang.', ['Mengisi pengajuan' => ['Lengkapi Identitas perusahaan. Pastikan email vendor benar karena dipakai untuk Cek Status.', 'Isi minimal satu produk beserta harga penawaran, satuan, kapasitas pasokan, dan foto. Gunakan Tambah produk jika diperlukan.', 'Unggah KTP penanggung jawab dan dokumen pendukung yang tersedia.', 'Periksa seluruh isian, lalu klik Simpan pengajuan.'], 'Setelah menyimpan' => [$editing ? 'Buka detail pengajuan dan lakukan peninjauan ulang. Jika email vendor diganti, catat kode revisi baru yang ditampilkan dan sampaikan kepada vendor; kode lama tidak berlaku lagi.' : 'Catat nomor registrasi dan kode revisi yang ditampilkan, lalu sampaikan secara pribadi kepada vendor. Kode revisi hanya ditampilkan sekali.']], ['Foto produk: JPG, PNG, atau WebP, maksimal 3 MB. Dokumen: PDF, JPG, atau PNG, maksimal 5 MB per berkas. Total unggahan maksimal 40 MB.', 'Saat mengedit, berkas yang tidak diganti tetap dipakai. Penggantian menyimpan versi sebelumnya untuk penelusuran.', 'Jika validasi gagal, perbaiki isian dan pilih ulang unggahan baru sebelum menyimpan lagi.']);
            case 'messages':
                return self::guide('Membaca dan mengelola pesan yang dikirim pengunjung melalui Kontak Kami.', 'Pengelolaan pesan tidak mengubah konten website. Pesan hanya dapat diakses Super Admin.', ['Mencari dan membaca' => ['Cari nama, email, atau isi pesan, lalu pilih status atau tanggal bila diperlukan.', 'Klik Terapkan, lalu klik Buka pesan. Pesan baru otomatis menjadi Sudah dibaca saat dibuka.', 'Gunakan Reset untuk kembali ke seluruh pesan.'], 'Menghapus pesan' => ['Centang pesan yang ingin dihapus, gunakan tombol hapus, lalu periksa konfirmasi sebelum melanjutkan.']], ['Pesan tidak dapat ditambah atau diedit dari panel admin. Angka di menu menunjukkan jumlah pesan yang belum dibaca.', 'Pesan yang dihapus hilang permanen. Balasan dikirim dari aplikasi email, lalu status Sudah dibalas ditandai sendiri.']);
            case 'message-detail':
                $replied = $context['replied'] ?? false;
                $steps = ['Baca isi pesan dan periksa alamat pengirim.', 'Klik Balas via email. Tulis dan kirim balasan dari aplikasi email yang terbuka.'];
                $steps[] = $replied ? 'Pesan sudah ditandai dibalas. Jika tanda tersebut keliru, klik Batalkan tanda sudah dibalas.' : 'Setelah mengirim, kembali ke halaman ini lalu klik Tandai sudah dibalas. Klik Tandai belum dibaca jika ingin menangani nanti.';
                return self::guide('Membaca satu pesan dan mencatat apakah sudah ditindaklanjuti.', 'Perubahan status hanya memperbarui penandaan pesan di panel admin.', ['Membaca dan membalas' => $steps], ['Balas via email membuka aplikasi email; tombol tersebut belum mengirim balasan maupun mengubah status.', 'Jika aplikasi email tidak terbuka, salin alamat pengirim dan balas lewat layanan email Anda. Hapus pesan bersifat permanen.']);
            case 'accounts':
                return self::guide('Membuat akun tim, mengatur peran, mengganti kata sandi, dan mencabut akses admin.', 'Mengatur akses ke panel admin; tidak mengubah konten website publik.', ['Mencari dan mengedit' => ['Cari nama atau email, pilih peran atau status, lalu klik Cari. Klik Reset untuk menghapus filter.', 'Klik Edit akun, ubah data, lalu klik Simpan akun. Kosongkan kata sandi jika tidak ingin menggantinya.'], 'Membuat akun' => ['Klik Tambah admin untuk menuju formulir.', 'Isi nama, email unik, peran, kata sandi, dan konfirmasinya. Centang Akun aktif, lalu klik Buat akun admin.']], self::accountNotes());
            case 'account-form':
                $editing = $context['editing'] ?? false;
                return self::guide($editing ? 'Mengubah data, akses, atau kata sandi akun admin yang dipilih.' : 'Membuat akun baru untuk anggota tim.', 'Peran menentukan menu yang dapat dibuka. Menyimpan perubahan akun mengakhiri sesi login sebelumnya.', ['Mengisi akun' => ['Isi nama dan alamat email yang belum dipakai akun lain.', 'Pilih peran sesuai tugas dan tentukan apakah Akun aktif.', $editing ? 'Isi kata sandi baru dan konfirmasinya jika ingin mengganti. Kosongkan keduanya jika tetap memakai kata sandi lama.' : 'Isi kata sandi minimal 12 karakter, maksimal 72 byte, lalu ketik ulang di Konfirmasi kata sandi.', 'Klik Simpan akun.']], self::accountNotes());
            case 'activity':
                return self::guide('Menelusuri siapa yang melakukan tindakan dan kapan tindakan dilakukan.', 'Hanya mengelola catatan aktivitas admin; konten website tidak berubah.', ['Menelusuri aktivitas' => ['Isi nama admin atau isi aktivitas, lalu pilih rentang tanggal bila diperlukan.', 'Klik Terapkan. Baca nama admin, tindakan, dan waktu dalam WIB. Klik Reset untuk mengosongkan filter.'], 'Menghapus catatan' => ['Jika benar-benar diperlukan, centang catatan yang ingin dihapus lalu gunakan tombol hapus.', 'Periksa daftar pada halaman konfirmasi sebelum menyetujui penghapusan.']], ['Catatan dibuat otomatis dan tidak dapat ditambah atau diedit manual. Hanya Super Admin yang dapat mengaksesnya.', 'Penghapusan permanen dan ikut dicatat sebagai aktivitas baru. Pertahankan catatan yang masih diperlukan untuk penelusuran.']);
            default:
                throw new \InvalidArgumentException('Panduan halaman admin tidak ditemukan.');
        }
    }

    private static function accountNotes(): array
    {
        return ['Super Admin mengelola seluruh panel, Editor Konten mengelola konten website, dan Admin Vendor membaca serta menyetujui atau menolak pengajuan.', 'Akun tidak dapat dihapus. Hilangkan centang Akun aktif untuk mencabut akses. Sampaikan kata sandi kepada pemilik akun secara pribadi.', 'Peran dan status aktif akun sendiri tidak dapat diubah. Harus selalu ada minimal satu Super Admin aktif.'];
    }

    private static function vendorDetail(array $context): array
    {
        $application = $context['application'];
        $manage = $context['canManage'];
        $archived = $application['deleted_at'] !== null;
        $tasks = ['Memeriksa pengajuan' => ['Baca identitas perusahaan, produk, foto, dan dokumen. Gunakan Unduh untuk membaca dokumen.', 'Baca Riwayat Status untuk melihat keputusan dan catatan sebelumnya.'], 'Mencetak laporan' => ['Klik Cetak laporan untuk membuka pratinjau di tab baru.', 'Periksa isi laporan, lalu klik Cetak / Simpan PDF. Pilih printer atau Simpan sebagai PDF pada dialog browser.']];
        $notes = ['Catatan untuk vendor tampil di Cek Status. Catatan internal admin hanya terlihat oleh admin berwenang.', 'Menyetujui pengajuan tidak otomatis memasukkan produknya ke website.'];
        if ($archived && $manage) {
            $tasks['Memulihkan'] = ['Periksa identitas pengajuan, lalu klik Pulihkan pengajuan agar kembali ke daftar aktif dan dapat diakses vendor.'];
        } elseif (AdminVendorReview::transitions($application['status'], $context['admin']['role']) !== []) {
            $tasks['Menyimpan keputusan'] = ['Pilih Keputusan peninjauan yang tersedia untuk status sekarang.', 'Isi Catatan untuk vendor. Alasan wajib saat menolak' . ($manage ? ', meminta revisi, atau membuka kembali peninjauan.' : '.'), ...($manage ? ['Jika meminta revisi, pilih minimal satu Bagian yang perlu direvisi. Untuk foto produk, pilih Produk / layanan dan foto produk.'] : []), 'Isi catatan internal jika diperlukan, periksa kembali, lalu klik Simpan status.'];
        } else {
            $notes[] = $application['status'] === 'needs_revision' ? 'Pengajuan menunggu vendor mengirim perbaikan. Lihat bagian yang diminta pada Riwayat Status.' : 'Pilihan keputusan mengikuti status pengajuan dan hak akses Anda. Lihat keputusan yang sudah tersimpan pada Riwayat Status.';
        }
        if ($manage && ! $archived) {
            $tasks['Mengelola data'] = ['Edit data pengajuan memulai peninjauan ulang. Hapus pengajuan memindahkan data ke Arsip dan dapat dipulihkan.', 'Jika vendor kehilangan kode revisi, pastikan identitas penanggung jawab, buka Vendor kehilangan kode revisi?, lalu klik Buat kode revisi baru. Kode lama langsung tidak berlaku.'];
        }
        return self::guide('Memeriksa satu pengajuan vendor beserta dokumen dan riwayat peninjauannya.', $archived ? 'Pengajuan dalam Arsip disembunyikan dari Admin Vendor dan Cek Status sampai dipulihkan.' : 'Keputusan yang disimpan dapat dibaca vendor di Cek Status menggunakan nomor registrasi dan email.', $tasks, $notes);
    }

    public static function deletion(string $kind, string $submitLabel, ?string $resource = null): array
    {
        $impact = match ($kind) {
            'applications' => 'Pengajuan dipindahkan ke Arsip. Dokumen dan riwayat tetap tersimpan; Super Admin dapat memulihkannya.',
            'activities' => 'Catatan terpilih dihapus permanen. Tindakan penghapusan ikut dicatat sebagai aktivitas baru.',
            'messages' => 'Pesan terpilih dihapus permanen dan tidak dapat dikembalikan.',
            default => match ($resource) {
                'produk-promo' => 'Barang dikeluarkan dari promo, tetapi tetap ada di daftar Produk.',
                'promo' => 'Promo dan keikutsertaan barang dihapus permanen. Barang tetap ada di Produk. Tombol carousel yang memakai promo ini beralih ke daftar promo.',
                default => 'Konten terpilih dihapus permanen dari panel dan tidak lagi ditampilkan di website.',
            },
        };
        $notes = $kind === 'applications'
            ? ['Pengajuan dalam Arsip tidak dapat dibaca Admin Vendor atau diakses vendor melalui Cek Status.']
            : ['Pastikan data tidak diperlukan lagi sebelum melanjutkan.'];
        if ($kind === 'items') {
            $notes[] = 'Jika hanya ingin menyembunyikan konten sementara, klik Batal, lalu nonaktifkan data melalui Edit. Hapus massal dibatalkan seluruhnya jika ada data yang tidak boleh dihapus.';
        }
        return self::guide('Memeriksa kembali data sebelum mengonfirmasi tindakan.', $impact, ['Konfirmasi tindakan' => ['Periksa nama dan rincian seluruh data yang tercantum di bawah.', 'Baca dampak tindakan dan peringatan yang ditampilkan.', 'Klik ' . $submitLabel . ' jika sudah benar, atau Batal untuk kembali tanpa menghapus.']], $notes);
    }

    public static function field(string $resource, string $field): ?string
    {
        $specific = [
            'homepage' => ['title' => 'Judul singkat, maksimal 180 karakter. Contoh: Belanja Harian Jadi Lebih Mudah.', 'body' => 'Opsional. Tulis satu atau dua kalimat untuk menjelaskan bagian ini.', 'section_key' => 'Pilih tempat tampil konten. Keunggulan perusahaan dipakai di Beranda dan Tentang Kami.', 'cta_label' => 'Opsional. Contoh: Lihat promo. Isi bersama Tujuan tombol.', 'cta2_label' => 'Opsional. Contoh: Ajukan Produk. Isi bersama Tujuan tombol kedua.'],
            'kategori' => ['name' => 'Wajib, maksimal 100 karakter. Contoh: Perawatan Rumah.'],
            'produk' => ['name' => 'Wajib, maksimal 180 karakter. Contoh: Keripik Singkong Asin.', 'category_id' => 'Pilih kategori produk. Kategori harus aktif agar barang tampil di website.', 'description' => 'Opsional. Jelaskan isi, rasa, atau kegunaan produk dalam satu atau dua kalimat.', 'is_featured' => 'Memasukkan barang ke Produk Terbaru di Beranda. Maksimal 8 produk unggulan aktif dari kategori aktif ditampilkan sesuai urutan.'],
            'promo' => ['title' => 'Wajib, maksimal 180 karakter. Contoh: Promo Gajian Akhir Bulan.', 'starts_at' => 'Wajib. Tanggal dan jam mulai mengikuti zona yang tercantum pada formulir.', 'ends_at' => 'Wajib. Waktu berakhir harus setelah waktu mulai; promo berhenti tampil setelah jadwal berakhir.'],
            'tentang' => ['display_name' => 'Wajib, maksimal 120 karakter. Nama ini juga dipakai di navigasi, footer, dan judul Tentang Kami.', 'description' => 'Opsional. Gunakan satu baris kosong untuk memulai paragraf baru.', 'history' => 'Opsional. Tulis sejarah perusahaan sesuai informasi yang benar.', 'vision' => 'Opsional. Tuliskan tujuan jangka panjang perusahaan.', 'mission' => 'Opsional. Awali setiap baris dengan - dan spasi untuk membuat daftar bertitik.', 'values_text' => 'Opsional. Awali baris dengan 1., 2., dan seterusnya untuk membuat daftar bernomor.', 'contact_phone' => 'Opsional, 6–25 karakter. Contoh: 0812-0000-0010. Dipakai pada kontak dan tombol WhatsApp.', 'contact_email' => 'Opsional. Gunakan alamat email kontak yang aktif, misalnya halo@contoh.com.'],
            'cabang' => ['name' => 'Wajib, maksimal 180 karakter. Contoh: Jember Mart Pusat.', 'contact_phone' => 'Opsional, 6–25 karakter: angka, spasi, +, tanda -, atau kurung.'],
            'layanan' => ['title' => 'Wajib, maksimal 180 karakter. Contoh: Belanja Lewat WhatsApp.', 'description' => 'Wajib. Jelaskan layanan dan cara menggunakannya. Deskripsi panjang dapat dibuka melalui Baca deskripsi lengkap.', 'icon_name' => 'Opsional. Ikon ditampilkan jika tidak ada gambar layanan.'],
            'pengaturan-carousel' => ['autoplay' => 'Centang untuk memindahkan slide otomatis. Pengunjung tetap dapat memilih slide secara manual.', 'interval_seconds' => 'Isi 3–15 detik. Digunakan jika durasi khusus pada slide dikosongkan.'],
        ];
        if (isset($specific[$resource][$field])) {
            return $specific[$resource][$field];
        }
        if ($field === 'is_active') {
            return match ($resource) {
                'kategori' => 'Jika tidak dicentang, kategori dan produk di dalamnya disembunyikan dari website.',
                'promo' => 'Promo tampil jika dicentang dan tanggal sekarang berada dalam jadwalnya.',
                'produk-promo' => 'Barang ikut promo selama promonya berjalan serta produk dan kategorinya aktif.',
                'homepage' => 'Jika dinonaktifkan, bagian disembunyikan atau memakai teks bawaan sesuai jenis banner.',
                default => 'Centang agar data tampil di website. Hilangkan centang untuk menyembunyikan tanpa menghapus.',
            };
        }
        return null;
    }

    public static function vendorField(string $group, string $field): ?string
    {
        $hints = [
            'company' => [
                'business_type' => 'Jenis usaha utama, misalnya Makanan atau Perawatan Rumah.',
                'legal_form' => 'Bentuk usaha yang sebenarnya, misalnya CV, PT, atau usaha perorangan.',
                'nib' => 'Opsional. Isi 13 angka NIB; kosongkan jika belum ada.',
                'npwp' => 'Opsional. Isi 15 atau 16 angka NPWP; kosongkan jika belum ada.',
                'address' => 'Alamat usaha yang sebenarnya, termasuk jalan dan nomor bangunan.',
                'postal_code' => 'Isi kode pos lokasi usaha dengan 5 angka.',
                'contact_name' => 'Nama orang yang bertanggung jawab dan dapat dihubungi untuk pengajuan ini.',
                'email' => 'Gunakan email aktif milik vendor. Email ini dipakai bersama nomor registrasi untuk membuka Cek Status.',
            ],
            'product' => [
                'category_id' => 'Pilih kategori aktif yang sesuai. Daftar kategori dikelola melalui Kelola Homepage, tab Kategori Produk.',
                'description' => 'Jelaskan isi, kegunaan, atau keunggulan produk, maksimal 3000 karakter.',
                'offer_price' => 'Harga yang ditawarkan vendor kepada Jember Mart. Contoh: 12.500. Ini bukan harga promo di website.',
                'unit' => 'Satuan harga penawaran, misalnya pak, botol, atau liter.',
                'supply_capacity' => 'Sertakan jumlah dan periode pasokan, misalnya 100 pak per bulan.',
                'additional_info' => 'Opsional. Tambahkan informasi penting, misalnya masa simpan atau cara penyimpanan.',
            ],
        ];

        return $hints[$group][$field] ?? null;
    }
}
