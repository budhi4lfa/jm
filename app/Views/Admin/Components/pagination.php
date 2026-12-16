<?php
$pages = max(1, (int) ceil($total / 15));
$query = array_filter(service('request')->getGet(), static fn ($value): bool => is_string($value));
$pageUrl = static fn (int $number): string => ($paginationUrl ?? current_url()) . '?' . http_build_query(array_merge($query, ['page' => $number]));
?>
<nav class="admin-pagination" aria-label="Halaman data">
    <span><?= (int) $total ?> data · Halaman <?= (int) $page ?> dari <?= $pages ?></span>
    <div class="admin-actions">
        <?php if ($page > 1): ?><a class="btn jm-btn jm-btn-secondary" href="<?= esc($pageUrl($page - 1), 'attr') ?>">Sebelumnya</a><?php endif ?>
        <?php if ($page < $pages): ?><a class="btn jm-btn jm-btn-secondary" href="<?= esc($pageUrl($page + 1), 'attr') ?>">Berikutnya</a><?php endif ?>
    </div>
</nav>
