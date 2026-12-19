<?= $this->extend('Layouts/admin') ?>
<?= $this->section('dashboard') ?>
<header class="admin-heading"><h1>Hapus <?= count($items) ?> <?= esc($noun) ?></h1></header>
<?= $this->setVar('guide', \Config\AdminGuide::deletion($field, $submitLabel, $resource ?? null))->include('Admin/Components/page_guide') ?>
<section class="admin-panel">
    <p><?= esc($explanation) ?></p>
    <ul class="admin-document-list">
        <?php foreach ($items as [$title, $detail]): ?><li><div><strong><?= esc($title) ?></strong><span><?= esc($detail) ?></span></div></li><?php endforeach ?>
    </ul>
    <?= $this->include('Admin/Components/promo_slide_warning') ?>
    <form method="post" action="<?= esc($action, 'attr') ?>" class="admin-edit-form" data-admin-submit>
        <?= csrf_field() ?><input type="hidden" name="confirm" value="1">
        <?php foreach ($versions as $id => $version): ?><input type="hidden" name="<?= esc($field, 'attr') ?>[<?= (int) $id ?>]" value="<?= (int) $version ?>"><?php endforeach ?>
        <div class="admin-actions"><button class="btn jm-btn jm-btn-primary" type="submit"><?= esc($submitLabel) ?></button><a class="btn jm-btn jm-btn-secondary" href="<?= esc($back, 'attr') ?>">Batal</a></div>
    </form>
</section>
<?= $this->endSection() ?>
