<?= $this->extend('Layouts/admin') ?>
<?= $this->section('dashboard') ?>
<?php $resource = 'produk-promo'; $groups = []; foreach ($products as $product) { $groups[$product['category_name']][] = $product; } ?>
<header class="admin-heading admin-panel-head"><div><p class="admin-muted">Pilih barang untuk promo</p><h1><?= esc($promo['title']) ?></h1><a class="text-link" href="<?= esc(site_url('admin/promo'), 'attr') ?>">← Kembali ke daftar promo</a></div>
    <a class="btn jm-btn jm-btn-secondary" href="<?= esc(site_url('admin/homepage/produk/tambah'), 'attr') ?>"><i class="bi bi-plus-lg" aria-hidden="true"></i> Tambah barang baru</a>
</header>
<?= $this->setVar('guide', \Config\AdminGuide::page('promo-pick'))->include('Admin/Components/page_guide') ?>
<?php require APPPATH . 'Views/Admin/Components/promo_tabs.php'; ?>
<section class="admin-panel">
    <p class="admin-muted">Centang barang yang ikut promo ini (<?= esc(jm_promo_period($promo)) ?>), lalu isi diskonnya. Harga promo dihitung dari harga normal dan bisa diubah per barang di tab Produk Promo. Setelah promo berakhir, barang tetap tampil di kategorinya dengan harga normal.</p>
    <?php if ($error !== null): ?><div class="admin-error" role="alert"><?= esc($error) ?></div><?php endif ?>
    <?php if ($products === []): ?><p class="admin-empty">Belum ada barang. Tambahkan barang baru terlebih dahulu.</p>
    <?php else: ?>
    <form method="post" action="<?= esc(site_url('admin/promo/barang/' . $promo['id']), 'attr') ?>" data-admin-submit>
        <?= csrf_field() ?>
        <div class="admin-field promo-pick-discount"><label for="discount">Diskon untuk barang yang dicentang (%) *</label><input class="form-control" type="number" id="discount" name="discount" min="1" max="99" step="1" value="<?= esc($discount, 'attr') ?>" required></div>
        <div class="admin-search promo-pick-filter" data-pick-filter hidden>
            <div class="admin-field"><label for="pick-search">Cari barang</label><input class="form-control" type="search" id="pick-search" maxlength="80" autocomplete="off"></div>
            <div class="admin-field"><label for="pick-category">Kategori</label><select class="form-select" id="pick-category"><option value="">Semua kategori</option><?php foreach (array_keys($groups) as $category): ?><option><?= esc($category) ?></option><?php endforeach ?></select></div>
            <p class="admin-muted" data-pick-count aria-live="polite"></p>
        </div>
        <p class="admin-empty" data-pick-empty hidden>Tidak ada barang yang cocok. Ubah pencarian atau kategorinya.</p>
        <?php foreach ($groups as $category => $items): ?>
        <fieldset class="promo-pick-group" data-pick-group="<?= esc($category, 'attr') ?>"><legend><?= esc($category) ?></legend>
            <div class="promo-pick-list">
            <?php foreach ($items as $item): $taken = isset($chosen[$item['id']]); $priced = (int) $item['normal_price'] > 0; ?>
                <div class="promo-pick-item" data-pick-name="<?= esc($item['name'], 'attr') ?>"><label class="admin-check"><input type="checkbox" name="products[]" value="<?= (int) $item['id'] ?>"<?= $taken || ! $priced ? ' disabled' : '' ?><?= $taken || in_array((int) $item['id'], $selected, true) ? ' checked' : '' ?>>
                    <span><strong><?= esc($item['name']) ?></strong><small class="admin-muted"><?= esc(implode(' · ', array_filter([$item['unit'], $priced ? jm_rupiah((int) $item['normal_price']) : null]))) ?></small></span></label>
                    <?php if ($taken): ?><small class="promo-pick-note">Sudah di promo ini, <?= esc(jm_rupiah((int) $chosen[$item['id']]['promo_price'])) ?>. <a class="text-link" href="<?= esc(site_url('admin/promo/produk/edit/' . $chosen[$item['id']]['id']), 'attr') ?>">Ubah harga</a></small>
                    <?php elseif (! $priced): ?><small class="promo-pick-note">Harga normal belum diisi. <a class="text-link" href="<?= esc(site_url('admin/homepage/produk/edit/' . $item['id']), 'attr') ?>">Isi harga</a></small><?php endif ?>
                </div>
            <?php endforeach ?>
            </div>
        </fieldset>
        <?php endforeach ?>
        <div class="admin-actions"><button type="submit" class="btn jm-btn jm-btn-primary">Masukkan ke promo</button><a class="btn jm-btn jm-btn-secondary" href="<?= esc(site_url('admin/promo'), 'attr') ?>">Batal</a></div>
    </form>
    <?php endif ?>
</section>
<?= $this->endSection() ?>
