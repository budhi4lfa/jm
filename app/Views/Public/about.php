<?= $this->extend('Layouts/public') ?>
<?= $this->section('content') ?>
<?php
use App\Services\ContactMessages;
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
$whatsapp = jm_whatsapp_url($profile['contact_phone'] ?? null);
$hasContactDetails = $email !== null || $phone !== null || trim($address) !== '';
$contact = empty($isHomepagePreview) ? (session()->getFlashdata('contact_form') ?? []) : [];
$contactSuccess = 'Terima kasih, pesan Anda sudah terkirim. Tim ' . $company . ' akan membacanya dan menghubungi Anda melalui email.';
$contactStatus = ! empty($contact['sent']) ? $contactSuccess : ($contact['error'] ?? '');
$aboutBackground = jm_about_background($profile);
$aboutHeroImage = $profile['preview_hero_image_url'] ?? $aboutBackground['image'];
?>

<section class="jm-section centered-hero about-hero" id="tentang-jember-mart"<?= jm_preview_edit(! empty($isHomepagePreview), 'tentang', $profile, 'hero_background_mode') ?> aria-labelledby="about-heading" data-about-background="<?= esc($aboutBackground['mode'], 'attr') ?>" data-about-overlay="<?= $aboutBackground['overlay'] ? '1' : '0' ?>" style="--about-gradient:<?= esc($aboutBackground['gradient'], 'attr') ?>;--about-ink:<?= $aboutBackground['ink'] ?>">
    <?php if ($aboutBackground['mode'] === 'photo'): ?><img class="about-hero-photo"<?= $aboutHeroImage !== null ? ' src="' . esc($aboutHeroImage, 'attr') . '"' : '' ?> alt="" width="1920" height="1080" fetchpriority="high"<?= ! empty($profile['draft_hero_image']) ? ' data-draft-image' : '' ?>><?php endif ?>
    <div class="jm-container"<?= jm_preview_edit(! empty($isHomepagePreview), 'tentang', $profile, 'display_name') ?>>
        <?= jm_animated_title('h1', 'Tentang ' . $company, $titleAnimations['about'] ?? \Config\TitleAnimation::DEFAULT, $titleAnimations['words']['about'] ?? '', 'about-heading') ?>
        <?php if ($description !== ''): ?>
            <div class="about-description"<?= jm_preview_edit(! empty($isHomepagePreview), 'tentang', $profile, 'description') ?>>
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
            <?php if ($image !== null): ?><img class="profile-image"<?= jm_preview_edit(! empty($isHomepagePreview), 'tentang', $profile, 'about_image_key') ?> src="<?= esc($image, 'attr') ?>" alt="Profil <?= esc($company, 'attr') ?>" loading="lazy" width="<?= (int) ($imageSize[0] ?? 960) ?>" height="<?= (int) ($imageSize[1] ?? 540) ?>"><?php endif ?>
            <div class="jm-grid profile-grid">
                <?php foreach ($details as $label => $value): ?>
                    <?php $profileIcon = match ($label) { 'Sejarah Perusahaan' => 'bi-clock-history', 'Visi' => 'bi-eye', 'Misi' => 'bi-bullseye', default => 'bi-gem' }; ?>
                    <article class="surface-card icon-card company-profile-card"<?= jm_preview_edit(! empty($isHomepagePreview), 'tentang', $profile, ['Sejarah Perusahaan' => 'history', 'Visi' => 'vision', 'Misi' => 'mission', 'Nilai Perusahaan' => 'values_text'][$label]) ?>>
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
                <article class="surface-card map-card branch-card"<?= jm_preview_edit(! empty($isHomepagePreview), 'cabang', $branch, 'name') ?> aria-labelledby="branch-<?= (int) $branch['id'] ?>">
                    <?php if ($branchMap['embed'] !== null && ! empty($isHomepagePreview)): ?><div class="map-preview-placeholder" role="img" aria-label="Peta lokasi <?= esc($branch['name'], 'attr') ?>"><i class="bi bi-geo-alt-fill" aria-hidden="true"></i><span>Peta Google Maps</span><small>Peta interaktif tampil di website setelah disimpan.</small></div><?php elseif ($branchMap['embed'] !== null): ?><iframe src="<?= esc($branchMap['embed'], 'attr') ?>" title="Peta lokasi <?= esc($branch['name'], 'attr') ?>" loading="lazy" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe><?php endif ?>
                    <div class="map-copy">
                        <div class="branch-copy">
                            <h3 id="branch-<?= (int) $branch['id'] ?>"><?= esc($branch['name']) ?></h3>
                            <p class="preserve-lines"<?= jm_preview_edit(! empty($isHomepagePreview), 'cabang', $branch, 'address') ?>><?= esc($branch['address']) ?></p>
                            <?php if ($branchPhone !== null): ?><p><a href="tel:<?= esc($branchPhone, 'attr') ?>"><?= esc($branch['contact_phone']) ?></a></p><?php endif ?>
                            <?php if (! empty($branch['opening_hours'])): ?><p class="branch-hours"<?= jm_preview_edit(! empty($isHomepagePreview), 'cabang', $branch, 'opening_hours') ?>><i class="bi bi-clock" aria-hidden="true"></i> <?= esc($branch['opening_hours']) ?></p><?php endif ?>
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
        <p class="contact-intro">Ada pertanyaan? Hubungi Jember Mart melalui kontak berikut atau tulis pesan melalui formulir.</p>
            <div class="jm-grid contact-grid<?= $hasContactDetails ? '' : ' contact-grid-single' ?>">
                <form class="surface-card contact-form" action="<?= esc(url_to('public.contact'), 'attr') ?>" method="post" data-contact-form data-csrf-name="<?= esc(csrf_token(), 'attr') ?>" data-contact-success="<?= esc($contactSuccess, 'attr') ?>" aria-labelledby="contact-form-heading">
                    <?= csrf_field() ?>
                    <div class="contact-card-heading"><span class="contact-icon" aria-hidden="true"><i class="bi bi-chat-left-text"></i></span><div><h3 id="contact-form-heading">Tulis pesan</h3><p>Isi semua kolom untuk mengirim pesan Anda.</p></div></div>
                    <div><label class="form-label" for="contact-name">Nama lengkap <span class="contact-required" aria-hidden="true">*</span></label><input class="form-control" id="contact-name" name="name" value="<?= esc($contact['values']['name'] ?? '', 'attr') ?>" autocomplete="name" maxlength="<?= ContactMessages::NAME_MAX ?>" placeholder="Masukkan nama lengkap Anda" aria-describedby="contact-name-error"<?= isset($contact['errors']['name']) ? ' aria-invalid="true"' : '' ?> required><p class="contact-error" id="contact-name-error"<?= isset($contact['errors']['name']) ? '' : ' hidden' ?>><?= esc($contact['errors']['name'] ?? '') ?></p></div>
                    <div><label class="form-label" for="contact-email">Email <span class="contact-required" aria-hidden="true">*</span></label><input class="form-control" type="email" id="contact-email" name="email" value="<?= esc($contact['values']['email'] ?? '', 'attr') ?>" autocomplete="email" maxlength="<?= ContactMessages::EMAIL_MAX ?>" placeholder="nama@contoh.com" aria-describedby="contact-email-error"<?= isset($contact['errors']['email']) ? ' aria-invalid="true"' : '' ?> required><p class="contact-error" id="contact-email-error"<?= isset($contact['errors']['email']) ? '' : ' hidden' ?>><?= esc($contact['errors']['email'] ?? '') ?></p></div>
                    <div><label class="form-label" for="contact-message">Pesan <span class="contact-required" aria-hidden="true">*</span></label><textarea class="form-control" id="contact-message" name="message" rows="5" minlength="<?= ContactMessages::MESSAGE_MIN ?>" maxlength="<?= ContactMessages::MESSAGE_MAX ?>" placeholder="Tuliskan pertanyaan atau informasi yang ingin Anda sampaikan" aria-describedby="contact-message-error"<?= isset($contact['errors']['message']) ? ' aria-invalid="true"' : '' ?> required><?= esc($contact['values']['message'] ?? '') ?></textarea><p class="contact-error" id="contact-message-error"<?= isset($contact['errors']['message']) ? '' : ' hidden' ?>><?= esc($contact['errors']['message'] ?? '') ?></p></div>
                    <div class="contact-extra-field" aria-hidden="true"><label>Kosongkan kolom ini <input type="text" name="situs_tambahan" value="" tabindex="-1" autocomplete="off"></label></div>
                    <div class="contact-submit">
                        <button class="btn jm-btn jm-btn-primary" type="submit"><i class="bi bi-send" aria-hidden="true"></i> <span data-contact-submit-label>Kirim pesan</span></button>
                        <p class="contact-status<?= ! empty($contact['error']) ? ' contact-status-error' : '' ?>" role="<?= ! empty($contact['error']) ? 'alert' : 'status' ?>" tabindex="-1" data-contact-status<?= $contactStatus === '' ? ' hidden' : '' ?>><i class="bi <?= ! empty($contact['error']) ? 'bi-exclamation-circle-fill' : 'bi-check-circle-fill' ?>" aria-hidden="true" data-contact-status-icon></i><span data-contact-status-message><?= esc($contactStatus) ?></span></p>
                        <p>Nama, email, dan pesan Anda hanya digunakan untuk menanggapi pesan ini. Baca <a class="text-link" href="<?= esc(url_to('public.privacy'), 'attr') ?>">Kebijakan Privasi</a>.</p>
                    </div>
                </form>
                <?php if ($hasContactDetails): ?>
                <div class="surface-card contact-info">
                    <h3>Detail Kontak</h3><p class="contact-info-intro"<?= jm_preview_edit(! empty($isHomepagePreview), 'tentang', $profile, 'contact_phone') ?>>Temukan cara yang nyaman untuk menghubungi kami.</p>
                    <dl class="contact-details">
                        <?php if ($phone !== null): ?><div class="contact-detail"<?= jm_preview_edit(! empty($isHomepagePreview), 'tentang', $profile, 'contact_phone') ?>><dt><span class="contact-icon" aria-hidden="true"><i class="bi bi-telephone"></i></span>Telepon</dt><dd><a href="tel:<?= esc($phone, 'attr') ?>"><?= esc($profile['contact_phone']) ?></a></dd></div><?php endif ?>
                        <?php if ($email !== null): ?><div class="contact-detail"<?= jm_preview_edit(! empty($isHomepagePreview), 'tentang', $profile, 'contact_email') ?>><dt><span class="contact-icon" aria-hidden="true"><i class="bi bi-envelope"></i></span>Email</dt><dd><a href="<?= esc(jm_mailto_url($email), 'attr') ?>"><?= esc($email) ?></a></dd></div><?php endif ?>
                        <?php if (trim($address) !== ''): ?><div class="contact-detail"<?= jm_preview_edit(! empty($isHomepagePreview), 'tentang', $profile, 'address') ?>><dt><span class="contact-icon" aria-hidden="true"><i class="bi bi-geo-alt"></i></span>Alamat</dt><dd class="contact-addresses"><?php foreach (preg_split('/\R/u', trim($address), -1, PREG_SPLIT_NO_EMPTY) as $contactAddress): ?><p><?= esc(trim($contactAddress)) ?></p><?php endforeach ?></dd></div><?php endif ?>
                    </dl>
                    <?php if ($whatsapp !== null): ?><a class="btn jm-btn jm-btn-secondary contact-whatsapp" href="<?= esc($whatsapp, 'attr') ?>" target="_blank" rel="noopener noreferrer"><i class="bi bi-whatsapp" aria-hidden="true"></i> Chat WhatsApp</a><?php endif ?>
                </div>
                <?php endif ?>
            </div>
    </div>
</section>
<?= $this->endSection() ?>
