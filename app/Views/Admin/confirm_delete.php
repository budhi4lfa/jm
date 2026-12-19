<?= $this->extend('Layouts/admin') ?>
<?= $this->section('dashboard') ?>
<header class="admin-heading"><h1>Hapus <?= esc($definition['label']) ?></h1></header>
<?= $this->setVar('guide', \Config\AdminGuide::deletion('items', 'Ya, hapus konten', $resource))->include('Admin/Components/page_guide') ?>
<section class="admin-panel">
    <p>Hapus <strong><?= esc($row[$definition['name']]) ?></strong>? <?= $resource === 'produk-promo' ? 'Barang hanya dikeluarkan dari promo dan tetap ada di daftar Produk.' : 'Konten akan dihapus dari database dan website publik.' . ($resource === 'promo' ? ' Barang di dalamnya tetap ada di daftar Produk.' : '') ?> Aktivitas penghapusan tetap tercatat.</p>
    <?= $this->include('Admin/Components/promo_slide_warning') ?>
    <form method="post" action="<?= esc(site_url($contentPath . '/hapus/' . $row['id']), 'attr') ?>" class="admin-actions" data-admin-submit>
        <?= csrf_field() ?><input type="hidden" name="record_version" value="<?= (int) $row['record_version'] ?>">
        <button class="btn jm-btn jm-btn-primary" type="submit">Ya, hapus konten</button><a class="btn jm-btn jm-btn-secondary" href="<?= esc(site_url($contentPath), 'attr') ?>">Batal</a>
    </form>
</section>
<?= $this->endSection() ?>
