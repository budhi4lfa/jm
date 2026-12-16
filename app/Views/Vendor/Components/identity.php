<?php
use App\Services\VendorForm;

$groups = [
    'Identitas perusahaan' => ['name', 'business_type', 'legal_form', 'nib', 'npwp', 'address', 'province', 'regency', 'district', 'postal_code'],
    'Identitas penanggung jawab' => ['contact_name', 'contact_title', 'phone', 'email'],
];
?>
<?php foreach ($groups as $groupTitle => $fields): ?>
    <fieldset class="vendor-group">
        <legend><?= esc($groupTitle) ?></legend>
        <div class="vendor-form-grid">
            <?php foreach ($fields as $fieldName): ?>
                <?php if (($lockCompanyEmail ?? false) && $fieldName === 'email'): ?>
                    <div class="vendor-field"><span class="form-label">Email terdaftar</span><p><?= esc($draft['company']['email']) ?></p></div>
                    <?php continue; ?>
                <?php endif ?>
                <?php
                $definition = VendorForm::COMPANY_FIELDS[$fieldName];
                $value = $draft['company'][$fieldName] ?? '';
                $error = $errors[$fieldName] ?? null;
                $inputId = 'company-' . $fieldName;
                $inputName = "company[{$fieldName}]";
                require APPPATH . 'Views/Vendor/Components/field.php';
                ?>
            <?php endforeach ?>
        </div>
    </fieldset>
<?php endforeach ?>
