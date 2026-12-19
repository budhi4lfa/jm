<?php
$carouselSlides = $slides ?? [];
if ($carouselSlides === []) {
    $carouselSlides = [[
        'title' => $hero['title'] ?? 'Promo Jember Mart',
        'description' => $hero['body'] ?? 'Lihat penawaran yang sedang berlaku dan periksa periode setiap promo.',
        'resolved_image' => $hero['preview_image_url'] ?? jm_media_url('bagian', $hero['image_key'] ?? null) ?? jm_media_url('promo', $promos[0]['banner_key'] ?? null),
        'image_alt' => $hero['title'] ?? 'Promo Jember Mart', 'button_label' => trim($hero['cta_label'] ?? '') ?: 'Jelajahi',
        'hero_url' => jm_cta_url($hero['cta_url'] ?? null),
        'id' => $hero['id'] ?? 0, 'preview_record_id' => $hero['preview_record_id'] ?? $hero['id'] ?? 0,
        'section_key' => 'promo_hero', 'is_hero_fallback' => true,
        'draft_image_key' => ! empty($hero['draft_image']),
    ]];
}
$carouselPromos = array_column($promos ?? [], null, 'id');
?>
<section class="promo-page-hero" aria-label="Banner Promo Jember Mart">
    <div class="promo-carousel" data-promo-carousel data-autoplay="<?= ! empty($carouselSettings['autoplay']) ? '1' : '0' ?>" data-interval="<?= min(15, max(3, (int) ($carouselSettings['interval_seconds'] ?? 5))) * 1000 ?>"<?= ! empty($textStill) ? ' data-text-still' : '' ?> role="region" aria-roledescription="carousel" aria-label="Pilihan promo">
        <div class="promo-carousel-track">
            <?php foreach ($carouselSlides as $index => $slide):
                $background = jm_carousel_background($slide);
                $mainImage = $slide['resolved_image'] ?? jm_media_url('promo-slide', $slide['image_key'] ?? null);
                $backgroundImage = $slide['resolved_background'] ?? $background['image'];
                $targetPromo = $carouselPromos[$slide['promo_id'] ?? 0] ?? null;
                $hasPromo = ($slide['button_target'] ?? '') === 'promo' && $targetPromo !== null;
                $href = $hasPromo ? url_to('public.promo', $targetPromo['slug']) : ($slide['hero_url'] ?? '#promo-aktif');
                $label = ($slide['button_target'] ?? '') === 'promo' && ! $hasPromo ? 'Jelajahi' : ($slide['button_label'] ?? 'Jelajahi');
                $animation = in_array($slide['text_animation'] ?? '', ['fade-up', 'words', 'blur', 'typewriter', 'marker'], true) ? $slide['text_animation'] : 'none';
                $slideTitle = esc($slide['title'] ?: 'Promo Jember Mart');
                $hasMain = $mainImage !== null || ! empty($slide['draft_image_key']);
                $previewResource = ! empty($slide['is_hero_fallback']) ? 'homepage' : 'banner-promo';
            ?>
            <article class="promo-carousel-slide<?= $hasMain ? ' has-main-image' : '' ?>"<?= jm_preview_edit(! empty($isHomepagePreview), $previewResource, $slide, $previewResource === 'homepage' ? 'title' : 'background_mode') ?> data-carousel-slide data-text-position="<?= ($slide['text_position'] ?? '') === 'right' ? 'right' : 'left' ?>" data-text-animation="<?= $animation ?>"<?= ! empty($slide['duration_seconds']) ? ' data-duration="' . min(15, max(3, (int) $slide['duration_seconds'])) * 1000 . '"' : '' ?> data-background="<?= $background['mode'] ?>" data-overlay="<?= $background['overlay'] ? '1' : '0' ?>" style="--slide-gradient:<?= esc($background['gradient'], 'attr') ?>;--slide-ink:<?= $background['ink'] ?>" role="group" aria-roledescription="slide" aria-label="<?= ($index + 1) . ' dari ' . count($carouselSlides) ?>"<?= $index > 0 ? ' hidden inert' : '' ?>>
                <?php if ($background['mode'] === 'photo'): ?><img class="promo-carousel-background"<?= $backgroundImage !== null ? ' src="' . esc($backgroundImage, 'attr') . '"' : '' ?> alt="" width="1920" height="1080"<?= $index > 0 ? ' loading="lazy"' : '' ?><?= ! empty($slide['draft_background_key']) ? ' data-draft-field="background_key"' : '' ?>><?php endif ?>
                <div class="promo-carousel-copy">
                    <<?= $index === 0 ? 'h1' : 'h2' ?> class="promo-carousel-title"<?= jm_preview_edit(! empty($isHomepagePreview), $previewResource, $slide, 'title') ?>><?= $animation === 'marker' ? '<span class="promo-marker">' . $slideTitle . '</span>' : $slideTitle ?></<?= $index === 0 ? 'h1' : 'h2' ?>>
                    <?php if (trim($slide['description'] ?? '') !== ''): ?><p class="promo-carousel-description preserve-lines"<?= jm_preview_edit(! empty($isHomepagePreview), $previewResource, $slide, $previewResource === 'homepage' ? 'body' : 'description') ?>><?= esc($slide['description']) ?></p><?php endif ?>
                    <a class="btn jm-btn promo-carousel-cta"<?= jm_preview_edit(! empty($isHomepagePreview), $previewResource, $slide, $previewResource === 'homepage' ? 'cta_label' : 'button_label') ?> href="<?= esc($href, 'attr') ?>"><?= esc($label ?: 'Jelajahi') ?> <span aria-hidden="true"><?= $hasPromo || ! empty($slide['hero_url']) ? '→' : '↓' ?></span></a>
                </div>
                <?php if ($hasMain): ?><figure class="promo-carousel-media"<?= jm_preview_edit(! empty($isHomepagePreview), $previewResource, $slide, 'image_key') ?>><img<?= $mainImage !== null ? ' src="' . esc($mainImage, 'attr') . '"' : '' ?> alt="<?= esc($slide['image_alt'] ?: $slide['title'], 'attr') ?>" width="1280" height="720"<?= $index === 0 ? ' fetchpriority="high"' : ' loading="lazy"' ?><?= ! empty($slide['draft_image_key']) ? ' data-draft-field="image_key"' : '' ?>></figure><?php endif ?>
            </article>
            <?php endforeach ?>
        </div>
        <div class="promo-carousel-controls" data-carousel-controls hidden>
            <div class="promo-carousel-dots" aria-label="Pilih slide"><?php foreach ($carouselSlides as $index => $_): ?><button type="button" data-carousel-index="<?= $index ?>" aria-label="Tampilkan slide <?= $index + 1 ?>"<?= $index === 0 ? ' aria-current="true"' : '' ?>></button><?php endforeach ?></div>
            <span class="promo-carousel-status" role="status" aria-live="polite" data-carousel-status></span>
        </div>
    </div>
</section>
