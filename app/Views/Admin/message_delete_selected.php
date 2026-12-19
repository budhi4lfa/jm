<?= $this->extend('Layouts/admin') ?>
<?= $this->section('dashboard') ?>
<header class="admin-heading"><h1>Hapus <?= count($rows) ?> pesan</h1></header>
<?= $this->setVar('guide', \Config\AdminGuide::deletion('messages', 'Ya, hapus ' . count($rows) . ' pesan'))->include('Admin/Components/page_guide') ?>
<section class="admin-panel">
    <p>Hapus <?= count($rows) ?> pesan berikut? Pesan dihapus permanen dan tidak dapat dikembalikan. Aktivitas penghapusan tetap tercatat.</p>
    <ul class="admin-document-list">
        <?php foreach ($rows as $row): ?><li><div><strong><?= esc($row['name']) ?></strong> (<?= esc($row['email']) ?>)<span><?= esc(mb_strimwidth(preg_replace('/\s+/u', ' ', $row['message']), 0, 90, '…')) ?></span></div></li><?php endforeach ?>
    </ul>
    <form method="post" action="<?= esc(site_url('admin/pesan-masuk/hapus') . $query, 'attr') ?>" class="admin-edit-form" data-admin-submit>
        <?= csrf_field() ?><input type="hidden" name="confirm" value="1">
        <?php foreach ($versions as $id => $version): ?><input type="hidden" name="messages[<?= (int) $id ?>]" value="<?= (int) $version ?>"><?php endforeach ?>
        <div class="admin-actions"><button class="btn jm-btn jm-btn-primary" type="submit">Ya, hapus <?= count($rows) ?> pesan</button><a class="btn jm-btn jm-btn-secondary" href="<?= esc(site_url('admin/pesan-masuk') . $query, 'attr') ?>">Batal</a></div>
    </form>
</section>
<?= $this->endSection() ?>
