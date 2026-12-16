<?php
$navigation = [
    'home' => ['public.home', 'Beranda'],
    'promos' => ['public.promos', 'Promo'],
    'about' => ['public.about', 'Tentang Kami'],
    'services' => ['public.services', 'Layanan'],
    'status' => ['vendor.status', 'Cek Status'],
];
$logo = jm_media_url('logo', $profile['logo_key'] ?? null);
?>
<header class="site-header">
    <div class="jm-container header-inner">
        <a class="brand" href="<?= esc(url_to('public.home'), 'attr') ?>">
            <?php if ($logo !== null): ?>
                <img class="brand-symbol brand-image" src="<?= esc($logo, 'attr') ?>" alt="" width="40" height="40">
            <?php else: ?>
                <span class="brand-symbol" aria-hidden="true">JM</span>
            <?php endif ?>
            <span><?= esc($profile['display_name'] ?? 'Jember Mart') ?></span>
        </a>
        <button class="nav-toggle" type="button" aria-controls="public-nav" aria-expanded="false" hidden>
            <span class="nav-toggle-icon" aria-hidden="true"></span><span>Menu</span>
        </button>
        <nav id="public-nav" class="site-nav" aria-label="Navigasi utama">
            <?php foreach ($navigation as $key => [$route, $label]): ?>
                <a class="nav-item-link" href="<?= esc(url_to($route), 'attr') ?>"<?= $activePage === $key ? ' aria-current="page"' : '' ?>><?= esc($label) ?></a>
            <?php endforeach ?>
            <a class="btn jm-btn jm-btn-primary nav-vendor" href="<?= esc(url_to('public.vendor'), 'attr') ?>"<?= $activePage === 'vendor' ? ' aria-current="page"' : '' ?>>Ajukan Produk</a>
        </nav>
    </div>
</header>
