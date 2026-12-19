<?php
$tabs = ['homepage' => ['admin/homepage', 'Hero beranda'], 'bagian' => ['admin/homepage/bagian', 'Bagian halaman'], 'kategori' => ['admin/homepage/kategori', 'Kategori Produk'], 'produk' => ['admin/homepage/produk', 'Produk']];
$currentTab = $resource === 'homepage' && empty($heroEditor) ? 'bagian' : $resource;
$tabs['latar-produk'] = ['admin/homepage/latar-produk', 'Latar Produk'];
$tabs['judul-bagian'] = ['admin/homepage/judul-bagian', 'Judul Bagian'];
?>
<nav class="homepage-tabs" aria-label="Bagian editor Homepage">
    <?php foreach ($tabs as $key => [$path, $label]): ?>
        <a href="<?= esc(site_url($path), 'attr') ?>"<?= $currentTab === $key ? ' aria-current="page"' : '' ?>><?= esc($label) ?></a>
    <?php endforeach ?>
</nav>
