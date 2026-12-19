<?php use App\Services\VendorForm; ?>
<section class="admin-product" data-vendor-admin-product>
    <div class="admin-panel-head"><h3>Produk / layanan</h3><button class="btn jm-btn jm-btn-secondary" type="button" data-vendor-admin-remove>Hapus produk ini</button></div>
    <input type="hidden" name="products[<?= esc((string) $slot, 'attr') ?>][id]" value="<?= (int) ($product['id'] ?? 0) ?>">
    <div class="admin-form-grid">
    <?php foreach (VendorForm::PRODUCT_FIELDS as $key => $field): [$label, $max] = $field; $type = $field[3] ?? 'text'; $required = ($field[2] ?? true) ? ' required' : ''; $inputId = 'product-' . $slot . '-' . $key; $fieldHelp = \Config\AdminGuide::vendorField('product', $key); $helpAttribute = $fieldHelp === null ? '' : ' aria-describedby="' . esc($inputId . '-guide', 'attr') . '"'; ?>
        <div class="admin-field<?= $type === 'textarea' ? ' admin-span' : '' ?>"><label for="<?= esc($inputId, 'attr') ?>"><?= esc($label) ?><?= $required ? ' *' : '' ?></label>
        <?php if ($type === 'category'): ?>
            <select class="form-select" name="products[<?= esc((string) $slot, 'attr') ?>][<?= esc($key, 'attr') ?>]" id="<?= esc($inputId, 'attr') ?>"<?= $helpAttribute ?> required><option value="">Pilih kategori</option><?php foreach ($categories as $category): if (! $category['is_active'] && (int) ($product['category_id'] ?? 0) !== (int) $category['id']) { continue; } ?><option value="<?= (int) $category['id'] ?>"<?= (int) ($product['category_id'] ?? 0) === (int) $category['id'] ? ' selected' : '' ?>><?= esc($category['name']) ?><?= $category['is_active'] ? '' : ' (nonaktif, sudah digunakan)' ?></option><?php endforeach ?></select>
        <?php elseif ($type === 'textarea'): ?>
            <textarea class="form-control" rows="3" id="<?= esc($inputId, 'attr') ?>"<?= $helpAttribute ?> name="products[<?= esc((string) $slot, 'attr') ?>][<?= esc($key, 'attr') ?>]" maxlength="<?= $max ?>"<?= $required ?>><?= esc($product[$key] ?? '') ?></textarea>
        <?php else: ?>
            <input class="form-control" id="<?= esc($inputId, 'attr') ?>"<?= $helpAttribute ?> name="products[<?= esc((string) $slot, 'attr') ?>][<?= esc($key, 'attr') ?>]" value="<?= esc((string) ($product[$key] ?? ''), 'attr') ?>" maxlength="<?= $max ?>"<?= $type === 'price' ? ' inputmode="decimal" placeholder="Contoh: 12.500"' : '' ?><?= $required ?>>
        <?php endif ?>
        <?php if ($fieldHelp !== null): ?><small class="admin-muted admin-field-help" id="<?= esc($inputId . '-guide', 'attr') ?>"><?= esc($fieldHelp) ?></small><?php endif ?></div>
    <?php endforeach ?>
    <div class="admin-field admin-span"><label for="photo-<?= esc((string) $slot, 'attr') ?>">Foto produk<?= ! empty($product['id']) ? ' (pilih untuk mengganti)' : ' *' ?></label><input class="form-control" type="file" id="photo-<?= esc((string) $slot, 'attr') ?>" name="photos[<?= esc((string) $slot, 'attr') ?>]" accept="image/jpeg,image/png,image/webp"><small class="admin-muted">JPG, PNG, atau WebP maksimal 3 MB. Foto yang sudah tersimpan tetap digunakan jika tidak diganti.</small></div>
    </div>
</section>
