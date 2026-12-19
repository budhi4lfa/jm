<?php
$promoBannerPreview = $promoBannerPreview ?? false;
$banner = $promoBannerPreview ? null : jm_media_url('promo', $promo['banner_key']);
$promoUrl = $promoBannerPreview ? '#' : url_to('public.promo', $promo['slug']);
$latestBackground = jm_promo_card_background($promo);
$latestPhoto = $promoBannerPreview ? ($cardPreviewImage ?? null) : $latestBackground['image'];
if ($promoBannerPreview && ($promo['card_background_mode'] ?? '') === 'photo' && $latestPhoto !== null) {
    $latestBackground['mode'] = 'photo';
}
?>
<article class="latest-promo-banner">
    <div class="latest-promo-copy home-promo-card"<?= jm_preview_edit(! empty($isHomepagePreview) || $promoBannerPreview, 'promo', $promo, 'card_background_mode') ?> data-background="<?= esc($latestBackground['mode'], 'attr') ?>"<?= $latestBackground['color'] !== null ? ' style="--promo-background:' . esc($latestBackground['color'], 'attr') . ';--promo-ink:' . $latestBackground['ink'] . '"' : '' ?>>
        <?php if ($promoBannerPreview || $latestPhoto !== null): ?><img class="promo-card-photo"<?= $latestPhoto !== null ? ' src="' . esc($latestPhoto, 'attr') . '"' : '' ?> alt=""<?= $promoBannerPreview ? '' : ' loading="lazy"' ?><?= $latestBackground['mode'] !== 'photo' ? ' hidden' : '' ?>><?php endif ?>
        <div class="promo-card-copy">
        <h3<?= jm_preview_edit(! empty($isHomepagePreview) || $promoBannerPreview, 'promo', $promo, 'title') ?>><?= esc($promo['title'] ?: 'Judul promo') ?></h3>
        <p class="latest-promo-summary clamp-copy"<?= jm_preview_edit(! empty($isHomepagePreview) || $promoBannerPreview, 'promo', $promo, 'description') ?>><?= esc($promo['description']) ?></p>
        <p class="latest-promo-period"<?= jm_preview_edit(! empty($isHomepagePreview) || $promoBannerPreview, 'promo', $promo, 'starts_at') ?>><?= esc($promoBannerPreview ? $cardPreviewPeriod : jm_promo_period($promo)) ?></p>
        <a class="latest-promo-button"<?= jm_preview_edit(! empty($isHomepagePreview) || $promoBannerPreview, 'promo', $promo, 'title') ?> href="<?= esc($promoUrl, 'attr') ?>"<?= $promoBannerPreview ? ' tabindex="-1"' : '' ?>>Lihat Promo</a>
        </div>
    </div>
    <?php if ($banner !== null): ?>
        <a class="latest-promo-media"<?= jm_preview_edit(! empty($isHomepagePreview), 'promo', $promo, 'banner_key') ?> href="<?= esc($promoUrl, 'attr') ?>" aria-label="Lihat promo <?= esc($promo['title'], 'attr') ?>">
            <img src="<?= esc($banner, 'attr') ?>" alt="" loading="lazy" width="1200" height="788">
        </a>
    <?php endif ?>
</article>
