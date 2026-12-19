<?php
$company = $profile['display_name'] ?? 'Jember Mart';
$favicon = jm_media_url('logo', $profile['logo_key'] ?? null) ?? base_url('assets/images/jember-mart-icon.png');
$isIndexable = in_array($activePage, ['home', 'promos', 'about', 'services', 'vendor', 'privacy'], true) && empty($isHomepagePreview);
$description = jm_meta_text($metaDescription ?? match ($activePage) {
    'promos' => 'Promo ' . $company . ' yang sedang berlangsung, lengkap dengan periode dan rinciannya.',
    'services' => 'Layanan ' . $company . ' dan panduan empat tahap pengajuan vendor.',
    'vendor' => 'Ajukan produk atau layanan untuk kerja sama dengan ' . $company . ' secara online.',
    'privacy' => 'Data yang diterima website ' . $company . ' dan cara data itu digunakan.',
    default => trim($profile['description'] ?? '') ?: 'Kategori produk, promo, lokasi, dan pengajuan vendor ' . $company . '.',
});
$shareImage = $metaImage ?? jm_media_url('logo', $profile['logo_key'] ?? null) ?? base_url('assets/images/ritel-ilustrasi.webp');
?>
<!doctype html>
<html lang="id"<?= ! empty($isHomepagePreview) ? ' class="homepage-preview-document"' : '' ?>>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#b91830">
    <title><?= esc($pageTitle) ?> | <?= esc($company) ?></title>
    <?php if ($isIndexable): ?>
    <meta name="description" content="<?= esc($description, 'attr') ?>">
    <link rel="canonical" href="<?= esc(current_url(), 'attr') ?>">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="id_ID">
    <meta property="og:site_name" content="<?= esc($company, 'attr') ?>">
    <meta property="og:title" content="<?= esc($pageTitle . ' | ' . $company, 'attr') ?>">
    <meta property="og:description" content="<?= esc($description, 'attr') ?>">
    <meta property="og:url" content="<?= esc(current_url(), 'attr') ?>">
    <meta property="og:image" content="<?= esc($shareImage, 'attr') ?>">
    <?php endif ?>
    <link rel="icon" href="<?= esc($favicon, 'attr') ?>">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.2/font/bootstrap-icons.min.css" integrity="sha384-nWN3KqaaVcbEsCjLSV+2jMjh62Iny/+mN3srM8TZeM8N6aj7eDl5wwYggjAJ4/sJ" crossorigin="anonymous">
    <link rel="stylesheet" href="<?= esc(base_url('assets/css/public.css?v=' . filemtime(FCPATH . 'assets/css/public.css')), 'attr') ?>">
    <?php if ($activePage === 'promos'): ?><link rel="stylesheet" href="<?= esc(base_url('assets/css/promo-carousel.css?v=' . filemtime(FCPATH . 'assets/css/promo-carousel.css')), 'attr') ?>"><script src="<?= esc(base_url('assets/js/promo-text-animation.js?v=' . filemtime(FCPATH . 'assets/js/promo-text-animation.js')), 'attr') ?>" defer></script><script src="<?= esc(base_url('assets/js/promo-carousel.js?v=' . filemtime(FCPATH . 'assets/js/promo-carousel.js')), 'attr') ?>" defer></script><?php endif ?>
    <?php if ($activePage === 'home'): ?><link rel="stylesheet" href="<?= esc(base_url('assets/css/promo-card.css?v=' . filemtime(FCPATH . 'assets/css/promo-card.css')), 'attr') ?>"><?php endif ?>
    <?php if ($activePage === 'home'): ?><link rel="stylesheet" href="<?= esc(base_url('assets/css/product-cards.css?v=' . filemtime(FCPATH . 'assets/css/product-cards.css')), 'attr') ?>"><link rel="stylesheet" href="<?= esc(base_url('assets/css/promo-products.css?v=' . filemtime(FCPATH . 'assets/css/promo-products.css')), 'attr') ?>"><?php if (empty($isHomepagePreview)): ?><script src="<?= esc(base_url('assets/js/product-cards.js?v=' . filemtime(FCPATH . 'assets/js/product-cards.js')), 'attr') ?>" defer></script><?php endif ?><?php endif ?>
    <?php if ($activePage === 'promos'): ?><link rel="stylesheet" href="<?= esc(base_url('assets/css/active-promos.css?v=' . filemtime(FCPATH . 'assets/css/active-promos.css')), 'attr') ?>"><script src="<?= esc(base_url('assets/js/active-promos.js?v=' . filemtime(FCPATH . 'assets/js/active-promos.js')), 'attr') ?>" defer></script><link rel="stylesheet" href="<?= esc(base_url('assets/css/promo-products.css?v=' . filemtime(FCPATH . 'assets/css/promo-products.css')), 'attr') ?>"><script src="<?= esc(base_url('assets/js/promo-filter.js?v=' . filemtime(FCPATH . 'assets/js/promo-filter.js')), 'attr') ?>" defer></script><?php endif ?>
    <?php if (empty($isHomepagePreview)): ?><script src="<?= esc(base_url('assets/js/public.js?v=' . filemtime(FCPATH . 'assets/js/public.js')), 'attr') ?>" defer></script><?php endif ?>
    <?php if ($activePage === 'services' && empty($isHomepagePreview)): ?><script src="<?= esc(base_url('assets/js/vendor-guide.js?v=' . filemtime(FCPATH . 'assets/js/vendor-guide.js')), 'attr') ?>" defer></script><?php endif ?>
    <?php if ($activePage === 'services'): ?><link rel="stylesheet" href="<?= esc(base_url('assets/css/services-list.css?v=' . filemtime(FCPATH . 'assets/css/services-list.css')), 'attr') ?>"><?php if (empty($isHomepagePreview)): ?><script src="<?= esc(base_url('assets/js/services-list.js?v=' . filemtime(FCPATH . 'assets/js/services-list.js')), 'attr') ?>" defer></script><?php endif ?><?php endif ?>
    <?php if (in_array($activePage, ['vendor', 'status', 'services', 'receipt'], true)): ?>
        <link rel="stylesheet" href="<?= esc(base_url('assets/css/vendor.css?v=' . filemtime(FCPATH . 'assets/css/vendor.css')), 'attr') ?>">
        <script src="<?= esc(base_url('assets/js/vendor.js?v=' . filemtime(FCPATH . 'assets/js/vendor.js')), 'attr') ?>" defer></script>
    <?php endif ?>
</head>
<body class="public-site page-<?= esc($activePage, 'attr') ?>"<?= empty($formPage) ? '' : ' data-form-page="' . esc($formPage, 'attr') . '"' ?>>
    <a class="skip-link" href="#main-content">Ke konten utama</a>
    <?= $this->include('Public/Components/navbar') ?>
    <main id="main-content" tabindex="-1">
        <?= $this->renderSection('content') ?>
    </main>
    <?= $this->include('Public/Components/footer') ?>
</body>
</html>
