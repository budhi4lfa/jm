<?php if (! empty($slides)): ?>
<div class="admin-form-note" role="alert">
    <strong>Masih dipakai <?= count($slides) ?> slide di Banner Carousel</strong>
    <ul><?php foreach ($slides as $slide): ?><li><?= esc($slide) ?></li><?php endforeach ?></ul>
    <p class="admin-muted">Jika promo dihapus, tombol pada slide ini berubah menjadi "Jelajahi" dan membuka daftar promo. Anda bisa mengganti tujuannya lebih dulu di <a class="text-link" href="<?= esc(site_url('admin/promo/banner-carousel'), 'attr') ?>">Banner Carousel</a>.</p>
</div>
<?php endif ?>
