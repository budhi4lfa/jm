<?php
use App\Services\VendorForm;
use Config\VendorPortal;

$categoryNames = array_column($categories, 'name', 'id');
?>
<section class="vendor-group" aria-labelledby="review-company">
    <div class="vendor-section-heading">
        <h2 class="vendor-section-title" id="review-company">Identitas Perusahaan</h2>
        <a class="text-link" href="<?= esc(url_to('vendor.step', 1), 'attr') ?>">Ubah identitas</a>
    </div>
    <dl class="vendor-review-grid">
        <?php foreach (VendorForm::COMPANY_FIELDS as $name => [$label]): ?>
            <div><dt><?= esc($label) ?></dt><dd class="preserve-lines"><?= esc($draft['company'][$name] !== '' ? $draft['company'][$name] : '—') ?></dd></div>
        <?php endforeach ?>
    </dl>
</section>

<section class="vendor-group" aria-labelledby="review-products">
    <div class="vendor-section-heading">
        <h2 class="vendor-section-title" id="review-products">Produk dan Layanan</h2>
        <a class="text-link" href="<?= esc(url_to('vendor.step', 2), 'attr') ?>">Ubah produk</a>
    </div>
    <?php foreach ($draft['products'] as $product): ?>
        <div class="vendor-review-product">
            <h3><?= esc($product['name']) ?></h3>
            <dl class="vendor-review-grid">
                <?php foreach (VendorForm::PRODUCT_FIELDS as $name => [$label]): ?>
                    <?php if ($name === 'name') { continue; } ?>
                    <?php $value = $name === 'category_id' ? ($categoryNames[$product[$name]] ?? 'Kategori tidak aktif') : $product[$name]; ?>
                    <div><dt><?= esc($label) ?></dt><dd class="preserve-lines"><?= esc($value !== '' ? $value : '—') ?></dd></div>
                <?php endforeach ?>
                <div><dt>Foto</dt><dd><a class="text-link" href="<?= esc(url_to('vendor.file', $product['photo']['token']), 'attr') ?>" target="_blank" rel="noopener noreferrer"><?= esc($product['photo']['original_name']) ?></a></dd></div>
            </dl>
        </div>
    <?php endforeach ?>
</section>

<section class="vendor-group" aria-labelledby="review-documents">
    <div class="vendor-section-heading">
        <h2 class="vendor-section-title" id="review-documents">Dokumen Persyaratan</h2>
        <a class="text-link" href="<?= esc(url_to('vendor.step', 3), 'attr') ?>">Ubah dokumen</a>
    </div>
    <ul class="vendor-document-list">
        <?php foreach ($draft['documents'] as $type => $file): ?>
            <li><span><?= esc(VendorPortal::DOCUMENTS[$type]['label']) ?></span><a class="text-link" href="<?= esc(url_to('vendor.file', $file['token']), 'attr') ?>" target="_blank" rel="noopener noreferrer"><?= esc($file['original_name']) ?></a></li>
        <?php endforeach ?>
    </ul>
</section>

<div class="vendor-consent">
    <label><input class="form-check-input" type="checkbox" name="consent" value="1" required<?= isset($errors['consent']) ? ' aria-invalid="true" aria-describedby="consent-error"' : '' ?>> <span>Saya menyatakan bahwa data dan dokumen dalam pengajuan ini benar dan dapat digunakan untuk peninjauan oleh Jember Mart.</span></label>
    <p class="vendor-hint">Penggunaan data dan dokumen dijelaskan dalam <a class="text-link" href="<?= esc(url_to('public.privacy'), 'attr') ?>" target="_blank" rel="noopener">Kebijakan Privasi</a>.</p>
    <?php if (isset($errors['consent'])): ?><p id="consent-error" class="vendor-error"><?= esc($errors['consent']) ?></p><?php endif ?>
</div>
