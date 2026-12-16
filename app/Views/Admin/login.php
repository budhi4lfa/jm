<?= $this->extend('Layouts/admin_login') ?>
<?= $this->section('login') ?>
<div class="admin-login-form">
    <h1>Masuk Admin</h1>
    <p class="admin-muted">Masuk dengan akun administrator Jember Mart.</p>
    <?php if ($notice = session()->getFlashdata('admin_notice')): ?><p class="admin-notice" role="status"><?= esc($notice) ?></p><?php endif ?>
    <?php if ($error !== null): ?><p class="admin-error" role="alert" id="admin-login-error"><?= esc($error) ?></p><?php endif ?>
    <form action="<?= esc(url_to('admin.login'), 'attr') ?>" method="post"<?= $error !== null ? ' aria-describedby="admin-login-error"' : '' ?>>
        <?= csrf_field() ?>
        <div class="admin-field">
            <label for="admin-email">Email administrator</label>
            <input class="form-control" id="admin-email" name="email" type="email" autocomplete="username" maxlength="254" value="<?= esc($email, 'attr') ?>" required>
        </div>
        <div class="admin-field">
            <label for="admin-password">Kata sandi</label>
            <div class="admin-password-field">
                <input class="form-control" id="admin-password" name="password" type="password" autocomplete="current-password" maxlength="72" required>
                <button class="admin-password-toggle" type="button" aria-controls="admin-password" aria-pressed="false" data-password-toggle hidden>Tampilkan</button>
            </div>
        </div>
        <button class="btn jm-btn jm-btn-primary" type="submit">Masuk ke dashboard <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
    </form>
    <a class="text-link" href="<?= esc(url_to('public.home'), 'attr') ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali ke website</a>
</div>
<?= $this->endSection() ?>
