<?= $this->extend('Layouts/vendor') ?>
<?= $this->section('vendor_content') ?>
<section class="vendor-panel vendor-success" aria-labelledby="vendor-success-title">
    <div class="vendor-success-banner" aria-hidden="true"><span class="vendor-success-icon">✓</span></div>
    <div class="vendor-success-content">
        <h1 id="vendor-success-title">Terima Kasih!</h1>
        <p>Pengajuan berhasil dikirim. Administrator akan meninjau data dan dokumen Anda.</p>

        <dl class="vendor-receipt">
            <div>
                <dt>Nomor registrasi</dt>
                <dd><code id="registration-number"><?= esc($receipt['registration_number']) ?></code><button type="button" class="vendor-text-button" data-copy-id="registration-number" hidden>Salin nomor</button></dd>
            </div>
            <div>
                <dt>Kode revisi</dt>
                <dd><code id="revision-code"><?= esc($receipt['revision_code']) ?></code><button type="button" class="vendor-text-button" data-copy-id="revision-code" hidden>Salin kode</button></dd>
            </div>
        </dl>
        <p class="vendor-hint">Simpan nomor registrasi dan kode revisi. Kode revisi diperlukan jika Anda diminta memperbaiki pengajuan.</p>
        <p class="vendor-copy-status" data-copy-status role="status" hidden></p>
        <div class="vendor-receipt-actions">
            <a class="btn jm-btn jm-btn-primary" href="<?= esc(url_to('vendor.status'), 'attr') ?>">Cek status pengajuan</a>
            <a class="btn jm-btn jm-btn-secondary" href="<?= esc(url_to('public.home'), 'attr') ?>">Kembali ke beranda</a>
        </div>
        <?php require APPPATH . 'Views/Vendor/Components/forget.php'; ?>
    </div>
</section>
<?= $this->endSection() ?>
