<?= $this->extend('Layouts/admin') ?>
<?= $this->section('dashboard') ?>
<header class="admin-heading"><h1>Hapus pesan</h1></header>
<?= $this->setVar('guide', \Config\AdminGuide::deletion('messages', 'Ya, hapus pesan'))->include('Admin/Components/page_guide') ?>
<section class="admin-panel">
    <p>Hapus pesan dari <strong><?= esc($row['name']) ?></strong> (<?= esc($row['email']) ?>)? Pesan dihapus permanen dan tidak dapat dikembalikan. Aktivitas penghapusan tetap tercatat.</p>
    <form method="post" action="<?= esc(site_url('admin/pesan-masuk/' . $row['id'] . '/hapus'), 'attr') ?>" class="admin-edit-form" data-admin-submit>
        <?= csrf_field() ?><input type="hidden" name="record_version" value="<?= (int) $row['record_version'] ?>">
        <div class="admin-actions"><button class="btn jm-btn jm-btn-primary" type="submit">Ya, hapus pesan</button><a class="btn jm-btn jm-btn-secondary" href="<?= esc(site_url('admin/pesan-masuk/' . $row['id']), 'attr') ?>">Batal</a></div>
    </form>
</section>
<?= $this->endSection() ?>
