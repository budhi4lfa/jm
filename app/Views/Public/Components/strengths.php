<?php if ($strengths !== []): ?>
    <section class="jm-section strength-section" aria-labelledby="strength-heading">
        <div class="jm-container strength-layout">
            <h2 id="strength-heading" class="section-title"<?= jm_section_title_attrs(! empty($isHomepagePreview), 'home_strengths') ?>><?= esc(jm_section_title('home_strengths')) ?></h2>
            <ul class="strength-list">
                <?php foreach ($strengths as $strength): ?>
                    <?php $image = $strength['preview_image_url'] ?? jm_media_url('bagian', $strength['image_key']); ?>
                    <li class="strength-item<?= $image !== null || ! empty($strength['draft_image']) ? ' has-image' : '' ?>"<?= jm_preview_edit(! empty($isHomepagePreview), 'homepage', $strength, 'title') ?>>
                        <?php if ($image !== null || ! empty($strength['draft_image'])): ?>
                            <img class="strength-image"<?= jm_preview_edit(! empty($isHomepagePreview), 'homepage', $strength, 'image_key') ?><?= $image !== null ? ' src="' . esc($image, 'attr') . '"' : '' ?> alt="" loading="lazy"<?= ! empty($strength['draft_image']) ? ' data-draft-image' : '' ?>>
                        <?php endif ?>
                        <h3><?= esc($strength['title']) ?></h3>
                        <?php if (! empty($strength['body'])): ?><p class="preserve-lines"<?= jm_preview_edit(! empty($isHomepagePreview), 'homepage', $strength, 'body') ?>><?= esc($strength['body']) ?></p><?php endif ?>
                    </li>
                <?php endforeach ?>
            </ul>
        </div>
    </section>
<?php endif ?>
