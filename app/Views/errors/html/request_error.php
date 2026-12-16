<?php
helper('url');
$isAdminPage = preg_match('~(?:\A|/)admin(?:/|\z)~', trim(service('request')->getUri()->getPath(), '/')) === 1;
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
    <title><?= esc($title) ?> | Jember Mart</title>
    <link rel="icon" href="<?= esc(base_url('assets/images/jember-mart-icon.png'), 'attr') ?>">
    <link rel="stylesheet" href="<?= esc(base_url('assets/css/public.css?v=' . filemtime(FCPATH . 'assets/css/public.css')), 'attr') ?>">
</head>
<body class="public-site">
<header class="error-header"><div class="jm-container"><a class="brand" href="<?= esc(site_url(), 'attr') ?>"><span class="brand-symbol" aria-hidden="true">JM</span><span>Jember Mart</span></a></div></header>
<main class="jm-container jm-section error-page">
    <p class="error-code"><?= (int) $statusCode ?></p>
    <h1><?= esc($title) ?></h1>
    <p class="hero-lead"><?= esc($message) ?></p>
    <div class="button-row">
        <?php if ($isAdminPage): ?><a class="jm-btn jm-btn-primary" href="<?= esc(site_url('admin/login'), 'attr') ?>">Masuk admin</a><?php endif ?>
        <a class="jm-btn <?= $isAdminPage ? 'jm-btn-secondary' : 'jm-btn-primary' ?>" href="<?= esc(site_url(), 'attr') ?>">Kembali ke Beranda</a>
    </div>
    <?php if (! $isAdminPage): ?>
        <nav class="error-links" aria-label="Halaman lain">
            <a href="<?= esc(site_url('promo'), 'attr') ?>">Promo</a>
            <a href="<?= esc(site_url('layanan'), 'attr') ?>">Layanan</a>
            <a href="<?= esc(site_url('tentang'), 'attr') ?>">Tentang Kami</a>
            <a href="<?= esc(site_url('pengajuan-vendor'), 'attr') ?>">Pengajuan Vendor</a>
            <a href="<?= esc(site_url('cek-status'), 'attr') ?>">Cek Status</a>
        </nav>
    <?php endif ?>
</main></body>
</html>
