<?php
use App\Services\VendorForm;
use Config\VendorPortal;

$guideStep = $guideStep ?? 1;
$guideSteps = [1 => 'Identitas Perusahaan', 2 => 'Produk atau Layanan', 3 => 'Dokumen Persyaratan', 4 => 'Review dan Kirim'];
$guideLabels = [1 => 'Identitas', 2 => 'Produk', 3 => 'Dokumen', 4 => 'Review'];
$guideLink = static fn (int $number): string => url_to('public.services') . '?tahap=' . $number . '#form-pengajuan';
?>
<div class="vendor-guide-preview" data-vendor-guide data-guide-current="<?= $guideStep ?>">
    <header class="vendor-heading">
        <p class="vendor-step-caption" data-guide-caption aria-live="polite" aria-atomic="true">Tahap <?= $guideStep ?> dari 4 · Pratinjau</p>
        <h3 data-guide-title><?= esc($guideSteps[$guideStep]) ?></h3>
        <p class="vendor-hint" id="vendor-guide-note">Ini contoh tampilan formulir. Kolom tidak dapat diisi dan tidak ada data yang disimpan. Pilih tahap untuk melihat informasi yang perlu disiapkan.</p>
    </header>
    <ol class="vendor-stepper guide-stepper" aria-label="Lihat tahapan formulir pengajuan">
        <?php foreach ($guideLabels as $number => $label): ?>
            <li<?= $number === $guideStep ? ' aria-current="step"' : '' ?>>
                <a href="<?= esc($guideLink($number), 'attr') ?>" data-guide-step="<?= $number ?>" aria-controls="guide-panel-<?= $number ?>"<?= $number === $guideStep ? ' aria-current="step"' : '' ?>><span class="vendor-step-number" aria-hidden="true"><?= $number ?></span><span><?= esc($label) ?></span></a>
            </li>
        <?php endforeach ?>
    </ol>
    <?php foreach ([1, 2, 3, 4] as $previewStep):
        $guideFields = match ($previewStep) { 1 => VendorForm::COMPANY_FIELDS, 2 => VendorForm::PRODUCT_FIELDS, default => [] };
    ?>
    <div class="vendor-panel guide-form-preview" id="guide-panel-<?= $previewStep ?>" data-guide-panel="<?= $previewStep ?>" data-guide-panel-title="<?= esc($guideSteps[$previewStep], 'attr') ?>" aria-label="<?= esc($guideSteps[$previewStep], 'attr') ?>" aria-describedby="vendor-guide-note"<?= $previewStep !== $guideStep ? ' hidden' : '' ?>>
        <?php if ($previewStep <= 2): ?>
            <fieldset class="vendor-group" disabled>
                <legend><?= $previewStep === 1 ? 'Identitas perusahaan dan penanggung jawab' : 'Informasi setiap produk atau layanan' ?></legend>
                <div class="vendor-form-grid">
                    <?php foreach ($guideFields as $field => $definition):
                        $label = $definition[0]; $required = $definition[2] ?? true; $type = $definition[3] ?? 'text';
                        $inputId = 'guide-' . $previewStep . '-' . $field;
                    ?>
                        <div class="vendor-field<?= $type === 'textarea' ? ' vendor-field-wide' : '' ?>">
                            <label class="form-label" for="<?= esc($inputId, 'attr') ?>"><?= esc($label) ?><?= $required ? ' <span class="vendor-required">*</span>' : ' <span class="vendor-optional">Opsional</span>' ?></label>
                            <?php if ($type === 'textarea'): ?><textarea class="form-control" id="<?= esc($inputId, 'attr') ?>" rows="3" disabled></textarea>
                            <?php elseif ($type === 'category'): ?><select class="form-select" id="<?= esc($inputId, 'attr') ?>" disabled><option>Pilih kategori produk</option></select>
                            <?php else: ?><input class="form-control" type="text" id="<?= esc($inputId, 'attr') ?>" disabled><?php endif ?>
                        </div>
                    <?php endforeach ?>
                    <?php if ($previewStep === 2): ?><div class="vendor-field vendor-field-wide"><label class="form-label" for="guide-product-photo">Foto produk atau layanan <span class="vendor-required">*</span></label><input class="form-control" id="guide-product-photo" type="file" disabled><p class="vendor-hint">Siapkan foto untuk setiap produk. Pada formulir pengajuan, Anda dapat menambahkan beberapa produk.</p></div><?php endif ?>
                </div>
            </fieldset>
        <?php elseif ($previewStep === 3): ?>
            <fieldset class="vendor-group" disabled>
                <legend>Dokumen yang perlu disiapkan</legend>
                <div class="vendor-form-grid">
                    <?php foreach (VendorPortal::DOCUMENTS as $type => $document): ?>
                        <div class="vendor-field"><label class="form-label" for="guide-document-<?= esc($type, 'attr') ?>"><?= esc($document['label']) ?><?= $document['required'] ? ' <span class="vendor-required">*</span>' : ' <span class="vendor-optional">Opsional</span>' ?></label><input class="form-control" id="guide-document-<?= esc($type, 'attr') ?>" type="file" disabled></div>
                    <?php endforeach ?>
                </div>
            </fieldset>
        <?php else: ?>
            <h4 class="vendor-section-title">Periksa ringkasan pengajuan</h4>
            <ul class="guide-review-list"><li>Identitas perusahaan dan kontak penanggung jawab.</li><li>Daftar produk atau layanan, harga, kapasitas pasokan, dan foto.</li><li>Dokumen persyaratan yang telah dilampirkan.</li></ul>
            <fieldset class="vendor-group" disabled><label class="guide-consent"><input type="checkbox" disabled> Pernyataan bahwa data pengajuan sudah benar.</label><button class="btn jm-btn jm-btn-primary" type="button" disabled>Kirim pengajuan (contoh)</button></fieldset>
            <p class="vendor-hint">Setelah pengajuan sebenarnya berhasil dikirim, Anda mendapatkan nomor registrasi untuk Cek Status.</p>
        <?php endif ?>
    </div>
    <?php endforeach ?>
    <nav class="button-row guide-stage-navigation" aria-label="Navigasi pratinjau formulir">
        <a class="btn jm-btn jm-btn-secondary" href="<?= esc($guideLink(max(1, $guideStep - 1)), 'attr') ?>" data-guide-step="<?= max(1, $guideStep - 1) ?>" data-guide-previous<?= $guideStep === 1 ? ' hidden' : '' ?>>Tahap sebelumnya</a>
        <a class="btn jm-btn jm-btn-secondary" href="<?= esc($guideLink(min(4, $guideStep + 1)), 'attr') ?>" data-guide-step="<?= min(4, $guideStep + 1) ?>" data-guide-next<?= $guideStep === 4 ? ' hidden' : '' ?>>Tahap berikutnya</a>
    </nav>
    <div class="guide-start"><p>Siap mengajukan produk? Buka formulir pengajuan yang sebenarnya.</p><a class="btn jm-btn jm-btn-primary" href="<?= esc(url_to('public.vendor'), 'attr') ?>">Ajukan Produk <i class="bi bi-arrow-right" aria-hidden="true"></i></a></div>
</div>
