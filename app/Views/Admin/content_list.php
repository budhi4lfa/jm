<?= $this->extend('Layouts/admin') ?>
<?= $this->section('dashboard') ?>
<?php
$contentPath = 'admin/' . \Config\AdminContent::path($resource);
$homepageList = in_array($resource, ['homepage', 'kategori', 'produk'], true);
$hasPagePreview = $homepageList || in_array($resource, ['layanan', 'promo', 'produk-promo', 'banner-promo'], true);
?>
<header class="admin-heading admin-panel-head"><div><p class="admin-muted">Kontrol website</p><h1><?= esc($definition['label']) ?></h1></div>
    <?php if ($resource !== 'tentang' || $total === 0): ?><a class="btn jm-btn jm-btn-primary" href="<?= esc(site_url($contentPath . '/tambah'), 'attr') ?>"><i class="bi bi-plus-lg" aria-hidden="true"></i> Tambah <?= esc($definition['label']) ?></a><?php endif ?>
</header>
<?= $this->setVar('guide', \Config\AdminGuide::content($resource, 'list'))->include('Admin/Components/page_guide') ?>
<?php if ($homepageList): ?><?= $this->include('Admin/Components/homepage_tabs') ?><?php endif ?>
<?php if ($resource === 'cabang'): ?><?= $this->include('Admin/Components/about_tabs') ?><?php endif ?>
<?php if (in_array($resource, ['promo', 'banner-promo', 'produk-promo'], true)): ?><?= $this->include('Admin/Components/promo_tabs') ?><?php endif ?>
<?php if ($resource === 'banner-promo'): ?><p class="admin-muted">Atur banner paling atas halaman Promo. Pakai untuk promo besar atau musiman: hanya <?= \App\Models\PublicContentModel::PROMO_SLIDE_LIMIT ?> slide aktif dengan urutan terkecil yang tampil. Slide tanpa gambar tetap tampil rapi menggunakan teks dan background.</p><p><a class="btn jm-btn jm-btn-secondary" href="<?= esc(site_url('admin/promo/banner-carousel/pengaturan'), 'attr') ?>">Atur geser otomatis</a> <a class="text-link" href="<?= esc(site_url('promo'), 'attr') ?>">Lihat halaman Promo ↗</a></p><?php endif ?>
<?php if ($hasPagePreview): ?><div class="homepage-editor"><?php endif ?>
<section class="admin-panel">
    <?php if ($resource === 'layanan'): ?>
        <div class="admin-panel-head"><h2>Pengaturan Hero Layanan</h2><a class="text-link" href="<?= esc(site_url(isset($servicesHero['id']) ? 'admin/homepage/edit/' . $servicesHero['id'] : 'admin/homepage/tambah?bagian=services_hero'), 'attr') ?>"><?= isset($servicesHero['id']) ? 'Edit hero' : 'Tambah hero' ?></a></div>
    <?php endif ?>
    <form class="admin-search" method="get">
        <div class="admin-field"><label for="q">Cari <?= esc(strtolower($definition['label'])) ?></label><input class="form-control" id="q" name="q" value="<?= esc($search, 'attr') ?>" maxlength="80" type="search"></div>
        <?php if ($categories !== []): ?><div class="admin-field"><label for="category">Kategori</label><select id="category" name="category" class="form-select"><option value="">Semua kategori</option><?php foreach ($categories as $id => $name): ?><option value="<?= (int) $id ?>"<?= $category === (string) $id ? ' selected' : '' ?>><?= esc($name) ?></option><?php endforeach ?></select></div><?php endif ?>
        <?php if (isset($definition['fields']['is_active'])): ?><div class="admin-field"><label for="active">Status</label><select id="active" name="active" class="form-select"><option value="">Semua</option><option value="1"<?= $active === '1' ? ' selected' : '' ?>>Aktif</option><option value="0"<?= $active === '0' ? ' selected' : '' ?>>Nonaktif</option></select></div><?php endif ?>
        <button class="btn jm-btn jm-btn-primary" type="submit">Cari</button><a class="text-link" href="<?= esc(site_url($resource === 'homepage' ? 'admin/homepage/bagian' : $contentPath), 'attr') ?>">Reset</a>
    </form>
    <?php if ($resource === 'homepage'): ?><p class="admin-muted">Kelola hero, CTA vendor, keunggulan, banner promo, dan banner layanan. Urutan terkecil tampil lebih dahulu.</p><?php endif ?>
    <?php if ($resource === 'promo'): ?><p class="admin-muted">Promo tampil di website saat aktif dan berada dalam periode yang ditentukan.</p><?php endif ?>
    <?php if ($resource === 'produk-promo'): ?><p class="admin-muted">Barang yang sedang diikutkan promo. Untuk memasukkan beberapa barang sekaligus, buka Daftar Promo lalu klik Pilih barang. Menghapus dari daftar ini hanya mengeluarkan barang dari promo; barangnya tetap ada di menu Homepage, tab Produk.</p><?php endif ?>
    <?php if ($resource === 'tentang'): ?><p class="admin-muted">Profil utama digunakan bersama oleh halaman Tentang Kami, navbar, dan footer.</p><?php endif ?>
    <?php if ($resource === 'cabang'): ?><p class="admin-muted">Tambahkan hanya cabang dengan data yang benar. Cabang aktif tampil pada halaman Tentang Kami sesuai urutan terkecil. Lokasi awal disalin dari profil perusahaan yang sudah tersimpan.</p><?php endif ?>
    <?php if ($rows === []): ?><p class="admin-empty">Belum ada data yang sesuai. Tambahkan konten atau ubah pencarian.</p>
    <?php else: ?>
    <?php if ($resource !== 'tentang'): ?><form method="post" action="<?= esc(site_url($contentPath . '/hapus') . $query, 'attr') ?>" data-selection="konten">
    <?= csrf_field() ?>
    <?= $this->include('Admin/Components/selection_toolbar') ?><?php endif ?>
    <?php if ($resource === 'promo'): ?>
    <div class="admin-promo-grid">
        <?php foreach ($rows as $row): ?>
            <article class="admin-panel">
                <div class="admin-selection-card"><span class="admin-badge <?= $row['is_active'] ? 'admin-tone-approved' : 'admin-tone-pending_review' ?>"><?= $row['is_active'] ? 'Aktif' : 'Nonaktif' ?></span><label class="admin-selection-check"><input data-select-item type="checkbox" name="items[<?= (int) $row['id'] ?>]" value="<?= (int) $row['record_version'] ?>" aria-label="Pilih <?= esc($row[$definition['name']], 'attr') ?>"></label></div>
                <h2><?= esc($row['title']) ?></h2>
                <p class="admin-muted clamp-copy preserve-lines"><?= esc($row['description']) ?></p>
                <p class="admin-muted"><?= esc(jm_promo_period($row)) ?></p>
                <div class="admin-actions"><a class="text-link" href="<?= esc(site_url($contentPath . '/edit/' . $row['id']), 'attr') ?>">Edit</a><a class="text-link" href="<?= esc(site_url('admin/promo/barang/' . $row['id']), 'attr') ?>">Pilih barang</a><a class="text-link" href="<?= esc(site_url($contentPath . '/hapus/' . $row['id']), 'attr') ?>">Hapus</a></div>
            </article>
        <?php endforeach ?>
    </div>
    <?php else: ?>
    <div class="admin-table-scroll" tabindex="0" role="region" aria-label="Daftar konten"><table class="admin-table">
        <thead><tr><?php if ($resource !== 'tentang'): ?><th><span class="visually-hidden">Pilih</span></th><?php endif ?><th>Judul / Nama</th><?php if ($resource === 'produk'): ?><th>Kategori</th><?php endif ?><th>Informasi</th><th>Status</th><th>Tindakan</th></tr></thead>
        <tbody><?php foreach ($rows as $row): ?><tr>
            <?php if ($resource !== 'tentang'): ?><td><label class="admin-selection-check"><input data-select-item type="checkbox" name="items[<?= (int) $row['id'] ?>]" value="<?= (int) $row['record_version'] ?>" aria-label="Pilih <?= esc($row[$definition['name']], 'attr') ?>"></label></td><?php endif ?>
            <th scope="row"><?= esc($row[$definition['name']]) ?></th>
            <?php if ($resource === 'produk'): ?><td><?= esc($categories[$row['category_id']] ?? '') ?></td><?php endif ?>
            <td><?php if ($resource === 'homepage'): ?><?= esc($row['section_key'] . ' / ' . $row['item_key']) ?><?php elseif ($resource === 'banner-promo'): ?><?= esc(['auto' => 'Gradien bawaan', 'gradient' => 'Gradien pilihan', 'photo' => 'Foto background'][$row['background_mode']] ?? 'Gradien bawaan') ?><small class="d-block admin-muted">Teks <?= $row['text_position'] === 'right' ? 'kanan' : 'kiri' ?></small><?php elseif ($resource === 'promo'): ?><?= esc(jm_promo_period($row)) ?><?php elseif ($resource === 'produk-promo'): ?><del class="admin-muted"><?= esc(jm_rupiah((int) $row['normal_price'])) ?></del> <strong><?= esc(jm_rupiah((int) $row['promo_price'])) ?></strong><small class="d-block admin-muted">Hemat <?= jm_saving_percent((int) $row['normal_price'], (int) $row['promo_price']) ?>% · <?= esc($promoTitles[$row['promo_id']] ?? '') ?></small><?php elseif ($resource === 'produk'): ?><?php if ($row['normal_price'] === null): ?><span class="admin-muted">Harga belum diisi</span><?php else: ?><?= esc(jm_rupiah((int) $row['normal_price'])) ?><?php endif ?><?php if ($row['unit'] !== null): ?><small class="d-block admin-muted"><?= esc($row['unit']) ?></small><?php endif ?><?php elseif ($resource === 'cabang'): ?><?= esc($row['address']) ?><?php if ($row['opening_hours']): ?><small class="d-block admin-muted"><?= esc($row['opening_hours']) ?></small><?php endif ?><?php else: ?><?= esc($row['slug'] ?? 'Profil utama') ?><?php endif ?></td>
            <td><span class="admin-badge <?= ($row['is_active'] ?? 1) ? 'admin-tone-approved' : 'admin-tone-pending_review' ?>"><?= ($row['is_active'] ?? 1) ? 'Aktif' : 'Nonaktif' ?></span><?php if (isset($row['display_order'])): ?><small class="d-block admin-muted">Urutan <?= (int) $row['display_order'] ?></small><?php endif ?><?php if ($resource === 'banner-promo' && $row['is_active'] && ! in_array($row['id'], $shownSlides)): ?><small class="d-block admin-muted">Belum tampil, carousel sudah berisi <?= count($shownSlides) ?> slide</small><?php endif ?></td>
            <td><div class="admin-actions"><a class="text-link" href="<?= esc(site_url($contentPath . '/edit/' . $row['id']), 'attr') ?>">Edit</a><?php if ($resource !== 'tentang'): ?><a class="text-link" href="<?= esc(site_url($contentPath . '/hapus/' . $row['id']), 'attr') ?>">Hapus</a><?php endif ?></div></td>
        </tr><?php endforeach ?></tbody>
    </table></div><?php endif ?>
    <?php if ($resource !== 'tentang'): ?></form><?php endif ?>
    <?php endif ?>
    <?= $this->include('Admin/Components/pagination') ?>
</section>
<?php if ($hasPagePreview): ?><?= $this->include('Admin/Components/homepage_preview') ?></div><?php endif ?>
<?= $this->endSection() ?>
