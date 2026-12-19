<?php
$savedPreview = in_array($resource, ['tentang', 'layanan'], true);
$previewTitle = $savedPreview ? 'Pratinjau halaman publik' : 'Pratinjau beranda';
if ($resource === 'latar-produk') { $previewTitle = 'Pratinjau bagian Produk'; }
if ($resource === 'tentang') { $previewTitle = 'Pratinjau Tentang Kami'; }
$previewUrl = $savedPreview ? url_to('admin.content.preview', $resource) : url_to('admin.homepage.preview');
$previewHome = in_array($resource, ['homepage', 'kategori', 'produk', 'latar-produk'], true);
$frontendUrl = $resource === 'tentang' ? url_to('public.about') : ($resource === 'layanan' ? url_to('public.services') : url_to('public.home'));
if (! empty($isContentForm) && $resource === 'homepage' && in_array($row['section_key'] ?? '', ['services_hero', 'promo_hero'], true)) {
    $previewHome = false;
    $previewTitle = $row['section_key'] === 'services_hero' ? 'Pratinjau banner Layanan' : 'Pratinjau banner pengganti Promo';
    $previewUrl .= '?section=' . $row['section_key'];
    $frontendUrl = $row['section_key'] === 'services_hero' ? url_to('public.services') : url_to('public.promos');
}
if (in_array($resource, ['promo', 'produk-promo', 'banner-promo'], true)) {
    $previewTitle = 'Pratinjau halaman Promo'; $previewUrl = url_to('admin.content.preview', 'promo'); $frontendUrl = url_to('public.promos');
    if (! empty($isContentForm) && $resource === 'banner-promo') {
        $previewTitle = 'Pratinjau Banner Carousel'; $previewUrl = site_url('admin/promo/banner-carousel/preview/' . (int) ($row['id'] ?? 0));
    }
    if (! empty($isContentForm) && $resource === 'promo') {
        $previewTitle = 'Pratinjau detail promo'; $previewUrl = site_url('admin/preview/promo/' . (int) ($row['id'] ?? 0));
        if (! empty($row['slug'])) $frontendUrl = url_to('public.promo', $row['slug']);
    }
}
$titlePages = $resource === 'judul-bagian' ? ['home' => ['Beranda', url_to('admin.homepage.preview'), url_to('public.home')],
    'promo' => ['Promo', url_to('admin.content.preview', 'promo'), url_to('public.promos')],
    'layanan' => ['Layanan', url_to('admin.content.preview', 'layanan'), url_to('public.services')]] : [];
if ($titlePages !== []) { $previewTitle = 'Pratinjau judul bagian'; }
if ($previewHome && ($previewCategory ?? '') !== '') {
    $previewUrl .= '?kategori=' . rawurlencode($previewCategory);
    $frontendUrl .= '?kategori=' . rawurlencode($previewCategory) . '#produk';
}
?>
<aside class="homepage-preview" aria-label="<?= esc($previewTitle, 'attr') ?>" data-preview-viewer data-preview-kind="frame" data-home-preview data-preview-resource="<?= esc($resource, 'attr') ?>"<?= in_array($resource, ['kategori', 'produk', 'latar-produk'], true) ? ' data-preview-section="produk"' : '' ?>>
    <div class="homepage-preview-bar"><span><i class="bi bi-display" aria-hidden="true"></i> <?= esc($previewTitle) ?></span><span role="status" data-preview-status>Memuat…</span></div>
    <?= $this->include('Admin/Components/preview_controls') ?>
    <div class="preview-display-controls">
        <div><label for="preview-screen">Ukuran layar preview</label><select class="form-select" id="preview-screen" data-preview-screen><option value="auto">Sesuai layar browser</option><option value="1366">Desktop · 1366 px</option><option value="820">Tablet · 820 px</option><option value="390">Ponsel · 390 px</option></select></div>
        <?php if ($titlePages !== []): ?><div><label for="preview-title-page">Halaman</label><select class="form-select" id="preview-title-page" data-section-title-page><?php foreach ($titlePages as $pageKey => [$pageLabel, $pageUrl, $pagePublic]): ?><option value="<?= esc($pageUrl, 'attr') ?>" data-frontend="<?= esc($pagePublic, 'attr') ?>"><?= esc($pageLabel) ?></option><?php endforeach ?></select></div><?php endif ?>
        <?php if ($previewHome): ?><div><label for="preview-category">Tampilan produk</label><select class="form-select" id="preview-category" data-preview-category><option value="">Beranda · Produk Terbaru</option><?php foreach ($previewCategories ?? [] as $previewOption): ?><option value="<?= esc($previewOption['slug'], 'attr') ?>"<?= ($previewCategory ?? '') === $previewOption['slug'] ? ' selected' : '' ?>><?= esc($previewOption['name']) ?></option><?php endforeach ?></select></div><?php endif ?>
        <?php if ($previewHome): ?><label class="preview-follow-control"><input type="checkbox" data-preview-follow-frontend<?= ! empty($previewFollowFrontend) ? ' checked' : '' ?>> Ikuti kategori dan ukuran layar frontend</label><?php endif ?>
        <a class="text-link" href="<?= esc($frontendUrl, 'attr') ?>" target="_blank" rel="noopener" data-preview-public-link data-preview-frontend-link>Buka frontend ↗</a>
    </div>
    <p class="preview-size-note" data-preview-dimensions>Preview diperkecil agar muat. Susunan mengikuti ukuran layar yang dipilih. Frontend menggunakan data yang sudah disimpan.</p>
    <p class="preview-edit-hint" data-preview-edit-hint>Klik bagian preview untuk melihat keterangan, lalu pilih “Edit bagian ini”.</p>
    <div class="homepage-preview-scroll" tabindex="0">
        <div data-preview-surface>
            <iframe src="<?= esc($previewUrl, 'attr') ?>" title="<?= esc($previewTitle, 'attr') ?>" sandbox="allow-same-origin"></iframe>
        </div>
    </div>
</aside>
