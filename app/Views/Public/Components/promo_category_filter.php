<?php
// Only categories that have something to show, so a choice never leads to an empty list.
$used = array_filter(array_unique(array_column($filterItems, 'category_id')));
$filterCategories = array_filter($categories, static fn (array $category): bool => in_array($category['id'], $used));
?>
<?php if ($filterCategories !== []): ?>
<div class="promo-filter" role="group" aria-label="Filter kategori <?= esc($filterNoun, 'attr') ?>" data-promo-filter data-noun="<?= esc($filterNoun, 'attr') ?>" hidden>
    <button type="button" data-filter="" aria-pressed="true">Semua</button>
    <?php foreach ($filterCategories as $category): ?><button type="button" data-filter="<?= esc($category['slug'], 'attr') ?>" aria-pressed="false"><?= esc($category['name']) ?></button><?php endforeach ?>
    <span class="visually-hidden" role="status" data-filter-status></span>
</div>
<?php endif ?>
