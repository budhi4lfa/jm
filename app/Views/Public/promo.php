<?= $this->extend('Layouts/public') ?>
<?= $this->section('content') ?>
<?php $banner = jm_media_url('promo', $promo['banner_key']); ?>

<article class="jm-section" aria-labelledby="promo-title">
    <div class="jm-container detail-container">
        <a class="text-link back-link" href="<?= esc(url_to('public.promos'), 'attr') ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> Semua promo</a>
        <header class="detail-heading">
            <span class="status-label"><span aria-hidden="true"></span>Aktif</span>
            <h1 id="promo-title"><?= esc($promo['title']) ?></h1>
            <p class="promo-period"><?= esc(jm_promo_period($promo)) ?></p>
        </header>
        <?php if ($banner !== null): ?>
            <img class="detail-banner" src="<?= esc($banner, 'attr') ?>" alt="Banner promo <?= esc($promo['title'], 'attr') ?>" width="960" height="540">
        <?php endif ?>
        <div class="detail-copy preserve-lines"><?= esc($promo['description']) ?></div>
    </div>
</article>
<?= $this->endSection() ?>
