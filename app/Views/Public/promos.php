<?= $this->extend('Layouts/public') ?>
<?= $this->section('content') ?>
<?= $this->include('Public/Components/promo_carousel') ?>

<section class="jm-section" id="promo-aktif" aria-labelledby="active-promo-heading">
    <div class="jm-container">
        <div class="promo-heading">
            <h2 id="active-promo-heading" class="section-title">Promo Aktif</h2>
            <?php if ($promoProducts !== []): ?><a class="promo-jump" href="#produk-promo">Lihat <?= count($promoProducts) ?> produk harga promo <i class="bi bi-arrow-down" aria-hidden="true"></i></a><?php endif ?>
        </div>
        <p class="active-promos-intro">Temukan penawaran yang sedang berlangsung. Lihat detail untuk informasi dan ketentuan setiap promo.</p>
        <?php if ($promos === []): ?>
            <div class="empty-state active-promos-empty"><span class="active-promos-empty-icon" aria-hidden="true"><i class="bi bi-tags"></i></span><p>Belum ada promo aktif saat ini.</p><p class="active-promos-empty-hint">Silakan kunjungi halaman ini kembali untuk melihat penawaran berikutnya.</p></div>
        <?php else: $categorySlugs = array_column($categories, 'slug', 'id'); ?>
            <?= view('Public/Components/promo_category_filter', ['filterItems' => $promos, 'filterNoun' => 'promo', 'categories' => $categories], ['saveData' => false]) ?>
            <div class="jm-grid promo-grid active-promos-grid" data-promo-count="<?= [1 => 'one', 2 => 'two', 4 => 'four'][count($promos)] ?? 'many' ?>">
                <?php foreach ($promos as $promo): ?>
                    <?php require APPPATH . 'Views/Public/Components/promo_card.php'; ?>
                <?php endforeach ?>
            </div>
        <?php endif ?>
    </div>
</section>

<?php if ($promoProducts !== []): ?>
<section class="promo-products jm-section" id="produk-promo" aria-labelledby="promo-products-heading">
    <div class="jm-container">
        <h2 id="promo-products-heading" class="section-title">Produk Promo</h2>
        <p class="promo-products-intro">Harga khusus selama periode promo. Bandingkan langsung dengan harga normalnya.</p>
        <?= view('Public/Components/promo_category_filter', ['filterItems' => $promoProducts, 'filterNoun' => 'produk promo', 'categories' => $categories], ['saveData' => false]) ?>
        <div class="promo-product-grid">
            <?php foreach ($promoProducts as $product): ?>
                <?php require APPPATH . 'Views/Public/Components/promo_product_card.php'; ?>
            <?php endforeach ?>
        </div>
    </div>
</section>
<?php endif ?>
<?= $this->endSection() ?>
