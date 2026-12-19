<?= $this->extend('Layouts/public') ?>
<?= $this->section('content') ?>
<?php $banner = $promo['preview_banner_url'] ?? jm_media_url('promo', $promo['banner_key']); ?>

<article class="jm-section" aria-labelledby="promo-title">
    <div class="jm-container detail-container">
        <a class="text-link back-link" href="<?= esc(url_to('public.promos'), 'attr') ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> Semua promo</a>
        <header class="detail-heading">
            <?php $remaining = jm_promo_remaining($promo['ends_at']); ?>
            <p class="promo-detail-remaining"><span class="promo-remaining" data-urgent="<?= $remaining['urgent'] ? '1' : '0' ?>"><i class="bi bi-clock" aria-hidden="true"></i> <?= esc($remaining['label']) ?></span></p>
            <h1 id="promo-title"<?= jm_preview_edit(! empty($isHomepagePreview), 'promo', $promo, 'title') ?>><?= esc($promo['title']) ?></h1>
            <p class="promo-period"<?= jm_preview_edit(! empty($isHomepagePreview), 'promo', $promo, 'starts_at') ?>><?= esc(jm_promo_period($promo)) ?></p>
        </header>
        <?php if ($banner !== null || ! empty($promo['draft_banner_image'])): ?>
            <img class="detail-banner"<?= jm_preview_edit(! empty($isHomepagePreview), 'promo', $promo, 'banner_key') ?><?= $banner !== null ? ' src="' . esc($banner, 'attr') . '"' : '' ?> alt="Banner promo <?= esc($promo['title'], 'attr') ?>" width="960" height="540"<?= ! empty($promo['draft_banner_image']) ? ' data-draft-image' : '' ?>>
        <?php endif ?>
        <div class="detail-copy preserve-lines"<?= jm_preview_edit(! empty($isHomepagePreview), 'promo', $promo, 'description') ?>><?= esc($promo['description']) ?></div>
    </div>
</article>

<?php if ($products !== []): ?>
<section class="promo-products jm-section" id="barang-promo" aria-labelledby="promo-products-heading">
    <div class="jm-container">
        <h2 id="promo-products-heading" class="section-title"<?= jm_section_title_attrs(! empty($isHomepagePreview), 'promo_products') ?>><?= esc(jm_section_title('promo_products')) ?></h2>
        <p class="promo-products-intro"><?= count($products) ?> barang dengan harga khusus selama promo ini berlangsung.</p>
        <?php $filterSlugs = array_unique(array_column($products, 'category_slug')); $filterNoun = 'barang promo'; ?>
        <?php if (count($filterSlugs) > 1): require APPPATH . 'Views/Public/Components/promo_category_filter.php'; endif ?>
        <div class="promo-product-grid">
            <?php foreach ($products as $product): ?>
                <?php require APPPATH . 'Views/Public/Components/promo_product_card.php'; ?>
            <?php endforeach ?>
        </div>
    </div>
</section>
<?php endif ?>
<?= $this->endSection() ?>
