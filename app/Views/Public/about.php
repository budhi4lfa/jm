<?= $this->extend('Layouts/public') ?>
<?= $this->section('content') ?>
<?php
$company = $profile['display_name'] ?? 'Jember Mart';
$description = trim($profile['description'] ?? '');
$descriptionParagraphs = preg_split('/\R\s*\R/u', $description, -1, PREG_SPLIT_NO_EMPTY);
$image = jm_media_url('profil', $profile['about_image_key'] ?? null);
$imageSize = $image === null ? false : @getimagesize(WRITEPATH . 'uploads/media/' . $profile['about_image_key']);
$details = array_filter([
    'Sejarah Perusahaan' => $profile['history'] ?? null,
    'Visi' => $profile['vision'] ?? null,
    'Misi' => $profile['mission'] ?? null,
    'Nilai Perusahaan' => $profile['values_text'] ?? null,
], static fn (?string $text): bool => $text !== null && trim($text) !== '');
$email = jm_contact_email($profile['contact_email'] ?? null);
$phone = jm_contact_phone($profile['contact_phone'] ?? null);
$address = $profile['address'] ?? '';
$aboutBackground = jm_about_background($profile);
$aboutHeroImage = $profile['preview_hero_image_url'] ?? $aboutBackground['image'];
?>

<section class="jm-section centered-hero about-hero" id="tentang-jember-mart" aria-labelledby="about-heading" data-about-background="<?= esc($aboutBackground['mode'], 'attr') ?>" data-about-overlay="<?= $aboutBackground['overlay'] ? '1' : '0' ?>" style="--about-gradient:<?= esc($aboutBackground['gradient'], 'attr') ?>;--about-ink:<?= $aboutBackground['ink'] ?>">
    <?php if ($aboutBackground['mode'] === 'photo'): ?><img class="about-hero-photo"<?= $aboutHeroImage !== null ? ' src="' . esc($aboutHeroImage, 'attr') . '"' : '' ?> alt="" width="1920" height="1080" fetchpriority="high"<?= ! empty($profile['draft_hero_image']) ? ' data-draft-image' : '' ?>><?php endif ?>
    <div class="jm-container">
        <?= jm_animated_title('h1', 'Tentang ' . $company, $titleAnimations['about'] ?? \Config\TitleAnimation::DEFAULT, '', 'about-heading') ?>
        <?php if ($description !== ''): ?>
            <div class="about-description">
                <?php foreach ($descriptionParagraphs as $paragraph): ?><p><?= esc(preg_replace('/\s+/u', ' ', trim($paragraph))) ?></p><?php endforeach ?>
            </div>
        <?php elseif ($details === []): ?>
            <p class="hero-lead">Profil perusahaan sedang dilengkapi.</p>
        <?php endif ?>
    </div>
</section>

<?php if ($image !== null || $details !== []): ?>
    <section class="jm-section" aria-labelledby="profile-heading">
        <div class="jm-container">
            <h2 id="profile-heading" class="section-title">Profil Perusahaan</h2>
            <?php if ($image !== null): ?><img class="profile-image" src="<?= esc($image, 'attr') ?>" alt="Profil <?= esc($company, 'attr') ?>" loading="lazy" width="<?= (int) ($imageSize[0] ?? 960) ?>" height="<?= (int) ($imageSize[1] ?? 540) ?>"><?php endif ?>
            <div class="jm-grid profile-grid">
                <?php foreach ($details as $label => $value): ?>
                    <?php $profileIcon = match ($label) { 'Sejarah Perusahaan' => 'bi-clock-history', 'Visi' => 'bi-eye', 'Misi' => 'bi-bullseye', default => 'bi-gem' }; ?>
                    <article class="surface-card icon-card company-profile-card">
                        <span class="company-profile-icon" aria-hidden="true"><i class="bi <?= $profileIcon ?>"></i></span>
                        <h3><?= esc($label) ?></h3>
                        <div class="company-profile-copy"><?php require APPPATH . 'Views/Public/Components/profile_copy.php'; ?></div>
                    </article>
                <?php endforeach ?>
            </div>
        </div>
    </section>
<?php endif ?>

<?= $this->include('Public/Components/strengths') ?>

<section class="jm-section section-soft" id="lokasi" aria-labelledby="location-heading">
    <div class="jm-container">
        <h2 id="location-heading" class="section-title">Lokasi Cabang</h2>
        <?php if (empty($branches)): ?>
            <p class="empty-state">Lokasi cabang sedang dilengkapi.</p>
        <?php else: ?>
            <div class="jm-grid branch-grid">
                <?php foreach ($branches as $branch): $branchMap = jm_branch_map($branch); $branchPhone = jm_contact_phone($branch['contact_phone'] ?? null); ?>
                <article class="surface-card map-card branch-card" aria-labelledby="branch-<?= (int) $branch['id'] ?>">
                    <?php if ($branchMap['embed'] !== null): ?><iframe src="<?= esc($branchMap['embed'], 'attr') ?>" title="Peta lokasi <?= esc($branch['name'], 'attr') ?>" loading="lazy" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe><?php endif ?>
                    <div class="map-copy">
                        <div class="branch-copy">
                            <h3 id="branch-<?= (int) $branch['id'] ?>"><?= esc($branch['name']) ?></h3>
                            <p class="preserve-lines"><?= esc($branch['address']) ?></p>
                            <?php if ($branchPhone !== null): ?><p><a href="tel:<?= esc($branchPhone, 'attr') ?>"><?= esc($branch['contact_phone']) ?></a></p><?php endif ?>
                            <?php if (! empty($branch['opening_hours'])): ?><p class="branch-hours"><i class="bi bi-clock" aria-hidden="true"></i> <?= esc($branch['opening_hours']) ?></p><?php endif ?>
                        </div>
                        <?php if ($branchMap['directions'] !== null): ?><a class="btn jm-btn jm-btn-secondary" href="<?= esc($branchMap['directions'], 'attr') ?>" target="_blank" rel="noopener noreferrer" aria-label="Buka peta <?= esc($branch['name'], 'attr') ?>">Buka peta <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a><?php endif ?>
                    </div>
                </article>
                <?php endforeach ?>
            </div>
        <?php endif ?>
    </div>
</section>

<section class="jm-section" id="kontak" aria-labelledby="contact-heading">
    <div class="jm-container">
        <h2 id="contact-heading" class="section-title">Kontak Kami</h2>
        <p class="contact-intro">Ada pertanyaan? Hubungi Jember Mart melalui kontak berikut atau tulis pesan untuk dibuka di aplikasi email Anda.</p>
        <?php if ($email === null && $phone === null && $address === ''): ?>
            <p class="empty-state">Informasi kontak perusahaan belum tersedia.</p>
        <?php else: ?>
            <div class="jm-grid contact-grid<?= $email === null ? ' contact-grid-single' : '' ?>">
                <?php if ($email !== null): ?>
                    <?php $mailto = jm_mailto_url($email); ?>
                    <form class="surface-card contact-form" action="<?= esc($mailto, 'attr') ?>" method="post" enctype="text/plain" data-contact-mailto="<?= esc($mailto, 'attr') ?>" aria-labelledby="contact-form-heading" aria-describedby="contact-email-help">
                        <div class="contact-card-heading"><span class="contact-icon" aria-hidden="true"><i class="bi bi-chat-left-text"></i></span><div><h3 id="contact-form-heading">Tulis pesan</h3><p>Isi semua kolom untuk menyiapkan pesan Anda.</p></div></div>
                        <div><label class="form-label" for="contact-name">Nama lengkap <span class="contact-required" aria-hidden="true">*</span></label><input class="form-control" id="contact-name" name="name" autocomplete="name" maxlength="120" placeholder="Masukkan nama lengkap Anda" aria-describedby="contact-name-error" required><p class="contact-error" id="contact-name-error" hidden></p></div>
                        <div><label class="form-label" for="contact-email">Email <span class="contact-required" aria-hidden="true">*</span></label><input class="form-control" type="email" id="contact-email" name="email" autocomplete="email" maxlength="254" placeholder="nama@contoh.com" aria-describedby="contact-email-error" required><p class="contact-error" id="contact-email-error" hidden></p></div>
                        <div><label class="form-label" for="contact-message">Pesan <span class="contact-required" aria-hidden="true">*</span></label><textarea class="form-control" id="contact-message" name="message" rows="5" maxlength="1500" placeholder="Tuliskan pertanyaan atau informasi yang ingin Anda sampaikan" aria-describedby="contact-message-error" required></textarea><p class="contact-error" id="contact-message-error" hidden></p></div>
                        <div class="contact-submit"><button class="btn jm-btn jm-btn-primary" type="submit"><i class="bi bi-envelope" aria-hidden="true"></i> Buka aplikasi email</button><p id="contact-email-help">Tombol ini membuka aplikasi email dengan pesan yang sudah diisi. Periksa dan kirim pesan melalui aplikasi email Anda.</p></div>
                        <p class="contact-mailto-status" role="status" hidden data-contact-status>Pesan siap dibuka di aplikasi email. Jika aplikasi belum terbuka, <a data-contact-reopen href="<?= esc($mailto, 'attr') ?>">buka kembali aplikasi email</a> atau gunakan alamat email pada Detail Kontak.</p>
                    </form>
                <?php endif ?>
                <div class="surface-card contact-info">
                    <h3>Detail Kontak</h3><p class="contact-info-intro">Temukan cara yang nyaman untuk menghubungi kami.</p>
                    <dl class="contact-details">
                        <?php if ($phone !== null): ?><div class="contact-detail"><dt><span class="contact-icon" aria-hidden="true"><i class="bi bi-telephone"></i></span>Telepon</dt><dd><a href="tel:<?= esc($phone, 'attr') ?>"><?= esc($profile['contact_phone']) ?></a></dd></div><?php endif ?>
                        <?php if ($email !== null): ?><div class="contact-detail"><dt><span class="contact-icon" aria-hidden="true"><i class="bi bi-envelope"></i></span>Email</dt><dd><a href="<?= esc(jm_mailto_url($email), 'attr') ?>"><?= esc($email) ?></a></dd></div><?php endif ?>
                        <?php if (trim($address) !== ''): ?><div class="contact-detail"><dt><span class="contact-icon" aria-hidden="true"><i class="bi bi-geo-alt"></i></span>Alamat</dt><dd class="contact-addresses"><?php foreach (preg_split('/\R/u', trim($address), -1, PREG_SPLIT_NO_EMPTY) as $contactAddress): ?><p><?= esc(trim($contactAddress)) ?></p><?php endforeach ?></dd></div><?php endif ?>
                    </dl>
                </div>
            </div>
        <?php endif ?>
    </div>
</section>
<?= $this->endSection() ?>
