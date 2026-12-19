<?= $this->extend('Layouts/admin') ?>
<?= $this->section('dashboard') ?>
<?php use App\Services\VendorForm; use Config\VendorPortal; ?>
<header class="admin-heading"><a class="text-link" href="<?= esc(url_to('admin.vendors'), 'attr') ?>">← Kembali ke pengajuan</a><h1><?= esc($pageTitle) ?></h1><p class="admin-muted">Khusus Super Admin. Data disimpan sebagai pengajuan yang perlu ditinjau. Perubahan data membatalkan keputusan lama dan memulai peninjauan ulang.</p></header>
<?= $this->setVar('guide', \Config\AdminGuide::page('vendor-form', ['editing' => $existing !== null]))->include('Admin/Components/page_guide') ?>
<?php if ($errors !== []): ?><div class="admin-error" role="alert"><strong>Periksa data berikut:</strong><ul><?php foreach ($errors as $error): ?><li><?= esc($error) ?></li><?php endforeach ?></ul><p>Jika ada unggahan baru, pilih kembali berkas sebelum menyimpan.</p></div><?php endif ?>
<form method="post" enctype="multipart/form-data" action="<?= esc(site_url('admin/pengajuan-vendor/' . ($existing === null ? 'tambah' : 'edit/' . $existing['application']['id'])), 'attr') ?>" class="admin-edit-form" data-admin-submit data-vendor-admin-form>
    <?= csrf_field() ?><input type="hidden" name="version" value="<?= (int) $version ?>">
    <section class="admin-panel"><h2>1. Identitas perusahaan</h2><p class="admin-muted">Kolom bertanda * wajib diisi. Gunakan email vendor yang benar untuk akses Cek Status.</p><div class="admin-form-grid">
    <?php foreach (VendorForm::COMPANY_FIELDS as $key => $field): [$label, $max] = $field; $required = ($field[2] ?? true) ? ' required' : ''; $type = $field[3] ?? 'text'; $fieldHelp = \Config\AdminGuide::vendorField('company', $key); $helpAttribute = $fieldHelp === null ? '' : ' aria-describedby="company-' . esc($key, 'attr') . '-guide"'; ?>
        <div class="admin-field<?= $type === 'textarea' ? ' admin-span' : '' ?>"><label for="company-<?= esc($key, 'attr') ?>"><?= esc($label) ?><?= $required ? ' *' : '' ?></label>
        <?php if ($type === 'textarea'): ?><textarea class="form-control" rows="3" id="company-<?= esc($key, 'attr') ?>" name="company[<?= esc($key, 'attr') ?>]" maxlength="<?= $max ?>"<?= $required ?><?= $helpAttribute ?>><?= esc($company[$key] ?? '') ?></textarea>
        <?php else: ?><input class="form-control" type="<?= in_array($type, ['email', 'tel'], true) ? $type : 'text' ?>" id="company-<?= esc($key, 'attr') ?>" name="company[<?= esc($key, 'attr') ?>]" value="<?= esc($company[$key] ?? '', 'attr') ?>" maxlength="<?= $max ?>"<?= $required ?><?= $helpAttribute ?>><?php endif ?>
        <?php if ($fieldHelp !== null): ?><small class="admin-muted admin-field-help" id="company-<?= esc($key, 'attr') ?>-guide"><?= esc($fieldHelp) ?></small><?php endif ?></div>
    <?php endforeach ?></div></section>
    <section class="admin-panel"><h2>2. Produk / layanan</h2><p class="admin-muted">Minimal satu produk. Maksimal <?= config(VendorPortal::class)->maxProducts ?> produk. Produk yang dihapus tetap tersimpan dalam riwayat.</p>
        <div data-vendor-admin-products><?php foreach ($products as $slot => $product): ?><?php require APPPATH . 'Views/Admin/Components/vendor_product_fields.php'; ?><?php endforeach ?></div>
        <template data-vendor-admin-template><?php $slot = '__SLOT__'; $product = []; require APPPATH . 'Views/Admin/Components/vendor_product_fields.php'; ?></template>
        <button type="button" class="btn jm-btn jm-btn-secondary" data-vendor-admin-add>+ Tambah produk</button><p class="admin-muted" data-vendor-admin-message role="status"></p>
    </section>
    <section class="admin-panel"><h2>3. Dokumen persyaratan</h2><p class="admin-muted">PDF, JPG, atau PNG maksimal 5 MB per dokumen. Penggantian berkas menyimpan versi lama untuk penelusuran.</p><div class="admin-form-grid">
        <?php foreach (VendorPortal::DOCUMENTS as $type => $definition): $previous = null; foreach ($existing['documents'] ?? [] as $file) { if ($file['document_type'] === $type && $file['retired_at'] === null && $file['vendor_product_id'] === null) { $previous = $file; break; } } ?>
            <div class="admin-field"><label for="doc-<?= esc($type, 'attr') ?>"><?= esc($definition['label']) ?><?= $definition['required'] ? ' *' : ' (opsional)' ?></label>
            <?php if ($previous !== null): ?><p class="admin-muted">Tersimpan: <?= esc($previous['original_name']) ?></p><?php endif ?>
            <input class="form-control" type="file" name="documents[<?= esc($type, 'attr') ?>]" id="doc-<?= esc($type, 'attr') ?>" accept="application/pdf,image/jpeg,image/png">
            <?php if ($previous !== null && ! $definition['required']): ?><label class="admin-check"><input type="checkbox" name="remove_documents[<?= esc($type, 'attr') ?>]" value="1">Hapus dokumen ini dari versi aktif</label><?php endif ?></div>
        <?php endforeach ?></div>
    </section>
    <div class="admin-actions"><button class="btn jm-btn jm-btn-primary" type="submit">Simpan pengajuan</button><a class="btn jm-btn jm-btn-secondary" href="<?= esc(url_to('admin.vendors'), 'attr') ?>">Batal</a></div>
</form>
<?= $this->endSection() ?>
