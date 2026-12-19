<?= $this->extend('Layouts/vendor') ?>
<?= $this->section('vendor_content') ?>
<?php use Config\VendorPortal; ?>
<header class="vendor-heading">
    <a class="text-link vendor-status-back" href="<?= esc(url_to('vendor.status'), 'attr') ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali ke status</a>
    <h1>Perbaiki Pengajuan</h1>
    <p class="hero-lead"><?= esc($application['registration_number']) ?> · <?= esc($application['company_name']) ?></p>
</header>

<div class="vendor-revision-callout vendor-revision-intro">
    <div>
        <h2 class="vendor-section-title">Perbaikan yang Diminta</h2>
        <?php if (($note ?? '') !== ''): ?><p class="preserve-lines"><?= esc($note) ?></p><?php endif ?>
        <?php require APPPATH . 'Views/Vendor/Components/revision_targets.php'; ?>
    </div>
</div>

<?php if ($errors !== []): ?>
    <p class="vendor-alert" role="alert"><?= esc($errors['submit'] ?? $errors['products'] ?? $errors['code'] ?? 'Periksa bagian yang ditandai sebelum mengirim revisi.') ?></p>
<?php endif ?>

<?php if ($draft === null): ?>
    <form class="vendor-panel vendor-revision-code" action="<?= esc(url_to('vendor.revision'), 'attr') ?>" method="post" data-vendor-form>
        <?= csrf_field() ?>
        <div class="vendor-field">
            <label class="form-label" for="revision-code-input">Kode revisi</label>
            <input class="form-control" id="revision-code-input" name="revision_code" type="password" minlength="32" maxlength="32" autocomplete="off" aria-describedby="revision-code-help" required>
            <p class="vendor-hint" id="revision-code-help">Gunakan kode yang diberikan pada halaman konfirmasi pengajuan.</p>
        </div>
        <button class="btn jm-btn jm-btn-primary" type="submit">Buka formulir revisi</button>
    </form>
<?php else: ?>
    <form class="vendor-panel vendor-form" action="<?= esc(url_to('vendor.revision.submit'), 'attr') ?>" method="post" enctype="multipart/form-data" data-vendor-form>
        <?= csrf_field() ?>
        <input type="hidden" name="draft_id" value="<?= esc($draft['id'], 'attr') ?>">
        <?php $editingRevision = true; $fileRoute = 'vendor.revision.file'; ?>
        <?php if ($scope['company']): ?>
            <?php $lockCompanyEmail = true; require APPPATH . 'Views/Vendor/Components/identity.php'; ?>
        <?php endif ?>
        <?php if ($scope['products']): ?>
            <?php require APPPATH . 'Views/Vendor/Components/products.php'; ?>
        <?php endif ?>
        <?php if ($scope['documents'] !== []): ?>
            <fieldset class="vendor-group">
                <legend>Dokumen Pengganti</legend>
                <div class="vendor-form-grid">
                    <?php foreach ($scope['documents'] as $type): ?>
                        <?php
                        $label = VendorPortal::DOCUMENTS[$type]['label'];
                        $inputId = 'revision-' . $type;
                        $inputName = "documents[{$type}]";
                        $file = $draft['documents'][$type] ?? null;
                        $error = $errors["documents.{$type}"] ?? null;
                        $existingName = $draft['existing_documents'][$type]['original_name'] ?? null;
                        $required = true;
                        $photoOnly = false;
                        $maxBytes = $portal->maxDocumentBytes;
                        require APPPATH . 'Views/Vendor/Components/file_input.php';
                        ?>
                    <?php endforeach ?>
                </div>
            </fieldset>
        <?php endif ?>
        <div class="vendor-actions"><button class="btn jm-btn jm-btn-primary" type="submit">Kirim revisi <i class="bi bi-check2" aria-hidden="true"></i></button></div>
        <p class="vendor-progress" role="status" hidden data-vendor-progress>Memproses revisi…</p>
    </form>
<?php endif ?>
<?php require APPPATH . 'Views/Vendor/Components/forget.php'; ?>
<?= $this->endSection() ?>
