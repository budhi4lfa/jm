<?php use Config\VendorPortal; ?>
<fieldset class="vendor-group">
    <legend>Dokumen Usaha</legend>
    <p class="vendor-hint vendor-section-description">Berkas tersimpan privat. Total ukuran seluruh berkas pengajuan maksimal <?= esc((string) round($portal->maxTotalBytes / (1024 * 1024), 2)) ?> MiB.</p>
    <div class="vendor-form-grid">
        <?php foreach (VendorPortal::DOCUMENTS as $type => $requirement): ?>
            <?php
            $label = $requirement['label'];
            $inputId = 'document-' . $type;
            $inputName = "documents[{$type}]";
            $file = $draft['documents'][$type] ?? null;
            $error = $errors["documents.{$type}"] ?? null;
            $required = $requirement['required'];
            $photoOnly = false;
            $maxBytes = $portal->maxDocumentBytes;
            $removeDocumentType = $type;
            require APPPATH . 'Views/Vendor/Components/file_input.php';
            ?>
        <?php endforeach ?>
    </div>
</fieldset>
<section class="vendor-group" aria-labelledby="vendor-document-photo">
    <h2 id="vendor-document-photo" class="vendor-section-title">Foto Produk</h2>
    <ul class="vendor-document-list">
        <?php foreach ($draft['products'] as $product): ?>
            <?php if (! empty($product['photo'])): ?>
                <li><span><?= esc($product['name']) ?></span><a class="text-link" href="<?= esc(url_to('vendor.file', $product['photo']['token']), 'attr') ?>" target="_blank" rel="noopener noreferrer"><?= esc($product['photo']['original_name']) ?></a></li>
            <?php endif ?>
        <?php endforeach ?>
    </ul>
</section>
