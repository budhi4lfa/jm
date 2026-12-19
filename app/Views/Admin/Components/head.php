<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#b91830">
<title><?= esc($pageTitle) ?> | Jember Mart</title>
<link rel="icon" href="<?= esc(base_url('assets/images/jember-mart-icon.png'), 'attr') ?>">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.2/font/bootstrap-icons.min.css" integrity="sha384-nWN3KqaaVcbEsCjLSV+2jMjh62Iny/+mN3srM8TZeM8N6aj7eDl5wwYggjAJ4/sJ" crossorigin="anonymous">
<link rel="stylesheet" href="<?= esc(base_url('assets/css/public.css?v=' . filemtime(FCPATH . 'assets/css/public.css')), 'attr') ?>">
<link rel="stylesheet" href="<?= esc(base_url('assets/css/admin.css?v=' . filemtime(FCPATH . 'assets/css/admin.css')), 'attr') ?>">
<link rel="stylesheet" href="<?= esc(base_url('assets/css/preview-guide.css?v=' . filemtime(FCPATH . 'assets/css/preview-guide.css')), 'attr') ?>" data-preview-guide-style>
<script src="<?= esc(base_url('assets/js/preview-guide.js?v=' . filemtime(FCPATH . 'assets/js/preview-guide.js')), 'attr') ?>" defer></script>
<?php if (($resource ?? '') === 'promo'): ?>
<link rel="stylesheet" href="<?= esc(base_url('assets/css/promo-card.css?v=' . filemtime(FCPATH . 'assets/css/promo-card.css')), 'attr') ?>">
<script src="<?= esc(base_url('assets/js/promo-preview.js?v=' . filemtime(FCPATH . 'assets/js/promo-preview.js')), 'attr') ?>" defer></script>
<?php endif ?>
<script src="<?= esc(base_url('assets/js/admin.js?v=' . filemtime(FCPATH . 'assets/js/admin.js')), 'attr') ?>" defer></script>
<?php if (($resource ?? '') === 'banner-promo'): ?><script src="<?= esc(base_url('assets/js/promo-text-animation.js?v=' . filemtime(FCPATH . 'assets/js/promo-text-animation.js')), 'attr') ?>" defer></script><script src="<?= esc(base_url('assets/js/carousel-editor.js?v=' . filemtime(FCPATH . 'assets/js/carousel-editor.js')), 'attr') ?>" defer></script><?php endif ?>
<?php if ($pageTitle === 'Animasi Judul'): ?><script src="<?= esc(base_url('assets/js/title-animation-editor.js?v=' . filemtime(FCPATH . 'assets/js/title-animation-editor.js')), 'attr') ?>" defer></script><?php endif ?>
<?php if (($resource ?? '') === 'tentang'): ?><script src="<?= esc(base_url('assets/js/about-background.js?v=' . filemtime(FCPATH . 'assets/js/about-background.js')), 'attr') ?>" defer></script><?php endif ?>
<?php if (($resource ?? '') === 'latar-produk'): ?><script src="<?= esc(base_url('assets/js/products-background.js?v=' . filemtime(FCPATH . 'assets/js/products-background.js')), 'attr') ?>" defer></script><?php endif ?>
<?php if (($resource ?? '') === 'judul-bagian'): ?><script src="<?= esc(base_url('assets/js/section-titles.js?v=' . filemtime(FCPATH . 'assets/js/section-titles.js')), 'attr') ?>" defer></script><?php endif ?>
<script src="<?= esc(base_url('assets/js/homepage-preview.js?v=' . filemtime(FCPATH . 'assets/js/homepage-preview.js')), 'attr') ?>" defer></script>
<script src="<?= esc(base_url('assets/js/preview-controls.js?v=' . filemtime(FCPATH . 'assets/js/preview-controls.js')), 'attr') ?>" defer></script>
