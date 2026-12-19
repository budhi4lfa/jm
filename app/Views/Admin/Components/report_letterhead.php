<?php
$brandName = trim($profile['display_name'] ?? '') ?: 'Jember Mart';
$logo = jm_media_url('logo', $profile['logo_key'] ?? null);
?>
<header class="report-letterhead">
    <div class="report-brand">
        <?php if ($logo !== null): ?><img class="report-logo" src="<?= esc($logo, 'attr') ?>" alt="Logo <?= esc($brandName, 'attr') ?>" data-report-image><?php endif ?>
        <div><p class="report-eyebrow">Administrasi kemitraan</p><p class="report-brand-name"><?= esc($brandName) ?></p></div>
    </div>
    <?php if (! empty($profile['address']) || ! empty($profile['contact_phone']) || ! empty($profile['contact_email'])): ?>
        <div class="report-brand-contact">
            <?php if (! empty($profile['address'])): ?><p class="report-preserve"><?= esc($profile['address']) ?></p><?php endif ?>
            <?php if (! empty($profile['contact_phone'])): ?><p><?= esc($profile['contact_phone']) ?></p><?php endif ?>
            <?php if (! empty($profile['contact_email'])): ?><p><?= esc($profile['contact_email']) ?></p><?php endif ?>
        </div>
    <?php endif ?>
</header>
