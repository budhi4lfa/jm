<?php
$available = $file !== null;
$existingName ??= null;
$requiresFile = $required && ! ($photoOnly && $existingName !== null);
$needsUpload = $requiresFile && ! $available;
$fileHelp = $inputId . '-help' . ($error !== null ? ' ' . $inputId . '-error' : '');
$maximumMiB = round($maxBytes / (1024 * 1024), 2);
?>
<div class="vendor-field vendor-file" data-vendor-file>
    <label class="form-label" for="<?= esc($inputId, 'attr') ?>"><?= esc($label) ?><?php if ($requiresFile): ?><span class="vendor-required" aria-hidden="true"> *</span><?php else: ?><span class="vendor-optional">Opsional</span><?php endif ?></label>
    <div class="vendor-file-area">
        <input class="form-control" id="<?= esc($inputId, 'attr') ?>" type="file" name="<?= esc($inputName, 'attr') ?>" accept="<?= $photoOnly ? '.jpg,.jpeg,.png,.webp' : '.pdf,.jpg,.jpeg,.png' ?>" aria-describedby="<?= esc($fileHelp, 'attr') ?>" data-file-max="<?= $maxBytes ?>"<?= $needsUpload ? ' required' : '' ?><?= $error !== null ? ' aria-invalid="true"' : '' ?>>
        <p class="vendor-hint" id="<?= esc($inputId . '-help', 'attr') ?>"><?= $photoOnly ? 'JPG, PNG, atau WebP' : 'PDF, JPG, atau PNG' ?>. Maksimal <?= esc((string) $maximumMiB) ?> MiB.</p>
        <p class="vendor-hint" data-file-name role="status" hidden></p>
        <img class="vendor-file-preview" data-file-preview alt="Pratinjau berkas yang dipilih" hidden>
    </div>
    <?php if ($existingName !== null): ?><p class="vendor-hint vendor-existing-file">Berkas sebelumnya <?= esc($existingName) ?></p><?php endif ?>
    <?php if ($available): ?>
        <div class="vendor-saved-file">
            <a class="text-link" href="<?= esc(url_to($fileRoute ?? 'vendor.file', $file['token']), 'attr') ?>" target="_blank" rel="noopener noreferrer"><i class="bi bi-paperclip" aria-hidden="true"></i> <?= esc($file['original_name']) ?></a>
            <?php if (isset($removeDocumentType)): ?><button type="submit" class="vendor-text-button" name="remove_document" value="<?= esc($removeDocumentType, 'attr') ?>" formnovalidate>Hapus</button><?php endif ?>
        </div>
    <?php endif ?>
    <?php if ($error !== null): ?><p class="vendor-error" id="<?= esc($inputId . '-error', 'attr') ?>"><?= esc($error) ?></p><?php endif ?>
</div>
