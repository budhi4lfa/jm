<?php
$photo = jm_media_url('promo-produk', $product['image_key']);
$remaining = jm_promo_remaining($product['ends_at']);
$saving = jm_saving_percent((int) $product['normal_price'], (int) $product['promo_price']);
?>
<article class="promo-product" data-category="<?= esc($product['category_slug'], 'attr') ?>">
    <div class="promo-product-visual" data-has-image="<?= $photo !== null ? '1' : '0' ?>">
        <span class="promo-product-fallback" aria-hidden="true"><i class="bi bi-basket2"></i></span>
        <?php if ($photo !== null): ?><img src="<?= esc($photo, 'attr') ?>" alt="" loading="lazy" width="600" height="600"><?php endif ?>
        <?php if ($saving > 0): ?><span class="promo-product-saving">Hemat <?= $saving ?>%</span><?php endif ?>
    </div>
    <div class="promo-product-copy">
        <p class="promo-product-category"><?= esc($product['category_name']) ?></p>
        <h3><?= esc($product['name']) ?></h3>
        <?php if (trim($product['unit'] ?? '') !== ''): ?><p class="promo-product-unit"><?= esc($product['unit']) ?></p><?php endif ?>
        <div class="promo-product-prices">
            <del><span class="visually-hidden">Harga normal </span><?= esc(jm_rupiah((int) $product['normal_price'])) ?></del>
            <strong><span class="visually-hidden">Harga promo </span><?= esc(jm_rupiah((int) $product['promo_price'])) ?></strong>
        </div>
        <p class="promo-product-remaining" data-urgent="<?= $remaining['urgent'] ? '1' : '0' ?>"><i class="bi bi-clock" aria-hidden="true"></i> <?= esc($remaining['label']) ?></p>
    </div>
</article>
