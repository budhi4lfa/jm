<?php
[$label, $maximum] = $definition;
$required = $definition[2] ?? true;
$kind = $definition[3] ?? 'text';
$type = in_array($kind, ['email', 'tel'], true) ? $kind : 'text';
$attribute = match ($kind) {
    'postal' => ' inputmode="numeric" pattern="[0-9]{5}" autocomplete="postal-code"',
    'nib', 'npwp' => ' inputmode="numeric"',
    'price' => ' inputmode="decimal" pattern="' . esc(\App\Services\VendorForm::PRICE_PATTERN, 'attr') . '" placeholder="Contoh: 12.500" title="Contoh: 12500 atau 12.500"',
    'email' => ' autocomplete="email"',
    'tel' => ' autocomplete="tel"',
    default => '',
};
$accessibility = $error === null ? '' : ' aria-invalid="true" aria-describedby="' . esc($inputId . '-error', 'attr') . '"';
?>
<div class="vendor-field<?= $kind === 'textarea' ? ' vendor-field-wide' : '' ?>">
    <label class="form-label" for="<?= esc($inputId, 'attr') ?>"><?= esc($label) ?><?php if ($required): ?><span class="vendor-required" aria-hidden="true"> *</span><?php else: ?><span class="vendor-optional">Opsional</span><?php endif ?></label>
    <?php if ($kind === 'textarea'): ?>
        <textarea class="form-control" id="<?= esc($inputId, 'attr') ?>" name="<?= esc($inputName, 'attr') ?>" rows="3" maxlength="<?= $maximum ?>"<?= $required ? ' required' : '' ?><?= $accessibility ?>><?= esc($value) ?></textarea>
    <?php elseif ($kind === 'category'): ?>
        <select class="form-select" id="<?= esc($inputId, 'attr') ?>" name="<?= esc($inputName, 'attr') ?>" required<?= $accessibility ?>>
            <option value="">Pilih kategori</option>
            <?php if (isset($originalCategory) && ! in_array($originalCategory, array_map('strval', array_column($categories, 'id')), true)): ?>
                <option value="<?= esc($originalCategory, 'attr') ?>"<?= $originalCategory === $value ? ' selected' : '' ?>>Kategori sebelumnya (nonaktif)</option>
            <?php endif ?>
            <?php foreach ($categories as $category): ?>
                <option value="<?= esc((string) $category['id'], 'attr') ?>"<?= (string) $category['id'] === $value ? ' selected' : '' ?>><?= esc($category['name']) ?></option>
            <?php endforeach ?>
        </select>
        <?php if ($categories === []): ?><p class="vendor-hint">Kategori aktif belum tersedia.</p><?php endif ?>
    <?php else: ?>
        <input class="form-control" id="<?= esc($inputId, 'attr') ?>" name="<?= esc($inputName, 'attr') ?>" type="<?= $type ?>" value="<?= esc($value, 'attr') ?>" maxlength="<?= $maximum ?>"<?= $required ? ' required' : '' ?><?= $attribute ?><?= $accessibility ?>>
    <?php endif ?>
    <?php if ($error !== null): ?><p class="vendor-error" id="<?= esc($inputId . '-error', 'attr') ?>"><?= esc($error) ?></p><?php endif ?>
</div>
