<?= $this->extend('Layouts/admin') ?>
<?= $this->section('dashboard') ?>
<?php use App\Models\AdminModel; ?>
<header class="admin-heading admin-panel-head"><h1>Manajemen Akun Admin &amp; Hak Akses</h1><a class="btn jm-btn jm-btn-primary" href="#tambah-admin">Tambah admin</a></header>
<?= $this->setVar('guide', \Config\AdminGuide::page('accounts'))->include('Admin/Components/page_guide') ?>
<div class="admin-account-summary" aria-label="Jumlah akun berdasarkan peran">
    <div class="admin-panel"><strong><?= array_sum($counts) ?></strong><span>Total Akun Admin</span></div>
    <?php foreach (AdminModel::ROLES as $key => $label): ?><div class="admin-panel"><strong><?= $counts[$key] ?></strong><span><?= esc($label) ?></span></div><?php endforeach ?>
</div>
<div class="admin-account-panels">
<section class="admin-panel"><h2>Daftar Akun Admin Terdaftar</h2><form class="admin-search" method="get" action="<?= esc(site_url('admin/admin-users'), 'attr') ?>"><div class="admin-field"><label for="q">Cari nama atau email</label><input class="form-control" id="q" name="q" type="search" value="<?= esc($search, 'attr') ?>" maxlength="80"></div><div class="admin-field"><label for="filter-role">Peran</label><select class="form-select" id="filter-role" name="role"><option value="">Semua peran</option><?php foreach (AdminModel::ROLES as $key => $label): ?><option value="<?= esc($key, 'attr') ?>"<?= $role === $key ? ' selected' : '' ?>><?= esc($label) ?></option><?php endforeach ?></select></div><div class="admin-field"><label for="filter-active">Status</label><select class="form-select" id="filter-active" name="active"><option value="">Semua</option><option value="1"<?= $active === '1' ? ' selected' : '' ?>>Aktif</option><option value="0"<?= $active === '0' ? ' selected' : '' ?>>Nonaktif</option></select></div><button class="btn jm-btn jm-btn-primary" type="submit">Cari</button><a class="text-link" href="<?= esc(site_url('admin/admin-users'), 'attr') ?>">Reset</a></form>
    <p class="admin-muted">Nonaktifkan akun untuk mencabut akses. Identitas admin dipertahankan untuk riwayat dan catatan aktivitas.</p>
    <?php if ($rows === []): ?><p class="admin-empty">Tidak ada akun yang sesuai dengan filter.</p><?php else: ?>
    <div class="admin-table-scroll" tabindex="0" role="region" aria-label="Daftar admin"><table class="admin-table"><thead><tr><th>Nama</th><th>Email</th><th>Peran</th><th>Status</th><th>Tindakan</th></tr></thead><tbody>
        <?php foreach ($rows as $row): ?><tr><th scope="row"><?= esc($row['name']) ?><?= (int) $row['id'] === (int) $admin['id'] ? ' (Anda)' : '' ?></th><td><?= esc($row['email']) ?></td><td><?= esc(AdminModel::ROLES[$row['role']] ?? $row['role']) ?></td><td><span class="admin-badge <?= $row['is_active'] ? 'admin-tone-approved' : 'admin-tone-pending_review' ?>"><?= $row['is_active'] ? 'Aktif' : 'Nonaktif' ?></span></td><td><a class="text-link" href="<?= esc(site_url('admin/admin-users/edit/' . $row['id']), 'attr') ?>">Edit akun</a></td></tr><?php endforeach ?>
    </tbody></table></div><?php endif ?>
    <?= $this->include('Admin/Components/pagination') ?>
</section>
<?= view('Admin/Components/account_fields', ['row' => $createValues, 'errors' => $createErrors, 'admin' => $admin, 'inline' => true], ['saveData' => false]) ?>
</div>
<?= $this->endSection() ?>
