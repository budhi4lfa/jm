<?php if ($strengths !== []): ?>
    <section class="jm-section" aria-labelledby="strength-heading">
        <div class="jm-container">
            <h2 id="strength-heading" class="section-title">Keunggulan Kami</h2>
            <div class="jm-grid strength-grid">
                <?php foreach ($strengths as $strength): ?>
                    <article class="surface-card icon-card">
                        <?php $image = $strength['preview_image_url'] ?? jm_media_url('bagian', $strength['image_key']); ?>
                        <?php if ($image !== null || ! empty($strength['draft_image'])): ?>
                            <img class="service-image"<?= $image !== null ? ' src="' . esc($image, 'attr') . '"' : '' ?> alt="" loading="lazy"<?= ! empty($strength['draft_image']) ? ' data-draft-image' : '' ?>>
                        <?php else: ?><span class="card-icon" aria-hidden="true"><i class="bi bi-check2"></i></span><?php endif ?>
                        <h3><?= esc($strength['title']) ?></h3>
                        <?php if (! empty($strength['body'])): ?><p class="preserve-lines"><?= esc($strength['body']) ?></p><?php endif ?>
                    </article>
                <?php endforeach ?>
            </div>
        </div>
    </section>
<?php endif ?>
