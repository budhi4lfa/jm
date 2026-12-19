<?= $this->extend('Layouts/admin') ?>
<?= $this->section('dashboard') ?>
<header class="admin-heading"><a class="text-link" href="<?= esc(site_url('admin/admin-users'), 'attr') ?>">← Kembali ke daftar</a><h1><?= isset($row['id']) ? 'Edit' : 'Tambah' ?> Akun Admin</h1></header>
<?= $this->setVar('guide', \Config\AdminGuide::page('account-form', ['editing' => isset($row['id'])]))->include('Admin/Components/page_guide') ?>
<?php $this->setVar('inline', false) ?>
<?= $this->include('Admin/Components/account_fields') ?>
<?= $this->endSection() ?>
