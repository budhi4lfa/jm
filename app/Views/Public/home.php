<?= $this->extend('Layouts/public') ?>
<?= $this->section('content') ?>
<?php
$heroImage = $hero['preview_image_url'] ?? jm_media_url('bagian', $hero['image_key'] ?? null);
$company = $profile['display_name'] ?? 'Jember Mart';
$home = url_to('public.home');
?>

<section class="blend-hero home-hero" aria-labelledby="home-heading">
    <div class="hero-copy">
        <?= jm_animated_title('h1', $hero['title'] ?? $company, $titleAnimations['home'] ?? \Config\TitleAnimation::DEFAULT, $titleAnimations['words']['home'] ?? 'Mart', 'home-heading') ?>
        <p class="hero-lead preserve-lines"><?= esc($hero['body'] ?? 'Jelajahi kategori produk, lihat promo aktif, dan pelajari cara mengajukan kerja sama.') ?></p>
        <div class="button-row">
            <a class="btn jm-btn jm-btn-primary" href="<?= esc(jm_cta_url($hero['cta_url'] ?? null) ?? url_to('public.services'), 'attr') ?>"><?= esc(trim($hero['cta_label'] ?? '') ?: 'Lihat layanan') ?></a>
            <a class="btn jm-btn jm-btn-secondary" href="<?= esc(url_to('public.vendor'), 'attr') ?>">Ajukan Produk <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
        </div>
    </div>
    <figure class="blend-media">
        <img src="<?= esc($heroImage ?? base_url('assets/images/ritel-ilustrasi.webp'), 'attr') ?>" alt="<?= $heroImage === null ? 'Ilustrasi kegiatan ritel Jember Mart' : 'Banner beranda ' . esc($company, 'attr') ?>" width="1440" height="960" fetchpriority="high"<?= ! empty($hero['draft_image']) ? ' data-draft-image' : '' ?>>
    </figure>
</section>

<section class="jm-section category-section" aria-labelledby="categories-heading">
    <div class="jm-container">
        <div class="section-header">
            <h2 id="categories-heading" class="section-title">Kategori Produk</h2>
            <?php if ($selectedCategory !== null): ?><a class="text-link" href="<?= esc($home . '#produk', 'attr') ?>">Lihat produk pilihan <i class="bi bi-arrow-right" aria-hidden="true"></i></a><?php endif ?>
        </div>
        <?php if ($categories === []): ?>
            <p class="empty-state">Kategori produk belum tersedia.</p>
        <?php else: ?>
            <div class="jm-grid category-grid">
                <?php foreach ($categories as $category): ?>
                    <?php
                    $categoryImage = $category['preview_image_url'] ?? jm_media_url('kategori', $category['image_key']);
                    $categoryIcon = match (strtolower($category['slug'])) {
                        'makanan', 'sembako', 'makanan-ringan', 'camilan' => 'bi-basket2',
                        'minuman', 'susu', 'kopi', 'teh' => 'bi-cup-straw',
                        'makeup', 'make-up', 'kosmetik', 'kecantikan' => 'bi-stars',
                        'rumah-tangga', 'perlengkapan-rumah', 'kebutuhan-rumah' => 'bi-house',
                        default => 'bi-grid',
                    };
                    ?>
                    <a class="category-card" href="<?= esc($home . '?kategori=' . rawurlencode($category['slug']) . '#produk', 'attr') ?>"<?= $selectedCategory !== null && $selectedCategory['slug'] === $category['slug'] ? ' aria-current="true"' : '' ?>>
                        <span class="category-visual" aria-hidden="true">
                            <i class="bi <?= esc($categoryIcon, 'attr') ?> category-fallback"></i>
                            <?php if ($categoryImage !== null || ! empty($category['draft_image'])): ?>
                                <img<?= $categoryImage !== null ? ' src="' . esc($categoryImage, 'attr') . '"' : '' ?> alt="" loading="lazy" width="480" height="320"<?= ! empty($category['draft_image']) ? ' data-draft-image' : '' ?>>
                            <?php endif ?>
                        </span>
                        <span class="category-name"><span class="category-label"><?= esc($category['name']) ?></span><span class="category-arrow" aria-hidden="true"><i class="bi bi-arrow-right"></i></span></span>
                    </a>
                <?php endforeach ?>
            </div>
        <?php endif ?>
    </div>
</section>

<?php
$productBackground = jm_products_section_background($productsBackground ?? []);
$productBackgroundImage = $productsBackground['preview_image_url'] ?? $productBackground['image'];
?>
<section class="jm-section products-section" id="produk" aria-labelledby="products-heading" data-products-background="<?= esc($productBackground['mode'], 'attr') ?>"<?= $productBackground['color'] !== null ? ' style="--products-background:' . esc($productBackground['color'], 'attr') . ';--products-ink:' . $productBackground['ink'] . '"' : '' ?>>
    <?php if ($productBackground['mode'] === 'photo'): ?><img class="products-section-photo"<?= $productBackgroundImage !== null ? ' src="' . esc($productBackgroundImage, 'attr') . '"' : '' ?> alt="" loading="lazy" width="1920" height="1080"<?= ! empty($productsBackground['draft_image']) ? ' data-draft-image' : '' ?>><?php endif ?>
    <div class="jm-container">
        <p class="section-eyebrow">Produk</p>
        <h2 id="products-heading" class="section-title"><?= esc($selectedCategory['name'] ?? 'Produk Terbaru') ?></h2>
        <?php
        // Inside a category, products in a running promo come first. After the promo they return to the list below.
        $promoProducts = $selectedCategory === null ? [] : array_filter($products, static fn (array $product): bool => isset($product['promo_slug']));
        $products = array_diff_key($products, $promoProducts);
        $showDescription = true;
        ?>
        <?php if ($promoProducts !== []): ?>
            <h3 class="products-subheading">Sedang Promo</h3>
            <div class="promo-product-grid">
                <?php foreach ($promoProducts as $product): ?>
                    <?php require APPPATH . 'Views/Public/Components/promo_product_card.php'; ?>
                <?php endforeach ?>
            </div>
            <?php if ($products !== []): ?><h3 class="products-subheading">Produk Lainnya</h3><?php endif ?>
        <?php endif ?>
        <?php if ($products === [] && $promoProducts === []): ?>
            <p class="empty-state"><?= $selectedCategory === null ? 'Produk pilihan belum tersedia.' : 'Belum ada produk aktif dalam kategori ini.' ?></p>
        <?php elseif ($products !== [] && $selectedCategory !== null): ?>
            <div class="promo-product-grid">
                <?php foreach ($products as $product): ?>
                    <?php require APPPATH . 'Views/Public/Components/promo_product_card.php'; ?>
                <?php endforeach ?>
            </div>
        <?php elseif ($products !== []): ?>
            <div class="jm-grid product-grid" data-product-count="<?= count($products) === 1 ? 'one' : (count($products) === 2 ? 'two' : 'many') ?>">
                <?php foreach ($products as $product): ?>
                    <?php require APPPATH . 'Views/Public/Components/product_card.php'; ?>
                <?php endforeach ?>
            </div>
        <?php endif ?>
    </div>
</section>

<?= $this->include('Public/Components/strengths') ?>
<section class="jm-section" id="promo-terbaru" aria-labelledby="latest-promo-heading">
    <div class="jm-container">
        <div class="section-header"><h2 class="section-title" id="latest-promo-heading">Promo Terbaru</h2><a class="text-link" href="<?= esc(url_to('public.promos'), 'attr') ?>">Lihat Semua Promo <i class="bi bi-arrow-right" aria-hidden="true"></i></a></div>
        <?php if ($promos === []): ?><p class="empty-state">Belum ada promo yang sedang berlangsung. Kunjungi kembali untuk melihat penawaran terbaru.</p>
        <?php else: ?>
            <div class="latest-promo-list">
                <?php foreach (array_slice($promos, 0, 4) as $promo): ?><?php require APPPATH . 'Views/Public/Components/promo_banner.php'; ?><?php endforeach ?>
            </div>
        <?php endif ?>
    </div>
</section>
<?= $this->endSection() ?>
