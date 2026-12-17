<?php
$banner = jm_media_url('promo', $promo['banner_key']);
$remaining = jm_promo_remaining($promo['ends_at']);
?>
<article class="surface-card promo-card active-promo-card" data-category="<?= esc(implode(' ', $promoSlugs[$promo['id']] ?? []), 'attr') ?>">
    <a class="card-visual promo-visual active-promo-visual" href="<?= esc(url_to('public.promo', $promo['slug']), 'attr') ?>" aria-label="Lihat promo <?= esc($promo['title'] . ', ' . $remaining['label'], 'attr') ?>" data-has-image="<?= $banner !== null ? '1' : '0' ?>">
        <span class="active-promo-fallback" aria-hidden="true"><i class="bi bi-tags"></i><span>Jember Mart</span></span>
        <?php if ($banner !== null): ?>
            <img src="<?= esc($banner, 'attr') ?>" alt="" loading="lazy" width="640" height="360">
        <?php endif ?>
        <span class="promo-remaining" data-urgent="<?= $remaining['urgent'] ? '1' : '0' ?>"><i class="bi bi-clock" aria-hidden="true"></i> <?= esc($remaining['label']) ?></span>
    </a>
    <div class="card-copy">
        <h3><a href="<?= esc(url_to('public.promo', $promo['slug']), 'attr') ?>"><?= esc($promo['title']) ?></a></h3>
        <p class="promo-period"><i class="bi bi-calendar3" aria-hidden="true"></i> <?= esc(jm_promo_period($promo)) ?></p>
        <p class="clamp-copy"><?= esc($promo['description']) ?></p>
        <?php if (isset($productSummary[$promo['id']])): ?><p class="promo-product-count"><i class="bi bi-basket2" aria-hidden="true"></i> <?= $productSummary[$promo['id']]['count'] ?> barang promo</p><?php endif ?>
        <a class="btn jm-btn active-promo-detail" href="<?= esc(url_to('public.promo', $promo['slug']), 'attr') ?>">Lihat detail <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
    </div>
</article>
