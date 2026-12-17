<nav class="homepage-tabs" aria-label="Pengaturan Promo">
    <a href="<?= esc(site_url('admin/promo'), 'attr') ?>"<?= $resource === 'promo' ? ' aria-current="page"' : '' ?>>Daftar Promo</a>
    <a href="<?= esc(site_url('admin/promo/produk'), 'attr') ?>"<?= $resource === 'produk-promo' ? ' aria-current="page"' : '' ?>>Produk Promo</a>
    <a href="<?= esc(site_url('admin/promo/banner-carousel'), 'attr') ?>"<?= in_array($resource, ['banner-promo', 'pengaturan-carousel'], true) ? ' aria-current="page"' : '' ?>>Banner Carousel</a>
</nav>
