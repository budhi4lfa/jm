<?= $this->extend('Layouts/admin') ?>
<?= $this->section('dashboard') ?>
<?php
use App\Models\VendorApplicationModel;

$labels = ['total' => 'Total pengajuan'] + VendorApplicationModel::STATUS_LABELS;
$icons = ['total' => 'bi-inboxes', 'pending_review' => 'bi-clock', 'in_review' => 'bi-search', 'needs_revision' => 'bi-pencil-square', 'approved' => 'bi-check-circle', 'rejected' => 'bi-x-circle'];
$dashboardUrl = url_to('admin.dashboard');
$localDate = static fn (string $value): string => (new DateTimeImmutable($value, new DateTimeZone('UTC')))
    ->setTimezone(jm_timezone())->format('d/m/Y H:i') . ' ' . jm_timezone_code();
?>
<header class="admin-heading"><h1>Ringkasan</h1></header>
<?= $this->setVar('guide', \Config\AdminGuide::page('dashboard', ['admin' => $admin]))->include('Admin/Components/page_guide') ?>

<?php if ($canReview): ?>
    <section class="admin-stat-grid" aria-label="Jumlah pengajuan vendor">
        <?php foreach ($counts as $key => $count): ?>
            <a class="admin-stat" href="<?= esc($dashboardUrl . ($key === 'total' ? '' : '?status=' . $key) . '#pengajuan', 'attr') ?>">
                <div><strong><?= number_format($count, 0, ',', '.') ?></strong><span><?= esc($labels[$key]) ?></span></div>
                <span class="admin-stat-icon admin-tone-<?= esc($key, 'attr') ?>" aria-hidden="true"><i class="bi <?= esc($icons[$key], 'attr') ?>"></i></span>
            </a>
        <?php endforeach ?>
    </section>

    <section class="admin-panel" id="pengajuan" aria-labelledby="admin-applications-title">
        <div class="admin-panel-head"><h2 id="admin-applications-title">Manajemen Status Pengajuan Produk</h2><a class="text-link" href="<?= esc(url_to('admin.vendors'), 'attr') ?>">Kelola semua pengajuan</a></div>
        <form class="admin-search" action="<?= esc($dashboardUrl . '#pengajuan', 'attr') ?>" method="get">
            <div class="admin-field"><label for="application-search">Cari pengajuan</label><input class="form-control" id="application-search" name="q" type="search" maxlength="80" placeholder="Nomor registrasi atau nama usaha" value="<?= esc($search, 'attr') ?>"></div>
            <div class="admin-field"><label for="application-status">Status</label><select class="form-select" id="application-status" name="status">
                <option value="">Semua status</option>
                <?php foreach (VendorApplicationModel::STATUS_LABELS as $key => $label): ?><option value="<?= esc($key, 'attr') ?>"<?= $status === $key ? ' selected' : '' ?>><?= esc($label) ?></option><?php endforeach ?>
            </select></div>
            <button class="btn jm-btn jm-btn-primary" type="submit">Terapkan</button>
            <?php if ($status !== '' || $search !== ''): ?><a class="text-link" href="<?= esc($dashboardUrl . '#pengajuan', 'attr') ?>">Hapus filter</a><?php endif ?>
        </form>
        <?php if ($applications === []): ?>
            <p class="admin-empty"><?= $status === '' && $search === '' ? 'Belum ada pengajuan vendor.' : 'Tidak ada pengajuan yang cocok dengan filter.' ?></p>
        <?php else: ?>
            <div class="admin-table-scroll" tabindex="0" role="region" aria-label="Tabel pengajuan terbaru">
                <table class="admin-table">
                    <thead><tr><th scope="col">Nomor Registrasi</th><th scope="col">Perusahaan</th><th scope="col">Tanggal Pengajuan</th><th scope="col">Status</th><th scope="col">Tindakan</th></tr></thead>
                    <tbody>
                        <?php foreach ($applications as $row): ?>
                            <tr><th scope="row"><?= esc($row['registration_number']) ?></th><td><?= esc($row['company_name']) ?></td><td><?= esc($localDate($row['submitted_at'])) ?></td><td><span class="admin-badge admin-tone-<?= esc($row['status'], 'attr') ?>"><?= esc($labels[$row['status']] ?? 'Status pengajuan') ?></span></td><td><a class="text-link" href="<?= esc(url_to('admin.vendor.detail', $row['id']), 'attr') ?>">Tinjau</a></td></tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
        <?php endif ?>
    </section>
    <section class="admin-panel" aria-labelledby="admin-chart-title">
        <div class="admin-panel-head"><div><h2 id="admin-chart-title">Pengajuan per Bulan</h2><p class="admin-muted">Enam bulan terakhir · <?= esc(jm_timezone_code()) ?></p></div></div>
        <?php $chartMax = max(1, ...array_column($months, 'count')); ?>
        <ol class="admin-chart">
            <?php foreach ($months as $month): ?>
                <li>
                    <div class="admin-chart-track" aria-hidden="true"><span style="--admin-bar-height: <?= (int) round(100 * $month['count'] / $chartMax) ?>%"></span></div>
                    <span class="admin-chart-caption"><?= esc($month['label']) ?> <strong><?= (int) $month['count'] ?></strong></span>
                </li>
            <?php endforeach ?>
        </ol>
    </section>
<?php endif ?>

<?php if ($canEditContent): ?>
    <section class="admin-panel" id="konten" aria-labelledby="admin-content-title">
        <div class="admin-panel-head"><h2 id="admin-content-title">Konten Publik</h2></div>
        <div class="admin-content-grid">
            <?php foreach ($contentCounts as $label => $count): ?><div><strong><?= (int) $count ?></strong><span><?= esc($label) ?></span></div><?php endforeach ?>
        </div>
    </section>
<?php endif ?>

<?php if ($canViewActivity): ?>
<section class="admin-panel" id="aktivitas" aria-labelledby="admin-activity-title">
    <div class="admin-panel-head"><h2 id="admin-activity-title">Aktivitas Admin</h2><a class="text-link" href="<?= esc(url_to('admin.activity'), 'attr') ?>">Lihat semua</a></div>
    <?php if ($activities === []): ?><p class="admin-empty">Belum ada aktivitas admin.</p><?php endif ?>
    <ul class="admin-activity-list">
        <?php foreach ($activities as $activity): ?>
            <li><div><strong><?= esc($activity['admin_name']) ?></strong><p><?= esc($activity['summary'] ?? $activity['action']) ?></p></div><time datetime="<?= esc(str_replace(' ', 'T', $activity['created_at']) . 'Z', 'attr') ?>"><?= esc($localDate($activity['created_at'])) ?></time></li>
        <?php endforeach ?>
    </ul>
</section>
<?php endif ?>
<?= $this->endSection() ?>
