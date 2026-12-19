<?= $this->extend('Layouts/admin') ?>
<?= $this->section('dashboard') ?>
<?php
$contentPath = 'admin/' . \Config\AdminContent::path($resource);
$homepageEditor = in_array($resource, ['homepage', 'kategori', 'produk', 'latar-produk'], true);
$livePreviewEditor = $homepageEditor || in_array($resource, ['tentang', 'banner-promo', 'promo'], true);
$returnPath = $resource === 'homepage' && ! $heroEditor ? 'admin/homepage/bagian' : $contentPath;
$formFields = $definition['fields'];
$formTimezone = \App\Services\SiteTimezone::valid($row['input_timezone'] ?? null) ? $row['input_timezone'] : jm_timezone_code();
if ($resource === 'promo') {
    foreach (['starts_at', 'ends_at'] as $dateField) {
        $formFields[$dateField][0] = str_replace('WIB', $formTimezone, $formFields[$dateField][0]);
    }
}
$formAction = $contentPath . (isset($row['id']) ? '/edit/' . $row['id'] : '/tambah');
if ($resource === 'latar-produk') {
    $formFields = [];
    $formAction = $contentPath;
    $returnPath = 'admin/homepage/produk';
}
if ($resource === 'banner-promo') { $formFields = []; }
if ($resource === 'pengaturan-carousel') { $formAction = $contentPath; $returnPath = 'admin/promo/banner-carousel'; }
if ($heroEditor) {
    $keys = ['title', 'body', 'cta_label', 'cta_url', 'cta2_label', 'cta2_url', 'image_key', 'display_order', 'is_active'];
    $formFields = array_replace(array_fill_keys($keys, null), array_intersect_key($formFields, array_flip($keys)));
}
?>
<header class="admin-heading admin-panel-head">
    <div><h1><?= esc($resource === 'homepage' ? 'Editor Halaman Utama' : $pageTitle) ?></h1>
    <?php if ($livePreviewEditor): ?><p class="admin-muted">Kelola konten dan lihat perubahannya sebelum menyimpan.</p><?php else: ?><a class="text-link" href="<?= esc(site_url($returnPath), 'attr') ?>">← Kembali ke daftar</a><?php endif ?></div>
    <?php if ($homepageEditor): ?><a class="btn jm-btn jm-btn-secondary" data-preview-public-link href="<?= esc(url_to('public.home'), 'attr') ?>" target="_blank" rel="noopener">Lihat website</a><?php endif ?>
</header>
<?= $this->setVar('guide', \Config\AdminGuide::content($resource, 'form', $row, $heroEditor))->include('Admin/Components/page_guide') ?>
<?php if ($homepageEditor): ?><?= $this->include('Admin/Components/homepage_tabs') ?><?php endif ?>
<?php if (in_array($resource, ['tentang', 'cabang'], true)): ?><?= $this->include('Admin/Components/about_tabs') ?><?php endif ?>
<?php if (in_array($resource, ['promo', 'banner-promo', 'pengaturan-carousel', 'produk-promo'], true)): ?><?= $this->include('Admin/Components/promo_tabs') ?><?php endif ?>
<?php if ($resource === 'promo'): ?><div class="promo-editor"><?php elseif ($livePreviewEditor): ?><div class="homepage-editor"><?php endif ?>
<section class="admin-panel">
    <?php if ($heroEditor): ?><h2>Banner Utama Beranda</h2><?php endif ?>
    <?php if ($resource === 'pengaturan-carousel'): ?><p class="admin-muted">Berlaku untuk seluruh slide di halaman Promo. Durasi umum 3–15 detik dipakai slide yang durasinya tidak diisi sendiri. Geser otomatis berhenti sementara saat kursor berada di atas carousel atau saat disentuh di ponsel. Pengunjung yang mengaktifkan “kurangi gerakan” di perangkatnya tidak melihat geser otomatis maupun animasi teks.</p><?php endif ?>
    <p class="admin-muted">Kolom bertanda * wajib diisi. Pengaturan opsional boleh dikosongkan.</p>
    <?php if ($errors !== []): ?><div class="admin-error" role="alert"><strong>Periksa data berikut:</strong><ul><?php foreach ($errors as $error): ?><li><?= esc($error) ?></li><?php endforeach ?></ul><p>Pilih ulang berkas gambar bila ada unggahan.</p></div><?php endif ?>
    <form method="post" enctype="multipart/form-data" action="<?= esc(site_url($formAction), 'attr') ?>" class="admin-edit-form" data-edit-resource="<?= esc($resource, 'attr') ?>" data-edit-id="<?= (int) ($row['id'] ?? 0) ?>" data-admin-submit<?= $livePreviewEditor ? ' data-home-editor' : '' ?><?= $resource === 'promo' ? ' data-promo-editor data-preview-image-field="banner_key"' : '' ?><?= $resource === 'latar-produk' ? ' data-products-background-editor' : '' ?><?= $resource === 'tentang' ? ' data-about-editor data-preview-image-field="hero_background_key"' : '' ?><?= $resource === 'banner-promo' ? ' data-carousel-editor' : '' ?>>
        <?php if ($livePreviewEditor): ?><input type="hidden" name="preview_resource" value="<?= esc($resource, 'attr') ?>"><input type="hidden" name="preview_id" value="<?= (int) ($row['id'] ?? 0) ?>"><input type="hidden" data-preview-csrf value="<?= esc(csrf_token(), 'attr') ?>"><?php endif ?>
        <?= csrf_field() ?><input type="hidden" name="record_version" value="<?= (int) ($row['record_version'] ?? 1) ?>">
        <?php if ($resource === 'promo'): ?><input type="hidden" name="input_timezone" value="<?= esc($formTimezone, 'attr') ?>"><?php endif ?>
        <?php if ($heroEditor): ?><input type="hidden" name="section_key" value="hero"><input type="hidden" name="item_key" value="main"><?php endif ?>
        <div class="admin-form-grid">
        <?php if ($resource === 'latar-produk'): ?><?= $this->include('Admin/Components/products_background') ?><?php endif ?>
        <?php if ($resource === 'banner-promo'): ?><?= $this->include('Admin/Components/carousel_fields') ?><?php endif ?>
        <?php foreach ($formFields as $key => [$label, $type, $rule]): $value = $row[$key] ?? ($type === 'number' ? '0' : ''); $required = str_starts_with($rule, 'required') ? ' required' : ''; $fieldHelp = \Config\AdminGuide::field($resource, $key); $helpAttribute = $fieldHelp === null ? '' : ' aria-describedby="' . esc($key . '-guide', 'attr') . '"'; ?>
            <?php if ($resource === 'tentang' && $key === 'hero_background_mode'): ?><?= $this->include('Admin/Components/about_background') ?><?php continue; endif ?>
            <?php if ($resource === 'homepage' && in_array($key, ['cta2_label', 'cta2_url'], true) && ! $heroEditor && ! in_array($row['section_key'] ?? '', ['hero', 'services_hero'], true)) { continue; } ?>
            <?php if ($resource === 'tentang' && in_array($key, ['hero_gradient_start', 'hero_gradient_end', 'hero_gradient_angle', 'hero_background_key'], true)) { continue; } ?>
            <?php if ($resource === 'promo' && $key === 'card_background_mode'): ?><?= $this->include('Admin/Components/promo_background') ?><?php continue; endif ?>
            <?php if ($resource === 'promo' && in_array($key, ['card_background_color', 'card_background_key'], true)) { continue; } ?>
            <?php if ($key === 'slug'): ?><?= $this->include('Admin/Components/content_link') ?><?php continue; endif ?>
            <?php if ($resource === 'tentang' && $key === 'latitude'): ?><input type="hidden" name="latitude" value="<?= esc($row['latitude'] ?? '', 'attr') ?>"><input type="hidden" name="longitude" value="<?= esc($row['longitude'] ?? '', 'attr') ?>"><?php continue; endif ?>
            <?php if ($resource === 'cabang' && $key === 'latitude'): ?><?= $this->include('Admin/Components/map_location') ?><?php continue; endif ?>
            <?php if (in_array($resource, ['tentang', 'cabang'], true) && $key === 'longitude') { continue; } ?>
            <div class="admin-field<?= $type === 'textarea' || $type === 'image' || ($heroEditor && $key === 'title') ? ' admin-span' : '' ?>">
                <?php if ($type === 'checkbox'): ?>
                    <label class="admin-check"><input type="checkbox" name="<?= esc($key, 'attr') ?>" value="1"<?= (int) $value === 1 ? ' checked' : '' ?><?= $helpAttribute ?>> <?= esc($label) ?></label>
                <?php else: ?><label for="<?= esc($key, 'attr') ?>"><?= esc($label) ?><?= $required || ($resource === 'promo' && $key === 'banner_key' && ! $value) ? ' *' : '' ?></label>
                    <?php if ($type === 'textarea'): ?>
                        <textarea class="form-control" rows="5" id="<?= esc($key, 'attr') ?>" name="<?= esc($key, 'attr') ?>" maxlength="12000"<?= $required ?><?= $helpAttribute ?>><?= esc($value) ?></textarea>
                    <?php elseif ($type === 'image'): ?>
                        <?php $quality = \Config\AdminContent::imageRequirements($resource, $key, $row['section_key'] ?? ''); $savedSize = null; if ($value && jm_media_key_is_valid($value)) { $savedSize = @getimagesize(WRITEPATH . 'uploads/media/' . $value); } ?>
                        <?php if ($value && isset($row['id'])): ?><img class="admin-image-preview" src="<?= esc(site_url($contentPath . '/gambar/' . $row['id'] . '/' . $key), 'attr') ?>" alt="Gambar tersimpan"><?php if ($resource !== 'promo'): ?><label class="admin-check"><input type="checkbox" name="remove_<?= esc($key, 'attr') ?>" value="1"> Hapus gambar ini setelah disimpan</label><?php endif ?><?php endif ?>
                        <?php if ($savedSize !== false && $savedSize !== null): ?><p class="<?= $savedSize[0] < $quality['width'] || $savedSize[1] < $quality['height'] ? 'admin-error' : 'admin-muted' ?>">Gambar saat ini: <?= $savedSize[0] ?> × <?= $savedSize[1] ?> piksel. <?= $savedSize[0] < $quality['width'] || $savedSize[1] < $quality['height'] ? 'Resolusinya masih rendah. Ganti dengan berkas asli yang lebih tajam.' : 'Resolusi sudah memenuhi ketentuan.' ?></p><?php endif ?>
                        <input class="form-control" type="file" id="<?= esc($key, 'attr') ?>" name="<?= esc($key, 'attr') ?>" accept="image/jpeg,image/png,image/webp" data-image-input data-min-width="<?= $quality['width'] ?>" data-min-height="<?= $quality['height'] ?>"<?= $resource === 'homepage' ? ' data-section-quality="' . esc(json_encode(['strength' => \Config\AdminContent::imageRequirements('homepage', $key, 'strength'), 'default' => \Config\AdminContent::imageRequirements('homepage', $key)]), 'attr') . '"' : '' ?>>
                        <small class="admin-muted">Pilih gambar JPG, PNG, atau WebP, maksimal 3 MB. <?= $value ? 'Pilih gambar baru untuk mengganti. Jika tidak dipilih, gambar saat ini tetap digunakan.' : ($resource === 'promo' ? 'Gambar promo wajib dipilih sebelum menyimpan.' : 'Boleh dikosongkan jika belum ada gambar.') ?></small><img class="admin-image-preview" alt="Pratinjau gambar pilihan" data-image-preview hidden>
                        <small class="admin-muted" data-image-requirements>Minimal <?= $quality['width'] ?> × <?= $quality['height'] ?> piksel. <?= esc($quality['recommended']) ?>. Gambar asli disimpan tanpa mengecilkan resolusi.</small><p class="admin-muted" data-image-quality role="status"></p>
                    <?php elseif ($type === 'category' || $type === 'section'): ?>
                        <select class="form-select" id="<?= esc($key, 'attr') ?>" name="<?= esc($key, 'attr') ?>"<?= $required ?><?= $helpAttribute ?>>
                            <option value=""><?= $required ? 'Pilih ' . esc(strtolower($label)) : 'Tanpa kategori khusus' ?></option>
                            <?php $options = $type === 'section' ? ['hero' => 'Banner utama beranda', 'vendor_cta' => 'Ajakan mendaftar sebagai vendor', 'strength' => 'Keunggulan perusahaan', 'promo_hero' => 'Banner halaman Promo', 'services_hero' => 'Banner halaman Layanan'] : array_column($categories, 'name', 'id'); foreach ($options as $option => $caption): ?><option value="<?= esc((string) $option, 'attr') ?>"<?= (string) $value === (string) $option ? ' selected' : '' ?>><?= esc($caption) ?></option><?php endforeach ?>
                        </select>
                    <?php elseif ($type === 'promo'): ?>
                        <select class="form-select" id="<?= esc($key, 'attr') ?>" name="<?= esc($key, 'attr') ?>" required>
                            <option value="">Pilih promo</option>
                            <?php foreach ($carouselPromoOptions as $option): ?><option value="<?= (int) $option['id'] ?>"<?= (string) $value === (string) $option['id'] ? ' selected' : '' ?>><?= esc($option['title']) ?><?= $option['is_active'] ? '' : ' (nonaktif)' ?></option><?php endforeach ?>
                        </select><small class="admin-muted">Barang tampil dengan harga promo selama jadwal promo ini.</small>
                    <?php elseif ($type === 'product'): ?>
                        <select class="form-select" id="<?= esc($key, 'attr') ?>" name="<?= esc($key, 'attr') ?>" required>
                            <option value="">Pilih barang</option>
                            <?php foreach ($productOptions as $option): ?><option value="<?= (int) $option['id'] ?>" data-price="<?= (int) $option['normal_price'] ?>"<?= (string) $value === (string) $option['id'] ? ' selected' : '' ?>><?= esc($option['category_name'] . ' · ' . trim($option['name'] . ' ' . $option['unit']) . ' · ' . ((int) $option['normal_price'] > 0 ? jm_rupiah((int) $option['normal_price']) : 'harga belum diisi')) ?></option><?php endforeach ?>
                        </select><small class="admin-muted">Nama, foto, dan harga normal barang diatur di menu Homepage, tab Produk.</small>
                    <?php elseif ($type === 'price'): ?>
                        <input class="form-control" type="text" inputmode="numeric" id="<?= esc($key, 'attr') ?>" name="<?= esc($key, 'attr') ?>" value="<?= esc((string) $value, 'attr') ?>" maxlength="15" placeholder="Contoh: 12.500" autocomplete="off"<?= $required ?>>
                        <?php if ($key === 'normal_price'): ?><small class="admin-muted">Tampil di website. Wajib diisi sebelum barang bisa ikut promo.</small><?php endif ?>
                        <?php if ($key === 'promo_price'): ?><small class="admin-muted" data-price-saving role="status">Harus lebih rendah dari harga normal. Persen hemat dihitung otomatis.</small><?php endif ?>
                    <?php elseif ($key === 'icon_name'): ?>
                        <?php $icons = ['' => 'Tanpa ikon khusus', 'bi-shop' => 'Toko', 'bi-box-seam' => 'Produk / paket', 'bi-truck' => 'Pengiriman', 'bi-basket' => 'Belanja', 'bi-people' => 'Kerja sama', 'bi-clipboard-check' => 'Pendaftaran', 'bi-headset' => 'Bantuan']; if ($value !== '' && ! isset($icons[$value])) { $icons[$value] = 'Ikon yang sudah digunakan'; } ?>
                        <select class="form-select" name="icon_name" id="icon_name"<?= $helpAttribute ?>><?php foreach ($icons as $icon => $caption): ?><option value="<?= esc($icon, 'attr') ?>"<?= $value === $icon ? ' selected' : '' ?>><?= esc($caption) ?></option><?php endforeach ?></select>
                    <?php else: ?>
                        <?php preg_match('/max_length\[(\d+)\]/', $rule, $max); ?>
                        <input class="form-control" type="<?= esc($type, 'attr') ?>" id="<?= esc($key, 'attr') ?>" name="<?= esc($key, 'attr') ?>" value="<?= esc((string) $value, 'attr') ?>"<?= $required ?><?= $helpAttribute ?><?= isset($max[1]) ? ' maxlength="' . (int) $max[1] . '"' : '' ?><?= $type === 'number' ? ($key === 'interval_seconds' ? ' min="3" max="15" step="1"' : ' min="0" max="99999" step="1"') : '' ?>>
                    <?php endif ?>
                    <?php if ($key === 'item_key'): ?><small class="admin-muted">Gunakan main untuk hero, banner, dan ajakan vendor. Keunggulan memakai kunci unik, contoh pelayanan. Hanya huruf kecil, angka, - atau _.</small><?php endif ?>
                    <?php if ($key === 'cta_url'): ?><small class="admin-muted">Opsional. Isi alamat dalam website, misalnya /promo atau /pengajuan-vendor. Isi bersama Teks tombol, atau kosongkan keduanya. Alamat website lain tidak diterima.</small><?php endif ?>
                    <?php if ($key === 'cta2_url'): ?><small class="admin-muted">Opsional. Tombol kedua di samping tombol utama. Kosongkan keduanya untuk memakai tombol bawaan “Ajukan Produk” ke /pengajuan-vendor.</small><?php endif ?>
                    <?php if ($key === 'display_order'): ?><small class="admin-muted">Angka lebih kecil tampil lebih dulu. Contoh: 1, 2, lalu 3.</small><?php endif ?>
                    <?php if ($resource === 'promo' && $key === 'description'): ?><small class="admin-muted">Jelaskan penawaran, produk, dan syarat promo. Contoh: Diskon 10% untuk produk pilihan selama persediaan masih ada.</small><?php endif ?>
                    <?php if ($resource === 'promo' && $key === 'category_id'): ?><small class="admin-muted">Dipakai tombol filter di halaman Promo. Promo juga otomatis muncul di kategori barang-barangnya. Boleh dikosongkan.</small><?php endif ?>
                    <?php if ($key === 'unit'): ?><small class="admin-muted">Contoh penulisan: 1 liter, 500 gram, atau isi 5.</small><?php endif ?>
                    <?php if ($resource === 'tentang' && $key === 'address'): ?><small class="admin-muted">Alamat kontak utama untuk footer dan Detail Kontak. Lokasi serta peta setiap cabang dikelola di tab Lokasi Cabang.</small><?php endif ?>
                    <?php if ($resource === 'cabang' && $key === 'address'): ?><small class="admin-muted">Isi alamat lengkap cabang yang benar. Jika titik lokasi belum diisi, tombol Buka peta menggunakan alamat ini untuk mencari lokasi.</small><?php endif ?>
                    <?php if ($key === 'opening_hours'): ?><small class="admin-muted">Isi hanya jika sudah diketahui, misalnya Senin–Sabtu, 08.00–21.00 WITA. Cantumkan zona waktu cabang yang sesuai.</small><?php endif ?>
                <?php endif ?>
                <?php if ($fieldHelp !== null): ?><small class="admin-muted admin-field-help" id="<?= esc($key . '-guide', 'attr') ?>"><?= esc($fieldHelp) ?></small><?php endif ?>
                <?php if (isset($errors[$key])): ?><p class="admin-error"><?= esc($errors[$key]) ?></p><?php endif ?>
            </div>
        <?php endforeach ?>
        <?php if ($resource === 'promo'): ?><div class="admin-field admin-span admin-form-note"><strong>Jadwal penayangan promo</strong><p class="admin-muted">Waktu formulir menggunakan <?= esc($formTimezone) ?>. Promo hanya tampil jika diaktifkan dan sudah masuk jadwal.</p><p class="admin-muted" data-promo-schedule role="status">Pilih tanggal dan jam mulai serta berakhirnya promo.</p></div><?php endif ?>
        </div>
        <div class="admin-actions"><button type="submit" class="btn jm-btn jm-btn-primary">Simpan perubahan</button><a class="btn jm-btn jm-btn-secondary" href="<?= esc(site_url($returnPath), 'attr') ?>">Batal</a></div>
    </form>
</section>
<?php if ($resource === 'promo'): ?><div class="promo-preview-stack"><?= $this->include('Admin/Components/homepage_preview') ?><?= $this->include('Admin/Components/promo_preview') ?></div></div>
<?php elseif ($livePreviewEditor): ?><?= $this->include('Admin/Components/homepage_preview') ?></div><?php endif ?>
<?= $this->endSection() ?>
