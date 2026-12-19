<?= $this->extend('Layouts/admin') ?>
<?= $this->section('dashboard') ?>
<header class="admin-heading"><h1>Aktivitas Admin</h1></header>
<?= $this->setVar('guide', \Config\AdminGuide::page('activity'))->include('Admin/Components/page_guide') ?>
<section class="admin-panel">
    <?php foreach ($errors as $error): ?><p class="admin-error" role="alert"><?= esc($error) ?></p><?php endforeach ?>
    <form class="admin-search" method="get" action="<?= esc(url_to('admin.activity'), 'attr') ?>">
        <div class="admin-field"><label for="q">Cari aktivitas</label><input class="form-control" id="q" name="q" type="search" maxlength="80" placeholder="Nama admin atau isi aktivitas" value="<?= esc($filters['q'], 'attr') ?>"></div>
        <?php foreach (['from' => 'Dari tanggal (' . jm_timezone_code() . ')', 'to' => 'Sampai tanggal (' . jm_timezone_code() . ')'] as $key => $label): ?><div class="admin-field"><label for="<?= $key ?>"><?= $label ?></label><input class="form-control" type="date" id="<?= $key ?>" name="<?= $key ?>" value="<?= esc($filters[$key], 'attr') ?>"></div><?php endforeach ?>
        <button class="btn jm-btn jm-btn-primary" type="submit">Terapkan</button><a class="text-link" href="<?= esc(url_to('admin.activity'), 'attr') ?>">Reset</a>
    </form>
    <?php if ($rows === []): ?><p class="admin-empty"><?= $query === '' ? 'Belum ada aktivitas admin.' : 'Tidak ada aktivitas yang sesuai dengan filter.' ?></p><?php endif ?>
    <?php if ($rows !== []): ?><form method="post" action="<?= esc(site_url('admin/aktivitas/hapus') . $query, 'attr') ?>" data-selection="catatan">
    <?= csrf_field() ?>
    <?= $this->include('Admin/Components/selection_toolbar') ?>
    <ul class="admin-activity-list admin-activity-selectable">
        <?php foreach ($rows as $row): ?>
            <?php $date = new DateTimeImmutable($row['created_at'], new DateTimeZone('UTC')); ?>
            <li>
                <label class="admin-selection-check"><input data-select-item type="checkbox" name="activities[<?= (int) $row['id'] ?>]" value="1" aria-label="Pilih aktivitas: <?= esc($row['summary'] ?? $row['action'], 'attr') ?>"></label>
                <div class="admin-activity-entry"><div><strong><?= esc($row['admin_name']) ?></strong><p><?= esc($row['summary'] ?? $row['action']) ?></p></div>
                <time datetime="<?= esc($date->format(DATE_ATOM), 'attr') ?>"><?= esc($date->setTimezone(jm_timezone())->format('d/m/Y H:i')) ?> <?= esc(jm_timezone_code()) ?></time></div>
            </li>
        <?php endforeach ?>
    </ul>
    </form><?php endif ?>
    <?= $this->include('Admin/Components/pagination') ?>
</section>
<?= $this->endSection() ?>
