<?php if ($strengths !== []): ?>
    <section class="jm-section" aria-labelledby="strength-heading">
        <div class="jm-container">
            <h2 id="strength-heading" class="section-title"<?= jm_section_title_attrs(! empty($isHomepagePreview), 'home_strengths') ?>><?= esc(jm_section_title('home_strengths')) ?></h2>
            <div class="jm-grid strength-grid">
                <?php foreach ($strengths as $strength): ?>
                    <article class="surface-card icon-card"<?= jm_preview_edit(! empty($isHomepagePreview), 'homepage', $strength, 'title') ?>>
                        <?php $image = $strength['preview_image_url'] ?? jm_media_url('bagian', $strength['image_key']); ?>
                        <?php if ($image !== null || ! empty($strength['draft_image'])): ?>
                            <img class="service-image"<?= jm_preview_edit(! empty($isHomepagePreview), 'homepage', $strength, 'image_key') ?><?= $image !== null ? ' src="' . esc($image, 'attr') . '"' : '' ?> alt="" loading="lazy"<?= ! empty($strength['draft_image']) ? ' data-draft-image' : '' ?>>
                        <?php else: ?><span class="card-icon" aria-hidden="true"><i class="bi bi-check2"></i></span><?php endif ?>
                        <h3><?= esc($strength['title']) ?></h3>
                        <?php if (! empty($strength['body'])): ?><p class="preserve-lines"<?= jm_preview_edit(! empty($isHomepagePreview), 'homepage', $strength, 'body') ?>><?= esc($strength['body']) ?></p><?php endif ?>
                    </article>
                <?php endforeach ?>
            </div>
        </div>
    </section>
<?php endif ?>
