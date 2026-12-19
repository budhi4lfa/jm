<?= $this->extend('Layouts/admin') ?>
<?= $this->section('dashboard') ?>
<?php
use App\Models\VendorApplicationModel as Application;
use App\Services\AdminVendorReview;
use App\Services\VendorRevision;
use Config\VendorPortal;
$labels = Application::STATUS_LABELS;
$formatDate = static fn (string $value): string => (new DateTimeImmutable($value, new DateTimeZone('UTC')))->setTimezone(jm_timezone())->format('d/m/Y H:i') . ' ' . jm_timezone_code();
$review = session()->getFlashdata('review_input') ?? [];
$scope = $review['scope'] ?? ['company' => false, 'products' => false, 'documents' => []];
$companyFields = ['name' => 'Nama usaha', 'business_type' => 'Jenis usaha', 'legal_form' => 'Badan usaha', 'nib' => 'NIB', 'npwp' => 'NPWP', 'address' => 'Alamat', 'province' => 'Provinsi', 'regency' => 'Kabupaten / Kota', 'district' => 'Kecamatan', 'postal_code' => 'Kode pos', 'contact_name' => 'Penanggung jawab', 'contact_title' => 'Jabatan', 'phone' => 'Telepon', 'email' => 'Email'];
?>
<header class="admin-heading"><a class="text-link" href="<?= esc(url_to('admin.vendors'), 'attr') ?>">← Kembali ke daftar pengajuan</a><h1><?= esc($company['name']) ?></h1><p class="admin-muted"><?= esc($application['registration_number']) ?> · <?= esc($formatDate($application['submitted_at'])) ?></p><div class="admin-actions"><span class="admin-badge admin-tone-<?= esc($application['status'], 'attr') ?>"><?= esc($labels[$application['status']]) ?></span><a class="btn jm-btn jm-btn-secondary" href="<?= esc(url_to('admin.vendor.report', $application['id']), 'attr') ?>" target="_blank" rel="noopener"><i class="bi bi-printer" aria-hidden="true"></i> Cetak laporan <span class="visually-hidden">(buka tab baru)</span></a></div></header>
<?= $this->setVar('guide', \Config\AdminGuide::page('vendor-detail', compact('application', 'canManage', 'admin')))->include('Admin/Components/page_guide') ?>
<?php if ($canManage): ?>
    <?php if ($application['deleted_at'] !== null): ?><section class="admin-panel"><h2>Pengajuan berada dalam Arsip</h2><p>Pengajuan ini tidak terlihat oleh Admin Vendor dan tidak dapat diakses melalui Cek Status.</p><form method="post" action="<?= esc(site_url('admin/pengajuan-vendor/pulihkan/' . $application['id']), 'attr') ?>" data-admin-submit><?= csrf_field() ?><input type="hidden" name="version" value="<?= (int) $application['version'] ?>"><button class="btn jm-btn jm-btn-primary" type="submit">Pulihkan pengajuan</button></form></section>
    <?php else: ?><div class="admin-actions mb-3"><a class="btn jm-btn jm-btn-secondary" href="<?= esc(site_url('admin/pengajuan-vendor/edit/' . $application['id']), 'attr') ?>">Edit data pengajuan</a><a class="text-link" href="<?= esc(site_url('admin/pengajuan-vendor/hapus/' . $application['id']), 'attr') ?>">Hapus pengajuan</a></div>
        <details class="admin-panel"><summary>Vendor kehilangan kode revisi?</summary><p class="admin-muted mt-2 mb-3">Pastikan Anda berbicara dengan penanggung jawab yang terdaftar. Kode lama langsung tidak berlaku dan vendor perlu membuka Cek Status kembali. Revisi yang sedang diisi vendor perlu diulang.</p><form method="post" action="<?= esc(site_url('admin/pengajuan-vendor/kode-revisi/' . $application['id']), 'attr') ?>" data-admin-submit><?= csrf_field() ?><input type="hidden" name="version" value="<?= (int) $application['version'] ?>"><button class="btn jm-btn jm-btn-secondary" type="submit">Buat kode revisi baru</button></form></details><?php endif ?>
    <?php if ($receipt = session()->getFlashdata('manual_vendor_receipt')): ?><section class="admin-panel"><h2>Informasi akses vendor</h2><p>Nomor registrasi: <strong><?= esc($receipt['registration_number']) ?></strong></p><p>Kode revisi: <code><?= esc($receipt['revision_code']) ?></code></p><p class="admin-muted">Simpan kode ini. Kode hanya ditampilkan sekali dan diperlukan vendor untuk membuka revisi setelah diminta oleh Super Admin.</p></section><?php endif ?>
<?php endif ?>
<div class="admin-detail-grid">
<div>
    <section class="admin-panel"><h2>Identitas Perusahaan</h2><dl class="admin-details"><?php foreach ($companyFields as $key => $label): ?><dt><?= esc($label) ?></dt><dd><?= esc($company[$key] ?: '—') ?></dd><?php endforeach ?></dl></section>
    <section class="admin-panel"><h2>Produk / Layanan</h2>
        <?php if ($products === []): ?><p class="admin-empty">Tidak ada produk aktif.</p><?php endif ?>
        <?php foreach ($products as $product): ?><article class="admin-product"><h3><?= esc($product['name']) ?></h3><p class="admin-muted"><?= esc($product['category_name']) ?> · <?= esc($product['brand'] ?: 'Tanpa merek') ?></p><p class="preserve-lines"><?= esc($product['description']) ?></p><p><strong>Rp<?= number_format((float) $product['offer_price'], 2, ',', '.') ?></strong> / <?= esc($product['unit']) ?> · Pasokan: <?= esc($product['supply_capacity']) ?></p><?php if ($product['additional_info']): ?><p class="preserve-lines"><?= esc($product['additional_info']) ?></p><?php endif ?>
            <?php foreach ($documents as $file): if ((int) $file['vendor_product_id'] !== (int) $product['id'] || $file['retired_at'] !== null || $file['document_type'] !== 'product_photo') { continue; } ?>
                <a href="<?= esc(url_to('admin.vendor.document', $application['id'], $file['id']) . '?preview=1', 'attr') ?>" target="_blank" rel="noopener"><img class="admin-product-photo" src="<?= esc(url_to('admin.vendor.document', $application['id'], $file['id']) . '?preview=1', 'attr') ?>" alt="Foto <?= esc($product['name'], 'attr') ?>" loading="lazy"></a>
            <?php endforeach ?>
        </article><?php endforeach ?>
    </section>
    <section class="admin-panel"><h2>Dokumen Pengajuan</h2><p class="admin-muted">Dokumen hanya dapat diakses admin berwenang. Versi sebelumnya tetap disimpan untuk penelusuran.</p>
        <?php if ($documents === []): ?><p class="admin-empty">Belum ada dokumen.</p><?php endif ?>
        <ul class="admin-document-list"><?php foreach ($documents as $file): ?><li><div><strong><?= esc(VendorPortal::DOCUMENTS[$file['document_type']]['label'] ?? 'Foto produk') ?></strong><span><?= esc($file['original_name']) ?> · <?= number_format($file['size_bytes'] / 1024, 1, ',', '.') ?> KB<?= $file['retired_at'] ? ' · Versi lama' : '' ?></span></div><a class="text-link" href="<?= esc(url_to('admin.vendor.document', $application['id'], $file['id']), 'attr') ?>">Unduh</a></li><?php endforeach ?></ul>
    </section>
</div>
<div>
    <section class="admin-panel"><h2>Tinjau Pengajuan</h2>
        <?php $transitions = $application['deleted_at'] !== null ? [] : AdminVendorReview::transitions($application['status'], $admin['role']); if ($transitions === []): ?><p class="admin-empty"><?= $application['status'] === Application::STATUS_REVISION ? 'Menunggu vendor mengirim perbaikan sesuai permintaan Super Admin.' : 'Pengajuan telah selesai diproses atau berada dalam Arsip. Keputusan tersimpan dalam riwayat.' ?></p><?php else: ?>
        <?php if (! $canManage): ?><p class="admin-muted">Baca data dan dokumen sebelum memutuskan. Anda hanya dapat menyetujui atau menolak. Penolakan wajib disertai alasan.</p><?php endif ?>
        <form method="post" action="<?= esc(site_url('admin/pengajuan-vendor/detail/' . $application['id'] . '/status'), 'attr') ?>" class="admin-edit-form" data-admin-submit>
            <?= csrf_field() ?><input type="hidden" name="version" value="<?= (int) $application['version'] ?>">
            <?php $reopening = in_array($application['status'], [Application::STATUS_APPROVED, Application::STATUS_REJECTED], true); ?>
            <div class="admin-field"><label for="review-status">Keputusan peninjauan</label><select class="form-select" id="review-status" name="status" required data-review-status<?= $reopening ? ' data-reopen-reason="1"' : '' ?>><option value="">Pilih tindakan</option><?php foreach ($transitions as $status): ?><option value="<?= esc($status, 'attr') ?>"<?= ($review['status'] ?? '') === $status ? ' selected' : '' ?>><?= esc($reopening ? 'Buka kembali peninjauan' : $labels[$status]) ?></option><?php endforeach ?></select></div>
            <div class="admin-field"><label for="public-note">Catatan untuk vendor</label><textarea class="form-control" name="public_note" id="public-note" rows="4" maxlength="4000"><?= esc($review['public_note'] ?? '') ?></textarea><small class="admin-muted">Terlihat di halaman Cek Status. <?= $canManage ? 'Wajib saat meminta revisi, menolak, atau membuka kembali peninjauan.' : 'Alasan wajib diisi jika menolak pengajuan.' ?></small></div>
            <?php if ($canManage): ?><fieldset class="admin-revision-targets" data-revision-targets><legend>Bagian yang perlu direvisi</legend><p class="admin-muted">Wajib dipilih saat meminta revisi. Untuk foto produk, pilih Produk / layanan.</p>
                <label class="admin-check"><input type="checkbox" name="revision_company" value="1"<?= $scope['company'] ? ' checked' : '' ?>> Identitas perusahaan</label>
                <label class="admin-check"><input type="checkbox" name="revision_products" value="1"<?= $scope['products'] ? ' checked' : '' ?>> Produk / layanan dan foto produk</label>
                <?php foreach (VendorPortal::DOCUMENTS as $key => $document): ?><label class="admin-check"><input type="checkbox" name="revision_documents[]" value="<?= esc($key, 'attr') ?>"<?= in_array($key, $scope['documents'], true) ? ' checked' : '' ?>> <?= esc($document['label']) ?></label><?php endforeach ?>
            </fieldset><?php endif ?>
            <div class="admin-field"><label for="internal-note">Catatan internal admin</label><textarea class="form-control" name="internal_note" id="internal-note" rows="3" maxlength="4000"><?= esc($review['internal_note'] ?? '') ?></textarea><small class="admin-muted">Hanya terlihat oleh admin berwenang.</small></div>
            <button class="btn jm-btn jm-btn-primary" type="submit">Simpan status</button>
        </form><?php endif ?>
    </section>
    <section class="admin-panel"><h2>Riwayat Status</h2><ol class="admin-history">
        <?php foreach ($histories as $history): ?><li><span class="admin-badge admin-tone-<?= esc($history['new_status'], 'attr') ?>"><?= esc($labels[$history['new_status']] ?? $history['new_status']) ?></span><p class="admin-muted"><?= esc($history['admin_name'] ?? 'Vendor') ?> · <?= esc($formatDate($history['created_at'])) ?></p>
            <?php if (($history['public_note'] ?? '') !== ''): ?><p class="preserve-lines"><?= esc($history['public_note']) ?></p><?php endif ?>
            <?php if (($history['internal_note'] ?? '') !== ''): ?><p class="admin-internal preserve-lines"><strong>Internal:</strong> <?= esc($history['internal_note']) ?></p><?php endif ?>
            <?php $target = VendorRevision::scope($history['revision_targets']); if (VendorRevision::hasTargets($target)): ?><p class="admin-muted">Revisi: <?= esc(implode(', ', array_merge($target['company'] ? ['Identitas perusahaan'] : [], $target['products'] ? ['Produk dan foto'] : [], array_map(static fn ($key) => VendorPortal::DOCUMENTS[$key]['label'], $target['documents'])))) ?></p><?php endif ?>
        </li><?php endforeach ?>
    </ol></section>
</div>
</div>
<?= $this->endSection() ?>
