<?= $this->extend('Layouts/public') ?>
<?= $this->section('content') ?>
<?php
$company = $profile['display_name'] ?? 'Jember Mart';
$email = jm_contact_email($profile['contact_email'] ?? null);
$hours = (int) ($portal->draftLifetime / 3600);
?>
<article class="jm-section" aria-labelledby="privacy-title">
    <div class="jm-container detail-container privacy-copy">
        <header class="detail-heading">
            <h1 id="privacy-title">Kebijakan Privasi</h1>
            <p class="hero-lead">Halaman ini menjelaskan data yang diterima website <?= esc($company) ?> dan cara data itu digunakan.</p>
        </header>
        <h2>Data yang kami terima</h2>
        <p>Data berikut diterima saat Anda mengisi dan mengirim pengajuan vendor:</p>
        <ul>
            <li>Identitas usaha: nama, jenis usaha, alamat, serta NIB dan NPWP jika diisi.</li>
            <li>Kontak penanggung jawab: nama, jabatan, nomor telepon, dan email.</li>
            <li>Informasi dan foto produk atau layanan yang ditawarkan.</li>
            <li>Dokumen: KTP penanggung jawab dan dokumen usaha lain yang Anda unggah.</li>
        </ul>
        <p>Saat Anda mengirim formulir kontak di halaman Tentang Kami, website menyimpan nama, email, dan isi pesan Anda. Data ini digunakan untuk menanggapi pesan Anda dan hanya dapat dibuka oleh Super Admin.</p>
        <h2>Penggunaan data</h2>
        <p>Data pengajuan digunakan untuk meninjau kerja sama, menghubungi penanggung jawab, menampilkan status pengajuan, dan menyimpan riwayat keputusan.</p>
        <h2>Siapa yang dapat melihat</h2>
        <p>Data dan dokumen pengajuan hanya dapat dibuka oleh admin yang diberi hak meninjau vendor. Akses admin ke dokumen dicatat. Dokumen tidak ditampilkan di halaman publik.</p>
        <h2>Penyimpanan</h2>
        <ul>
            <li>Draf yang belum dikirim tidak dapat dibuka lagi setelah <?= $hours ?> jam tanpa aktivitas. Berkasnya kemudian dibersihkan secara berkala.</li>
            <li>Pengajuan yang sudah dikirim tetap disimpan sebagai riwayat peninjauan, termasuk versi dokumen yang diganti saat revisi.</li>
        </ul>
        <h2>Cookie dan layanan pihak ketiga</h2>
        <p>Website memakai cookie sesi untuk menjaga formulir dan akses Cek Status. Tampilan website memuat berkas dari jsDelivr, dan peta lokasi dimuat dari Google Maps. Layanan tersebut dapat menerima alamat IP Anda saat halaman dibuka.</p>
        <h2>Perbaikan atau penghapusan data</h2>
        <p>Untuk menanyakan, memperbaiki, atau meminta penghapusan data pengajuan, hubungi kami
            <?php if ($email !== null): ?>melalui <a class="text-link" href="<?= esc(jm_mailto_url($email), 'attr') ?>"><?= esc($email) ?></a><?php else: ?>melalui <a class="text-link" href="<?= esc(url_to('public.about') . '#kontak', 'attr') ?>">halaman kontak</a><?php endif ?>
            dan sertakan nomor registrasi Anda.</p>
    </div>
</article>
<?= $this->endSection() ?>
