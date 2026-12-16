<?php
$cardBackground = jm_promo_card_background($offer);
$cardPreview = $cardPreview ?? false;
$cardImage = $cardPreview ? ($cardPreviewImage ?? null) : $cardBackground['image'];
if ($cardPreview && ($offer['card_background_mode'] ?? '') === 'photo' && $cardImage !== null) {
    $cardBackground['mode'] = 'photo';
}
?>
<article class="home-offer home-promo-card" data-background="<?= esc($cardBackground['mode'], 'attr') ?>"<?= $cardBackground['color'] !== null ? ' style="--promo-background:' . esc($cardBackground['color'], 'attr') . ';--promo-ink:' . $cardBackground['ink'] . '"' : '' ?>>
    <?php if ($cardPreview || $cardImage !== null): ?><img class="promo-card-photo"<?= $cardImage !== null ? ' src="' . esc($cardImage, 'attr') . '"' : '' ?> alt=""<?= $cardPreview ? '' : ' loading="lazy"' ?><?= $cardBackground['mode'] !== 'photo' ? ' hidden' : '' ?>><?php endif ?>
    <div class="promo-card-copy">
        <p class="offer-period"><?= esc($cardPreview ? ($cardPreviewPeriod ?? 'Periode promo') : jm_promo_period($offer)) ?></p>
        <h2><?= esc($offer['title'] ?: 'Judul promo') ?></h2>
        <a class="promo-card-button" href="<?= esc($cardPreview ? '#' : url_to('public.promo', $offer['slug']), 'attr') ?>"<?= $cardPreview ? ' tabindex="-1"' : '' ?>>Ambil Promo</a>
    </div>
</article>
