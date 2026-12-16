<?= $this->extend('Layouts/admin') ?>
<?= $this->section('dashboard') ?>
<header class="admin-heading"><a class="text-link" href="<?= esc(site_url('admin/admin-users'), 'attr') ?>">← Kembali ke daftar</a><h1><?= isset($row['id']) ? 'Edit' : 'Tambah' ?> Akun Admin</h1></header>
<?= view('Admin/Components/account_fields', ['row' => $row, 'errors' => $errors, 'admin' => $admin, 'inline' => false], ['saveData' => false]) ?>
<?= $this->endSection() ?>
