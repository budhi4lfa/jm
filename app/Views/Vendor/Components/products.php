<?php use App\Services\VendorForm; ?>
<?php $number = 0; ?>
<?php foreach ($draft['products'] as $slot => $product): ?>
    <?php $number++; ?>
    <fieldset class="vendor-group vendor-product">
        <legend>Produk atau layanan <?= $number ?></legend>
        <?php if (! ($editingRevision ?? false) && count($draft['products']) > 1): ?>
            <button class="vendor-text-button vendor-remove-product" type="submit" name="remove_product" value="<?= esc((string) $slot, 'attr') ?>" formnovalidate>Hapus produk <?= $number ?></button>
        <?php endif ?>
        <div class="vendor-form-grid">
            <?php foreach (VendorForm::PRODUCT_FIELDS as $fieldName => $definition): ?>
                <?php
                $value = $product[$fieldName] ?? '';
                $error = $errors["products.{$slot}.{$fieldName}"] ?? null;
                $inputId = "product-{$slot}-{$fieldName}";
                $inputName = "products[{$slot}][{$fieldName}]";
                $originalCategory = $product['original_category_id'] ?? null;
                require APPPATH . 'Views/Vendor/Components/field.php';
                ?>
            <?php endforeach ?>
        </div>
        <?php
        $label = 'Foto produk atau layanan';
        $inputId = "product-{$slot}-photo";
        $inputName = "products[{$slot}][photo]";
        $file = $product['photo'] ?? null;
        $error = $errors["products.{$slot}.photo"] ?? null;
        $required = true;
        $photoOnly = true;
        $maxBytes = $portal->maxPhotoBytes;
        $existingName = $product['existing_photo']['original_name'] ?? null;
        require APPPATH . 'Views/Vendor/Components/file_input.php';
        ?>
    </fieldset>
<?php endforeach ?>

<?php if (! ($editingRevision ?? false) && count($draft['products']) < $portal->maxProducts): ?>
    <button class="btn jm-btn jm-btn-secondary" type="submit" name="intent" value="add" formnovalidate><i class="bi bi-plus-lg" aria-hidden="true"></i> Tambah produk atau layanan</button>
<?php endif ?>
