<?php use Config\SectionTitles; ?>
<?= $this->extend('Layouts/admin') ?>
<?= $this->section('dashboard') ?>
<header class="admin-heading admin-panel-head">
    <div><h1>Editor Halaman Utama</h1><p class="admin-muted">Kelola konten dan lihat perubahannya sebelum menyimpan.</p></div>
    <a class="btn jm-btn jm-btn-secondary" data-preview-public-link href="<?= esc(url_to('public.home'), 'attr') ?>" target="_blank" rel="noopener">Lihat website</a>
</header>
<?= $this->include('Admin/Components/homepage_tabs') ?>
<div class="homepage-editor">
<section class="admin-panel">
    <h2>Judul Bagian</h2>
    <p class="admin-muted">Ubah judul dan kalimat pengantar bagian di Beranda, Promo, dan Layanan. Kolom yang dikosongkan memakai teks bawaan yang terlihat samar di dalam kolom.</p>
    <?php if ($errors !== []): ?><div class="admin-error" role="alert"><strong>Periksa data berikut:</strong><ul><?php foreach ($errors as $error): ?><li><?= esc($error) ?></li><?php endforeach ?></ul></div><?php endif ?>
    <form method="post" action="<?= esc(site_url('admin/homepage/judul-bagian'), 'attr') ?>" class="admin-edit-form" data-edit-resource="judul-bagian" data-edit-id="0" data-admin-submit data-section-titles-editor>
        <?= csrf_field() ?><input type="hidden" name="record_version" value="<?= (int) $version ?>">
        <?php $currentPage = null; foreach (SectionTitles::FIELDS as $key => [$page, $label, $default, $max]): ?>
            <?php if ($page !== $currentPage): ?><?php if ($currentPage !== null): ?></div></fieldset><?php endif ?><fieldset class="section-titles-group"><legend><?= esc($page) ?></legend><div class="admin-form-grid"><?php $currentPage = $page; endif ?>
            <div class="admin-field<?= $max > 120 ? ' admin-span' : '' ?>">
                <label for="<?= esc($key, 'attr') ?>"><?= esc($label) ?></label>
                <?php if ($max > 120): ?>
                    <textarea class="form-control" rows="3" id="<?= esc($key, 'attr') ?>" name="<?= esc($key, 'attr') ?>" maxlength="<?= $max ?>" placeholder="<?= esc($default, 'attr') ?>" data-default="<?= esc($default, 'attr') ?>"><?= esc($values[$key] ?? '') ?></textarea>
                <?php else: ?>
                    <input class="form-control" type="text" id="<?= esc($key, 'attr') ?>" name="<?= esc($key, 'attr') ?>" maxlength="<?= $max ?>" value="<?= esc($values[$key] ?? '', 'attr') ?>" placeholder="<?= esc($default, 'attr') ?>" data-default="<?= esc($default, 'attr') ?>">
                <?php endif ?>
                <?php if (isset($errors[$key])): ?><p class="admin-error"><?= esc($errors[$key]) ?></p><?php endif ?>
            </div>
        <?php endforeach ?>
        </div></fieldset>
        <div class="admin-actions"><button type="submit" class="btn jm-btn jm-btn-primary">Simpan perubahan</button><a class="btn jm-btn jm-btn-secondary" href="<?= esc(site_url('admin/homepage/judul-bagian'), 'attr') ?>">Batal</a></div>
    </form>
</section>
<?= $this->include('Admin/Components/homepage_preview') ?>
</div>
<?= $this->endSection() ?>
