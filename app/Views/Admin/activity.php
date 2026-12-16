<?= $this->extend('Layouts/admin') ?>
<?= $this->section('dashboard') ?>
<header class="admin-heading"><h1>Aktivitas Admin</h1></header>
<section class="admin-panel">
    <?php if ($rows === []): ?><p class="admin-empty">Belum ada aktivitas admin.</p><?php endif ?>
    <ul class="admin-activity-list">
        <?php foreach ($rows as $row): ?>
            <?php $date = new DateTimeImmutable($row['created_at'], new DateTimeZone('UTC')); ?>
            <li>
                <div><strong><?= esc($row['admin_name']) ?></strong><p><?= esc($row['summary'] ?? $row['action']) ?></p></div>
                <time datetime="<?= esc($date->format(DATE_ATOM), 'attr') ?>"><?= esc($date->setTimezone(new DateTimeZone('Asia/Jakarta'))->format('d/m/Y H:i')) ?> WIB</time>
            </li>
        <?php endforeach ?>
    </ul>
    <?= $this->include('Admin/Components/pagination') ?>
</section>
<?= $this->endSection() ?>
