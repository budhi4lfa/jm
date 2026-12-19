<?php use App\Models\AdminModel; ?>
<!doctype html>
<html lang="id">
<head>
    <?php $pageTitle = $pageTitle ?? 'Dashboard Admin'; require APPPATH . 'Views/Admin/Components/head.php'; ?>
</head>
<body class="admin-body"<?= empty($formPage) ? '' : ' data-form-page="' . esc($formPage, 'attr') . '"' ?>>
    <?= $this->include('Admin/Components/preview_edit_info') ?>
    <a class="skip-link" href="#admin-content">Ke konten utama</a>
    <div class="admin-layout">
        <?= $this->include('Admin/Components/sidebar') ?>
        <div class="admin-workspace">
            <header class="admin-topbar">
                <div class="admin-topbar-title">
                    <button class="btn jm-btn jm-btn-secondary admin-menu-toggle" type="button" aria-controls="admin-sidebar" aria-expanded="false" data-admin-menu hidden>Menu</button>
                    <span><?= esc($pageTitle) ?></span>
                </div>
                <div class="admin-account">
                    <div><strong><?= esc($admin['name']) ?></strong><span><?= esc(AdminModel::ROLES[$admin['role']]) ?></span></div>
                    <form action="<?= esc(url_to('admin.logout'), 'attr') ?>" method="post">
                        <?= csrf_field() ?>
                        <button class="btn jm-btn jm-btn-secondary" type="submit"><i class="bi bi-box-arrow-right" aria-hidden="true"></i> Keluar</button>
                    </form>
                </div>
            </header>
            <main id="admin-content" class="admin-content" tabindex="-1">
                <?php if ($notice = session()->getFlashdata('admin_notice')): ?><p class="admin-notice" role="status"><?= esc($notice) ?></p><?php endif ?>
                <?php if ($error = session()->getFlashdata('admin_error')): ?><p class="admin-error" role="alert"><?= esc($error) ?></p><?php endif ?>
                <?= $this->renderSection('dashboard') ?>
            </main>
        </div>
    </div>
</body>
</html>
