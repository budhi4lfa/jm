<?= $this->extend('Layouts/public') ?>
<?= $this->section('content') ?>
<?php
$featured = $promos[0] ?? null;
$banner = jm_media_url('bagian', $hero['image_key'] ?? null) ?? jm_media_url('promo', $featured['banner_key'] ?? null);
?>

<?= $this->include('Public/Components/promo_carousel') ?>

<?php if ($featured !== null): ?>
<section class="promo-highlight jm-section" aria-label="Promo pilihan">
    <div class="jm-container split-hero">
        <div><p class="section-eyebrow"><?= esc(jm_promo_period($featured)) ?></p><h2 class="section-title"><?= esc($featured['title']) ?></h2>
            <a class="btn jm-btn jm-btn-primary" href="<?= esc(url_to('public.promo', $featured['slug']), 'attr') ?>">Lihat penawaran</a></div>
        <?php if ($banner !== null): ?><figure class="hero-media"><img src="<?= esc($banner, 'attr') ?>" alt="" loading="lazy"></figure><?php endif ?>
    </div>
</section>
<?php endif ?>

<section class="jm-section" id="promo-aktif" aria-labelledby="active-promo-heading">
    <div class="jm-container">
        <?= jm_animated_title('h2', 'Promo Aktif', $titleAnimations['promos'] ?? \Config\TitleAnimation::DEFAULT, $titleAnimations['words']['promos'] ?? '', 'active-promo-heading', 'section-title') ?>
        <p class="active-promos-intro">Temukan penawaran yang sedang berlangsung. Lihat detail untuk informasi dan ketentuan setiap promo.</p>
        <?php if ($promos === []): ?>
            <div class="empty-state active-promos-empty"><span class="active-promos-empty-icon" aria-hidden="true"><i class="bi bi-tags"></i></span><p>Belum ada promo aktif saat ini.</p><p class="active-promos-empty-hint">Silakan kunjungi halaman ini kembali untuk melihat penawaran berikutnya.</p></div>
        <?php else: ?>
            <div class="jm-grid promo-grid active-promos-grid" data-promo-count="<?= count($promos) === 1 ? 'one' : (count($promos) === 2 ? 'two' : 'many') ?>">
                <?php foreach ($promos as $promo): ?>
                    <?php require APPPATH . 'Views/Public/Components/promo_card.php'; ?>
                <?php endforeach ?>
            </div>
        <?php endif ?>
    </div>
</section>
<?= $this->endSection() ?>
