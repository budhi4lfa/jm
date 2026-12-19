<?= $this->extend('Layouts/admin') ?>
<?= $this->section('dashboard') ?>
<header class="admin-heading"><h1>Hapus pengajuan vendor</h1></header>
<?= $this->setVar('guide', \Config\AdminGuide::deletion('applications', 'Hapus dan pindahkan ke Arsip'))->include('Admin/Components/page_guide') ?>
<section class="admin-panel"><h2><?= esc($company['name']) ?></h2><p><?= esc($application['registration_number']) ?></p><p>Pengajuan akan dipindahkan ke Arsip dan tidak dapat dibaca Admin Vendor atau diakses melalui Cek Status. Dokumen serta riwayat tetap tersimpan. Super Admin dapat memulihkannya.</p>
<form method="post" action="<?= esc(site_url('admin/pengajuan-vendor/hapus/' . $application['id']), 'attr') ?>" class="admin-edit-form" data-admin-submit><?= csrf_field() ?><input type="hidden" name="version" value="<?= (int) $application['version'] ?>"><div class="admin-actions"><button class="btn jm-btn jm-btn-primary" type="submit">Hapus dan pindahkan ke Arsip</button><a class="btn jm-btn jm-btn-secondary" href="<?= esc(url_to('admin.vendor.detail', $application['id']), 'attr') ?>">Batal</a></div></form></section>
<?= $this->endSection() ?>
