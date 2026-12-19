<?= $this->extend('Layouts/public') ?>
<?= $this->section('content') ?>
<?= $this->include('Public/Components/promo_carousel') ?>

<section class="jm-section" id="promo-aktif" aria-labelledby="active-promo-heading">
    <div class="jm-container">
        <h2 id="active-promo-heading" class="section-title"<?= jm_section_title_attrs(! empty($isHomepagePreview), 'promo_active') ?>><?= esc(jm_section_title('promo_active')) ?></h2>
        <p class="active-promos-intro"<?= jm_section_title_attrs(! empty($isHomepagePreview), 'promo_active_intro') ?>><?= esc(jm_section_title('promo_active_intro')) ?></p>
        <?php if ($promos === []): ?>
            <div class="empty-state active-promos-empty"><span class="active-promos-empty-icon" aria-hidden="true"><i class="bi bi-tags"></i></span><p>Belum ada promo aktif saat ini.</p><p class="active-promos-empty-hint">Silakan kunjungi halaman ini kembali untuk melihat penawaran berikutnya.</p></div>
        <?php else:
            // A promo is found by its own category and by the categories of its products.
            $categorySlugs = array_column($categories, 'slug', 'id');
            $promoSlugs = [];
            foreach ($promos as $promo) {
                $promoSlugs[$promo['id']] = array_values(array_unique(array_filter([$categorySlugs[$promo['category_id'] ?? 0] ?? null, ...$productSummary[$promo['id']]['categories'] ?? []])));
            }
        ?>
            <?php $filterSlugs = array_merge(...array_values($promoSlugs)); $filterNoun = 'promo'; require APPPATH . 'Views/Public/Components/promo_category_filter.php'; ?>
            <div class="jm-grid promo-grid active-promos-grid" data-promo-count="<?= [1 => 'one', 2 => 'two', 4 => 'four'][count($promos)] ?? 'many' ?>">
                <?php foreach ($promos as $promo): ?>
                    <?php require APPPATH . 'Views/Public/Components/promo_card.php'; ?>
                <?php endforeach ?>
            </div>
        <?php endif ?>
    </div>
</section>
<?= $this->endSection() ?>
