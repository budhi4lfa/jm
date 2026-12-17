<!doctype html>
<html lang="id">
<head>
    <?php $pageTitle = 'Masuk Admin'; require APPPATH . 'Views/Admin/Components/head.php'; ?>
</head>
<body<?= empty($formPage) ? '' : ' data-form-page="' . esc($formPage, 'attr') . '"' ?>>
    <div class="admin-login-layout">
        <aside class="admin-login-brand">
            <a class="brand" href="<?= esc(url_to('public.home'), 'attr') ?>"><span class="brand-symbol" aria-hidden="true">JM</span> Jember Mart</a>
            <div>
                <h2>Pusat Akses Kontrol</h2>
                <p>Pantau pengajuan vendor dan aktivitas terbaru sesuai hak akses akun Anda.</p>
                <ul class="admin-login-benefits">
                    <li><i class="bi bi-shield-check" aria-hidden="true"></i> Hak akses bertingkat</li>
                    <li><i class="bi bi-layout-text-window" aria-hidden="true"></i> Editor konten website</li>
                    <li><i class="bi bi-clipboard-check" aria-hidden="true"></i> Pantau status pengajuan</li>
                </ul>
            </div>
        </aside>
        <main class="admin-login-main">
            <?= $this->renderSection('login') ?>
        </main>
    </div>
</body>
</html>
