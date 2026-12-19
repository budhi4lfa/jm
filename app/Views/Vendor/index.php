<?= $this->extend('Layouts/vendor') ?>
<?= $this->section('vendor_content') ?>
<header class="vendor-heading vendor-landing-heading">
    <h1>Pengajuan Vendor</h1>
    <p class="hero-lead">Ajukan produk atau layanan untuk kerja sama dengan <?= esc($profile['display_name'] ?? 'Jember Mart') ?>.</p>
</header>

<?php if ($notice = session()->getFlashdata('vendor_notice')): ?>
    <p class="vendor-notice" role="status"><?= esc($notice) ?></p>
<?php endif ?>

<div class="vendor-intro-grid">
    <section aria-labelledby="alur-heading">
        <h2 id="alur-heading" class="vendor-section-title">Alur Pengajuan</h2>
        <ol class="vendor-intro-steps">
            <li><div><h3>Identitas perusahaan</h3><p>Isi informasi usaha dan kontak penanggung jawab.</p></div></li>
            <li><div><h3>Informasi produk</h3><p>Masukkan penawaran, harga, kapasitas pasokan, dan foto.</p></div></li>
            <li><div><h3>Dokumen persyaratan</h3><p>Unggah KTP penanggung jawab serta dokumen usaha yang tersedia.</p></div></li>
            <li><div><h3>Review dan kirim</h3><p>Periksa data dan simpan nomor registrasi setelah pengajuan dikirim.</p></div></li>
        </ol>
    </section>
    <section class="vendor-panel vendor-start-panel" aria-labelledby="mulai-heading">
        <h2 id="mulai-heading" class="vendor-section-title"><?= $hasDraft ? 'Draf Pengajuan' : 'Siapkan Dokumen' ?></h2>
        <?php if ($hasDraft): ?>
            <p>Anda dapat melanjutkan pengisian dari tahap yang terakhir dibuka.</p>
        <?php else: ?>
            <ul class="vendor-check-list">
                <li>KTP penanggung jawab</li>
                <li>Satu foto untuk setiap penawaran</li>
                <li>NIB, NPWP, profil perusahaan, dan sertifikat jika tersedia</li>
            </ul>
        <?php endif ?>
        <p class="vendor-hint">Draf tersimpan di peramban ini dan terhapus setelah <?= (int) ($portal->draftLifetime / 3600) ?> jam tanpa aktivitas, atau paling lama <?= (int) ($portal->draftMaxLifetime / 3600) ?> jam sejak dimulai.</p>
        <form action="<?= esc(url_to('vendor.start'), 'attr') ?>" method="post" data-vendor-form>
            <?= csrf_field() ?>
            <div class="vendor-extra-field" aria-hidden="true"><label>Kosongkan kolom ini <input type="text" name="situs_tambahan" value="" tabindex="-1" autocomplete="off"></label></div>
            <button class="btn jm-btn jm-btn-primary" type="submit"><?= $hasDraft ? 'Lanjutkan draf' : 'Mulai pengajuan' ?> <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
        </form>
        <?php if ($hasReceipt): ?><a class="text-link" href="<?= esc(url_to('vendor.success'), 'attr') ?>">Lihat pengajuan terakhir</a><?php endif ?>
        <?php if ($hasDraft || $hasReceipt) { require APPPATH . 'Views/Vendor/Components/forget.php'; } ?>
    </section>
</div>
<?= $this->endSection() ?>
