<?php
$productImage = $product['preview_image_url'] ?? jm_media_url('produk', $product['image_key'] ?? null);
$productHasImage = $productImage !== null || ! empty($product['draft_image']);
$categoryName = $product['category_name'] ?? '';
$productIcon = match (true) {
    preg_match('/makanan|sembako|camilan|snack/u', mb_strtolower($categoryName)) === 1 => 'bi-basket2',
    preg_match('/minuman|susu|kopi|teh/u', mb_strtolower($categoryName)) === 1 => 'bi-cup-straw',
    preg_match('/kosmetik|make\s*up|kecantikan/u', mb_strtolower($categoryName)) === 1 => 'bi-stars',
    preg_match('/rumah|perlengkapan/u', mb_strtolower($categoryName)) === 1 => 'bi-house',
    default => 'bi-box-seam',
};
$productDescription = $product['description'] ?? '';
?>
<article class="surface-card product-card">
    <div class="card-visual product-visual" aria-hidden="true" data-product-image="<?= $productHasImage ? '1' : '0' ?>">
        <span class="product-image-fallback"><i class="bi <?= $productIcon ?>"></i><span><?= esc($categoryName) ?></span></span>
        <?php if ($productHasImage): ?><img<?= $productImage !== null ? ' src="' . esc($productImage, 'attr') . '"' : '' ?> alt="" loading="lazy" width="1000" height="1000"<?= ! empty($product['draft_image']) ? ' data-draft-image' : '' ?>><?php endif ?>
    </div>
    <div class="card-copy">
        <p class="category-caption"><?= esc($categoryName) ?></p>
        <h3><?= esc($product['name']) ?></h3>
        <?php if (mb_strlen($productDescription) > 280): $productExcerpt = preg_replace('/\s+\S*$/u', '', mb_substr($productDescription, 0, 160)); ?>
            <details class="product-description"><summary><span class="product-description-preview"><?= esc($productExcerpt) ?>…</span><span class="product-description-toggle"><span class="product-description-more">Baca deskripsi lengkap</span><span class="product-description-less">Ringkas deskripsi</span><i class="bi bi-chevron-down" aria-hidden="true"></i></span></summary><p class="preserve-lines"><?= esc($productDescription) ?></p></details>
        <?php elseif ($productDescription !== ''): ?><p class="preserve-lines"><?= esc($productDescription) ?></p><?php endif ?>
    </div>
</article>
