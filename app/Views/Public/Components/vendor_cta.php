<section class="jm-section" aria-labelledby="vendor-heading">
    <div class="jm-container">
        <div class="vendor-callout">
            <div>
                <h2 id="vendor-heading"><?= esc($vendorCta['title'] ?? 'Ajukan kerja sama sebagai vendor') ?></h2>
                <?php if (! empty($vendorCta['body'])): ?><p class="preserve-lines"><?= esc($vendorCta['body']) ?></p><?php endif ?>
            </div>
            <?php $ctaImage = $vendorCta['preview_image_url'] ?? jm_media_url('bagian', $vendorCta['image_key'] ?? null); ?>
            <?php if ($ctaImage !== null || ! empty($vendorCta['draft_image'])): ?>
                <img class="vendor-callout-image"<?= $ctaImage !== null ? ' src="' . esc($ctaImage, 'attr') . '"' : '' ?> alt="" loading="lazy"<?= ! empty($vendorCta['draft_image']) ? ' data-draft-image' : '' ?>>
            <?php endif ?>
            <a class="btn jm-btn jm-btn-white" href="<?= esc(jm_cta_url($vendorCta['cta_url'] ?? null) ?? url_to('public.vendor'), 'attr') ?>"><?= esc(trim($vendorCta['cta_label'] ?? '') ?: 'Informasi pengajuan') ?> <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </div>
    </div>
</section>
