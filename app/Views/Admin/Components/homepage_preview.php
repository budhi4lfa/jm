<?php
$savedPreview = in_array($resource, ['tentang', 'layanan'], true);
$previewTitle = $savedPreview ? 'Pratinjau halaman publik' : 'Pratinjau beranda';
if ($resource === 'latar-produk') { $previewTitle = 'Pratinjau bagian Produk'; }
if ($resource === 'tentang') { $previewTitle = 'Pratinjau Tentang Kami'; }
$previewUrl = $savedPreview ? url_to('admin.content.preview', $resource) : url_to('admin.homepage.preview');
if ($resource === 'banner-promo') { $previewTitle = 'Pratinjau Banner Carousel'; $previewUrl = site_url('admin/promo/banner-carousel/preview/' . (int) ($row['id'] ?? 0)); }
?>
<aside class="homepage-preview" aria-label="<?= esc($previewTitle, 'attr') ?>" data-home-preview<?= $resource === 'latar-produk' ? ' data-preview-section="produk"' : '' ?>>
    <div class="homepage-preview-bar"><span><i class="bi bi-display" aria-hidden="true"></i> <?= esc($previewTitle) ?></span><span role="status" data-preview-status>Memuat…</span></div>
    <div class="homepage-preview-scroll" tabindex="0">
        <div data-preview-surface>
            <iframe src="<?= esc($previewUrl, 'attr') ?>" title="<?= esc($previewTitle, 'attr') ?>" sandbox="allow-same-origin" tabindex="-1" inert></iframe>
        </div>
    </div>
</aside>
