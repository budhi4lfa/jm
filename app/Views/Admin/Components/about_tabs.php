<nav class="homepage-tabs" aria-label="Pengaturan Tentang Kami">
    <a href="<?= esc(site_url('admin/tentang'), 'attr') ?>"<?= $resource === 'tentang' ? ' aria-current="page"' : '' ?>>Profil Perusahaan</a>
    <a href="<?= esc(site_url('admin/tentang/cabang'), 'attr') ?>"<?= $resource === 'cabang' ? ' aria-current="page"' : '' ?>>Lokasi Cabang</a>
    <a href="<?= esc(url_to('public.about') . '#lokasi', 'attr') ?>" target="_blank" rel="noopener">Lihat lokasi di website ↗</a>
</nav>
