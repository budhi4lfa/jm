<?php use Config\TitleAnimation; ?>
<?= $this->extend('Layouts/admin') ?>
<?= $this->section('dashboard') ?>
<header class="admin-heading"><h1>Animasi Judul</h1><p class="admin-muted">Pilih animasi judul dan kata yang diberi marker merah untuk Beranda, Tentang Kami, dan Layanan. Contohnya langsung diputar di bawah pilihan.</p></header>
<?= $this->setVar('guide', \Config\AdminGuide::page('title-animations'))->include('Admin/Components/page_guide') ?>
<section class="admin-panel">
    <p class="admin-muted">Animasi diputar sekali saat judul terlihat. Pengunjung yang mengaktifkan “kurangi gerakan” di perangkatnya langsung melihat judul jadi. Animasi teks di banner carousel Promo diatur terpisah di <a href="<?= esc(site_url('admin/promo/banner-carousel'), 'attr') ?>">Banner Carousel</a>.</p>
    <?php if ($errors !== []): ?><div class="admin-error" role="alert"><strong>Periksa data berikut:</strong><ul><?php foreach ($errors as $error): ?><li><?= esc($error) ?></li><?php endforeach ?></ul></div><?php endif ?>
    <p class="preview-edit-hint">Klik contoh judul untuk melihat keterangannya sebelum memilih “Edit bagian ini”.</p>
    <form method="post" action="<?= esc(site_url('admin/animasi-judul'), 'attr') ?>" data-edit-resource="animasi-judul" data-edit-id="0" data-admin-submit data-title-animation-editor data-marker-effects="<?= implode(' ', TitleAnimation::MARKER_EFFECTS) ?>">
        <?= csrf_field() ?><input type="hidden" name="record_version" value="<?= (int) $version ?>">
        <button class="btn jm-btn jm-btn-secondary title-animation-all" type="button" data-title-recommend-all hidden><i class="bi bi-stars" aria-hidden="true"></i> Pakai semua rekomendasi</button>
        <div class="admin-form-grid">
        <?php foreach (TitleAnimation::PAGES as $page => [$label, $recommended, $reason]): ?>
            <div class="admin-field title-animation-card" data-title-page data-recommended="<?= esc($recommended, 'attr') ?>">
                <label for="animation-<?= $page ?>"><?= esc($label) ?></label>
                <select class="form-select" id="animation-<?= $page ?>" name="animation[<?= $page ?>]" aria-describedby="animation-<?= $page ?>-hint">
                    <?php foreach (TitleAnimation::EFFECTS as $effect => [$name, $description]): ?><option value="<?= $effect ?>" data-description="<?= esc($description, 'attr') ?>"<?= $selected[$page] === $effect ? ' selected' : '' ?>><?= $effect === $recommended ? '★ ' : '' ?><?= esc($name) ?></option><?php endforeach ?>
                </select>
                <p class="admin-muted" data-title-description><?= esc(TitleAnimation::EFFECTS[$selected[$page]][1]) ?></p>
                <fieldset class="title-animation-words" data-title-words>
                    <legend>Kata yang diberi marker merah</legend>
                    <div><?php foreach (jm_title_words($titles[$page], $selected['words'][$page]) as [$titleWord, $isMarked]): ?><label><input type="checkbox" name="words[<?= $page ?>][]" value="<?= esc($titleWord, 'attr') ?>"<?= $isMarked ? ' checked' : '' ?>> <span><?= esc($titleWord) ?></span></label><?php endforeach ?></div>
                    <p class="admin-error" role="alert" data-title-words-error hidden>Pilih minimal satu kata.</p>
                </fieldset>
                <p class="admin-muted" data-title-words-off hidden>Animasi ini tidak memakai marker merah. Pilih Fade up + marker merah atau Marker highlight untuk menentukan katanya.</p>
                <div class="title-animation-demo<?= $page === 'about' ? ' is-dark' : '' ?>" data-preview-local-field="animation[<?= $page ?>]" data-preview-location="<?= esc($label . ' → Animasi judul', 'attr') ?>">
                    <?php foreach (array_keys(TitleAnimation::EFFECTS) as $effect): ?><div data-title-demo="<?= $effect ?>"<?= $selected[$page] === $effect ? '' : ' hidden' ?>><?= jm_animated_title('p', $titles[$page], $effect, $selected['words'][$page]) ?></div><?php endforeach ?>
                </div>
                <p class="admin-muted" id="animation-<?= $page ?>-hint"><strong>★ Rekomendasi: <?= esc(TitleAnimation::EFFECTS[$recommended][0]) ?>.</strong> <?= esc($reason) ?></p>
                <div class="admin-actions"><button class="admin-text-button" type="button" data-title-replay hidden>Putar ulang</button><a class="text-link" href="<?= esc($urls[$page], 'attr') ?>" target="_blank" rel="noopener">Lihat halaman</a></div>
            </div>
        <?php endforeach ?>
        </div>
        <div class="admin-actions title-animation-save"><button type="submit" class="btn jm-btn jm-btn-primary">Simpan perubahan</button></div>
    </form>
</section>
<?= $this->endSection() ?>
