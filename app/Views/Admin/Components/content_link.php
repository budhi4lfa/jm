<?php $hasLinkError = isset($errors['slug']); ?>
<div class="admin-field admin-span">
    <details class="admin-optional"<?= $hasLinkError ? ' open' : '' ?>>
        <summary>Alamat tautan <span class="admin-muted" data-link-summary><?= esc($row['slug'] ?? '') ?: 'Dibuat otomatis' ?></span></summary>
        <div class="admin-optional-body" data-link-editor data-name-field="<?= esc($definition['name'], 'attr') ?>">
            <p class="admin-muted">Tidak perlu diisi. Sistem membuat alamat dari judul atau nama dan menambahkan angka jika alamat yang sama sudah dipakai. Alamat lama tetap dipertahankan saat judul atau nama diedit.</p>
            <label for="slug">Nama dalam tautan (opsional)</label>
            <input class="form-control" type="text" id="slug" name="slug" value="<?= esc($row['slug'] ?? '', 'attr') ?>" maxlength="<?= $resource === 'kategori' ? 120 : 180 ?>" placeholder="Dibuat otomatis saat disimpan" aria-describedby="link-help"<?= $hasLinkError ? ' aria-invalid="true"' : '' ?> data-content-slug>
            <small class="admin-muted" id="link-help">Jika ingin mengatur sendiri, gunakan huruf kecil, angka, dan tanda hubung, misalnya promo-akhir-tahun. Tidak perlu menulis nama website atau https://.</small>
            <?php if (isset($row['id'])): ?><p class="admin-muted">Mengubah alamat yang sudah dipakai dapat membuat tautan lama tidak berlaku.</p><?php endif ?>
            <?php if ($hasLinkError): ?><p class="admin-error" role="alert"><?= esc($errors['slug']) ?></p><?php endif ?>
        </div>
    </details>
</div>
