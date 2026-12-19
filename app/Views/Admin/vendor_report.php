<?= $this->extend('Layouts/admin_report') ?>
<?= $this->section('report') ?>
<?php
use App\Models\VendorApplicationModel as Application;
use App\Services\VendorRevision;
use Config\VendorPortal;

$text = static fn ($value): string => trim((string) $value) === '' ? '—' : (string) $value;
$date = static fn (string $value): string => (new DateTimeImmutable($value, new DateTimeZone('UTC')))->setTimezone(jm_timezone())->format('d/m/Y H:i') . ' ' . jm_timezone_code();
$status = Application::STATUS_LABELS[$application['status']] ?? $application['status'];
$archived = $application['deleted_at'] !== null;
$latest = $histories[0] ?? null;
$compactHistory = count($histories) <= 5 && array_filter($histories, static fn (array $history): bool => mb_strlen($history['public_note'] ?? '') > 500) === [];
$groups = [
    'Perusahaan' => ['name' => 'Nama perusahaan / usaha', 'business_type' => 'Jenis usaha', 'legal_form' => 'Bentuk badan usaha', 'nib' => 'Nomor NIB', 'npwp' => 'NPWP', 'address' => 'Alamat usaha', 'province' => 'Provinsi', 'regency' => 'Kabupaten / kota', 'district' => 'Kecamatan', 'postal_code' => 'Kode pos'],
    'Penanggung jawab' => ['contact_name' => 'Nama penanggung jawab', 'contact_title' => 'Jabatan', 'phone' => 'Nomor telepon', 'email' => 'Email aktif'],
];
?>
<?= $this->include('Admin/Components/report_letterhead') ?>

<div class="report-title-block">
    <div><p class="report-eyebrow">Dokumen administrasi</p><h1>Laporan Pengajuan Vendor</h1><p class="report-subtitle">Ringkasan data dan hasil peninjauan mitra pemasok</p></div>
    <div class="report-reference"><span>Nomor registrasi</span><strong><?= esc($application['registration_number']) ?></strong><?php if ($archived): ?><span class="report-archive">Dalam Arsip</span><?php endif ?></div>
</div>
<dl class="report-overview">
    <div><dt>Tanggal pengajuan</dt><dd><?= esc($date($application['submitted_at'])) ?></dd></div>
    <div><dt>Status saat laporan dibuat</dt><dd><span class="report-status report-status-<?= esc($application['status'], 'attr') ?>"><?= esc($status) ?></span></dd></div>
    <div><dt>Produk / layanan</dt><dd><?= count($products) ?> <span>item aktif</span></dd></div>
</dl>
<?php if ($archived): ?><p class="report-archive-note">Pengajuan diarsipkan pada <?= esc($date($application['deleted_at'])) ?>. Status di atas adalah status peninjauan yang tersimpan.</p><?php endif ?>

<section class="report-section" aria-labelledby="report-company-title">
    <h2 class="report-section-title" id="report-company-title"><span>01</span> Identitas perusahaan</h2>
    <?php foreach ($groups as $group => $fields): ?>
        <h3 class="report-group-title"><?= esc($group) ?></h3>
        <dl class="report-fields">
            <?php foreach ($fields as $key => $label): ?><div<?= in_array($key, ['name', 'address'], true) ? ' class="report-field-wide"' : '' ?>><dt><?= esc($label) ?></dt><dd class="report-preserve"><?= esc($text($company[$key] ?? null)) ?></dd></div><?php endforeach ?>
        </dl>
    <?php endforeach ?>
</section>

<section class="report-section" aria-labelledby="report-products-title">
    <h2 class="report-section-title" id="report-products-title"><span>02</span> Produk / layanan yang diajukan</h2>
    <?php if ($products === []): ?><p class="report-empty">Belum ada produk atau layanan aktif dalam pengajuan ini.</p><?php endif ?>
    <?php foreach ($products as $index => $product): $photo = $photos[(int) $product['id']] ?? null; ?>
        <article class="report-product">
            <header class="report-product-heading"><span class="report-product-number"><?= str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) ?></span><div><h3><?= esc($text($product['name'])) ?></h3><p><?= esc($text($product['category_name'])) ?> <span>· Merek: <?= esc($text($product['brand'])) ?></span></p></div></header>
            <div class="report-product-summary">
                <div class="report-product-visual">
                    <?php if ($photo !== null): ?><img src="<?= esc(url_to('admin.vendor.document', $application['id'], $photo['id']) . '?preview=1', 'attr') ?>" alt="Foto <?= esc($product['name'], 'attr') ?>" data-report-image><?php endif ?>
                    <span class="report-photo-placeholder"<?= $photo !== null ? ' hidden' : '' ?>>Foto tidak tersedia</span>
                </div>
                <dl class="report-product-facts">
                    <div><dt>Harga penawaran</dt><dd class="report-price"><?= $product['offer_price'] === null || $product['offer_price'] === '' ? '—' : 'Rp' . number_format((float) $product['offer_price'], 2, ',', '.') ?></dd></div>
                    <div><dt>Satuan</dt><dd><?= esc($text($product['unit'])) ?></dd></div>
                    <div><dt>Kapasitas / pasokan</dt><dd><?= esc($text($product['supply_capacity'])) ?></dd></div>
                </dl>
            </div>
            <div class="report-product-copy"><h4>Deskripsi</h4><p class="report-preserve"><?= esc($text($product['description'])) ?></p></div>
            <?php if (trim($product['additional_info'] ?? '') !== ''): ?><div class="report-product-copy"><h4>Informasi tambahan</h4><p class="report-preserve"><?= esc($product['additional_info']) ?></p></div><?php endif ?>
        </article>
    <?php endforeach ?>
</section>

<section class="report-section" aria-labelledby="report-documents-title">
    <h2 class="report-section-title" id="report-documents-title"><span>03</span> Kelengkapan dokumen</h2>
    <p class="report-section-intro">Daftar berkas pada versi aktif pengajuan. Status unggahan belum menyatakan dokumen telah diverifikasi.</p>
    <table class="report-table report-documents"><caption class="report-visually-hidden">Dokumen persyaratan pengajuan vendor</caption><colgroup><col class="report-doc-type"><col class="report-doc-status"><col></colgroup><thead><tr><th scope="col">Dokumen</th><th scope="col">Status</th><th scope="col">Nama berkas</th></tr></thead><tbody>
        <?php foreach (VendorPortal::DOCUMENTS as $type => $definition): $file = $attachments[$type] ?? null; ?>
            <tr><th scope="row"><?= esc($definition['label']) ?><small><?= $definition['required'] ? 'Wajib' : 'Opsional' ?></small></th><td><span class="report-document-state<?= $file === null && $definition['required'] ? ' is-missing' : '' ?>"><?= $file !== null ? 'Terunggah' : 'Belum diunggah' ?></span></td><td><?= esc($text($file['original_name'] ?? null)) ?></td></tr>
        <?php endforeach ?>
    </tbody></table>
</section>

<section class="report-section" aria-labelledby="report-review-title">
    <h2 class="report-section-title" id="report-review-title"><span>04</span> Hasil peninjauan</h2>
    <dl class="report-fields report-review-summary">
        <div><dt>Status pengajuan</dt><dd><?= esc($status) ?></dd></div>
        <div><dt>Pembaruan status terakhir</dt><dd><?= $latest !== null ? esc($date($latest['created_at'])) : '—' ?></dd></div>
        <div class="report-field-wide"><dt>Catatan untuk vendor pada pembaruan terakhir</dt><dd class="report-preserve"><?= esc($text($latest['public_note'] ?? null)) ?></dd></div>
    </dl>
    <div class="report-history-wrap<?= $compactHistory ? ' is-compact' : '' ?>">
    <h3 class="report-group-title">Riwayat perubahan status</h3>
    <?php if ($histories === []): ?><p class="report-empty">Belum ada riwayat perubahan status.</p><?php else: ?>
        <table class="report-table report-history"><caption class="report-visually-hidden">Riwayat status, dari yang paling lama</caption><colgroup><col class="report-history-date"><col class="report-history-status"><col></colgroup><thead><tr><th scope="col">Waktu (<?= esc(jm_timezone_code()) ?>)</th><th scope="col">Status / pelaku</th><th scope="col">Catatan untuk vendor</th></tr></thead><tbody>
            <?php foreach (array_reverse($histories) as $history): $scope = VendorRevision::scope($history['revision_targets']); ?>
                <tr<?= mb_strlen($history['public_note'] ?? '') > 1000 ? ' class="report-history-long-note"' : '' ?>><td><?= esc($date($history['created_at'])) ?></td><td><strong><?= esc(Application::STATUS_LABELS[$history['new_status']] ?? $history['new_status']) ?></strong><small><?= esc($history['admin_name'] ?? 'Vendor') ?></small></td><td><p class="report-preserve"><?= esc($text($history['public_note'])) ?></p>
                    <?php if (VendorRevision::hasTargets($scope)): ?><p class="report-revision-targets"><strong>Bagian revisi:</strong> <?= esc(implode(', ', array_merge($scope['company'] ? ['Identitas perusahaan'] : [], $scope['products'] ? ['Produk / layanan dan foto'] : [], array_map(static fn ($key) => VendorPortal::DOCUMENTS[$key]['label'], $scope['documents'])))) ?></p><?php endif ?>
                </td></tr>
            <?php endforeach ?>
        </tbody></table>
    <?php endif ?>
    </div>
</section>

<footer class="report-footer">
    <div><span>Disiapkan oleh</span><strong><?= esc($admin['name']) ?></strong><small><?= esc(\App\Models\AdminModel::ROLES[$admin['role']] ?? $admin['role']) ?></small></div>
    <div><span>Waktu laporan</span><strong><?= esc($printedAt->format('d/m/Y H:i')) ?> <?= esc(jm_timezone_code()) ?></strong><small><?= esc($application['registration_number']) ?></small></div>
    <p>Laporan ini mencerminkan data yang tersimpan saat dibuat. Hasil pengajuan mengikuti status peninjauan di atas.</p>
</footer>
<?= $this->endSection() ?>
