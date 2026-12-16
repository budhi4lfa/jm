<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
    <title><?= esc($title) ?> | Jember Mart</title>
    <link rel="stylesheet" href="<?= esc(base_url('assets/css/public.css'), 'attr') ?>">
</head>
<body><main class="jm-container jm-section">
    <p>Jember Mart · <?= (int) $statusCode ?></p><h1><?= esc($title) ?></h1><p class="hero-lead"><?= esc($message) ?></p>
    <p><a class="text-link" href="<?= esc(site_url('pengajuan-vendor'), 'attr') ?>">Buka pengajuan vendor</a> · <a class="text-link" href="<?= esc(site_url('admin/login'), 'attr') ?>">Masuk admin</a> · <a class="text-link" href="<?= esc(site_url(), 'attr') ?>">Beranda</a></p>
</main></body>
</html>
