<?php
$email = jm_contact_email($profile['contact_email'] ?? null);
$phone = jm_contact_phone($profile['contact_phone'] ?? null);
$company = $profile['display_name'] ?? 'Jember Mart';
$logo = jm_media_url('logo', $profile['logo_key'] ?? null);
?>
<footer class="site-footer">
    <div class="jm-container footer-grid">
        <div>
            <a class="brand footer-brand" href="<?= esc(url_to('public.home'), 'attr') ?>">
                <?php if ($logo !== null): ?>
                    <img class="brand-symbol brand-image"<?= jm_preview_edit(! empty($isHomepagePreview), 'tentang', $profile, 'logo_key') ?> src="<?= esc($logo, 'attr') ?>" alt="" width="40" height="40">
                <?php else: ?>
                    <span class="brand-symbol" aria-hidden="true"<?= jm_preview_edit(! empty($isHomepagePreview), 'tentang', $profile, 'logo_key') ?>>JM</span>
                <?php endif ?>
                <span<?= jm_preview_edit(! empty($isHomepagePreview), 'tentang', $profile, 'display_name') ?>><?= esc($company) ?></span>
            </a>
            <?php if (! empty($profile['description'])): ?>
                <p class="footer-description"<?= jm_preview_edit(! empty($isHomepagePreview), 'tentang', $profile, 'description') ?>><?= esc($profile['description']) ?></p>
            <?php endif ?>
            <?php if (! empty($profile['address'])): ?><p class="footer-description"<?= jm_preview_edit(! empty($isHomepagePreview), 'tentang', $profile, 'address') ?>><strong>Kantor Pusat</strong><br><?= esc($profile['address']) ?></p><?php endif ?>
        </div>
        <nav aria-label="Navigasi footer">
            <h2>Navigasi</h2>
            <ul>
                <li><a href="<?= esc(url_to('public.promos'), 'attr') ?>">Promo</a></li>
                <li><a href="<?= esc(url_to('public.about'), 'attr') ?>">Tentang Kami</a></li>
                <li><a href="<?= esc(url_to('public.services'), 'attr') ?>">Layanan</a></li>
                <li><a href="<?= esc(url_to('public.vendor'), 'attr') ?>">Pengajuan Vendor</a></li>
                <li><a href="<?= esc(url_to('vendor.status'), 'attr') ?>">Cek Status</a></li>
            </ul>
        </nav>
        <div>
            <h2>Hubungi Kami</h2>
            <ul>
                <?php if ($phone !== null): ?><li><a<?= jm_preview_edit(! empty($isHomepagePreview), 'tentang', $profile, 'contact_phone') ?> href="tel:<?= esc($phone, 'attr') ?>"><?= esc($profile['contact_phone']) ?></a></li><?php endif ?>
                <?php if ($email !== null): ?><li><a<?= jm_preview_edit(! empty($isHomepagePreview), 'tentang', $profile, 'contact_email') ?> href="<?= esc(jm_mailto_url($email), 'attr') ?>"><?= esc($email) ?></a></li><?php endif ?>
                <?php if ($phone === null && $email === null && empty($profile['address'])): ?>
                    <li><a href="<?= esc(url_to('public.about') . '#kontak', 'attr') ?>">Informasi kontak</a></li>
                <?php endif ?>
            </ul>
        </div>
        <div><h2>Bantuan</h2><ul><li><a href="<?= esc(url_to('public.services') . '#form-pengajuan', 'attr') ?>">Panduan pengajuan</a></li><li><a href="<?= esc(url_to('public.about') . '#kontak', 'attr') ?>">Kontak</a></li><li><a href="<?= esc(url_to('public.privacy'), 'attr') ?>">Kebijakan Privasi</a></li></ul></div>
    </div>
    <div class="footer-bottom"><div class="jm-container">&copy; <?= esc(service('siteTimezone')->now()->format('Y')) ?> <?= esc($company) ?></div></div>
</footer>
