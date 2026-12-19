<section class="jm-section" aria-labelledby="vendor-heading">
    <div class="jm-container">
        <div class="vendor-callout">
            <div>
                <h2 id="vendor-heading"<?= jm_preview_edit(! empty($isHomepagePreview), 'homepage', $vendorCta, 'title') ?>><?= esc($vendorCta['title'] ?? 'Ajukan kerja sama sebagai vendor') ?></h2>
                <?php if (! empty($vendorCta['body'])): ?><p class="preserve-lines"<?= jm_preview_edit(! empty($isHomepagePreview), 'homepage', $vendorCta, 'body') ?>><?= esc($vendorCta['body']) ?></p><?php endif ?>
            </div>
            <?php $ctaImage = $vendorCta['preview_image_url'] ?? jm_media_url('bagian', $vendorCta['image_key'] ?? null); ?>
            <?php if ($ctaImage !== null || ! empty($vendorCta['draft_image'])): ?>
                <img class="vendor-callout-image"<?= jm_preview_edit(! empty($isHomepagePreview), 'homepage', $vendorCta, 'image_key') ?><?= $ctaImage !== null ? ' src="' . esc($ctaImage, 'attr') . '"' : '' ?> alt="" loading="lazy"<?= ! empty($vendorCta['draft_image']) ? ' data-draft-image' : '' ?>>
            <?php endif ?>
            <a class="btn jm-btn jm-btn-white"<?= jm_preview_edit(! empty($isHomepagePreview), 'homepage', $vendorCta, 'cta_label') ?> href="<?= esc(jm_cta_url($vendorCta['cta_url'] ?? null) ?? url_to('public.vendor'), 'attr') ?>"><?= esc(trim($vendorCta['cta_label'] ?? '') ?: 'Informasi pengajuan') ?> <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </div>
    </div>
</section>
