<?= $this->extend('Layouts/admin') ?>
<?= $this->section('dashboard') ?>
<?php use App\Models\VendorApplicationModel as Application; ?>
<header class="admin-heading admin-panel-head"><div><p class="admin-muted">Kemitraan Jember Mart</p><h1><?= $archived ? 'Arsip Pengajuan Vendor' : 'Pengajuan Vendor' ?></h1></div><?php if ($canManage): ?><div class="admin-actions"><a class="btn jm-btn jm-btn-secondary" href="<?= esc(url_to('admin.vendors') . ($archived ? '' : '?arsip=1'), 'attr') ?>"><?= $archived ? 'Daftar aktif' : 'Arsip' ?></a><a class="btn jm-btn jm-btn-primary" href="<?= esc(site_url('admin/pengajuan-vendor/tambah'), 'attr') ?>">Tambah pengajuan</a></div><?php endif ?></header>
<section class="admin-panel">
    <?php foreach ($errors as $error): ?><p class="admin-error" role="alert"><?= esc($error) ?></p><?php endforeach ?>
    <form class="admin-search" method="get">
        <?php if ($archived): ?><input type="hidden" name="arsip" value="1"><?php endif ?>
        <div class="admin-field"><label for="q">Cari pengajuan</label><input class="form-control" id="q" name="q" type="search" maxlength="80" placeholder="Registrasi, perusahaan, atau email" value="<?= esc($filters['q'], 'attr') ?>"></div>
        <div class="admin-field"><label for="status">Status</label><select class="form-select" id="status" name="status"><option value="">Semua status</option><?php foreach (Application::STATUS_LABELS as $key => $label): ?><option value="<?= esc($key, 'attr') ?>"<?= $filters['status'] === $key ? ' selected' : '' ?>><?= esc($label) ?></option><?php endforeach ?></select></div>
        <?php foreach (['from' => 'Dari tanggal (WIB)', 'to' => 'Sampai tanggal (WIB)'] as $key => $label): ?><div class="admin-field"><label for="<?= $key ?>"><?= $label ?></label><input class="form-control" type="date" id="<?= $key ?>" name="<?= $key ?>" value="<?= esc($filters[$key], 'attr') ?>"></div><?php endforeach ?>
        <button class="btn jm-btn jm-btn-primary" type="submit">Terapkan</button><a class="text-link" href="<?= esc(url_to('admin.vendors'), 'attr') ?>">Reset</a>
    </form>
    <?php if ($rows === []): ?><p class="admin-empty">Tidak ada pengajuan yang sesuai dengan filter.</p><?php else: ?>
        <?php if ($canManage && ! $archived): ?><form method="post" action="<?= esc(site_url('admin/pengajuan-vendor/hapus') . $query, 'attr') ?>" data-selection="pengajuan">
        <?= csrf_field() ?>
        <?= $this->include('Admin/Components/selection_toolbar') ?><?php endif ?>
        <div class="admin-table-scroll" tabindex="0" role="region" aria-label="Daftar pengajuan vendor"><table class="admin-table">
            <thead><tr><?php if ($canManage && ! $archived): ?><th><span class="visually-hidden">Pilih</span></th><?php endif ?><th>Nomor Registrasi</th><th>Perusahaan</th><th>Tanggal Pengajuan</th><th>Status</th><th>Tindakan</th></tr></thead>
            <tbody><?php foreach ($rows as $row): ?><tr>
                <?php if ($canManage && ! $archived): ?><td><label class="admin-selection-check"><input data-select-item type="checkbox" name="applications[<?= (int) $row['id'] ?>]" value="<?= (int) $row['version'] ?>" aria-label="Pilih pengajuan <?= esc($row['company_name'], 'attr') ?>"></label></td><?php endif ?>
                <th scope="row"><?= esc($row['registration_number']) ?></th><td><?= esc($row['company_name']) ?><small class="d-block admin-muted"><?= esc($row['email']) ?></small></td>
                <td><?= esc((new DateTimeImmutable($row['submitted_at'], new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('Asia/Jakarta'))->format('d/m/Y H:i')) ?> WIB</td>
                <td><span class="admin-badge admin-tone-<?= esc($row['status'], 'attr') ?>"><?= esc(Application::STATUS_LABELS[$row['status']]) ?></span></td>
                <td><div class="admin-actions"><a class="text-link" href="<?= esc(url_to('admin.vendor.detail', $row['id']), 'attr') ?>">Lihat detail</a><?php if ($canManage && ! $archived): ?><a class="text-link" href="<?= esc(site_url('admin/pengajuan-vendor/edit/' . $row['id']), 'attr') ?>">Edit</a><a class="text-link" href="<?= esc(site_url('admin/pengajuan-vendor/hapus/' . $row['id']), 'attr') ?>">Hapus</a><?php endif ?></div></td>
            </tr><?php endforeach ?></tbody>
        </table></div>
        <?php if ($canManage && ! $archived): ?></form><?php endif ?>
    <?php endif ?>
    <?= $this->include('Admin/Components/pagination') ?>
</section>
<?= $this->endSection() ?>
