<?php
$formTimezone = \App\Services\SiteTimezone::valid($row['input_timezone'] ?? null) ? $row['input_timezone'] : jm_timezone_code();
$backgroundKey = $row['card_background_key'] ?? null;
$backgroundSaved = $backgroundKey && jm_media_url('promo-card', $backgroundKey) !== null && isset($row['id'])
    ? site_url('admin/promo/gambar/' . $row['id'] . '/card_background_key') : null;
$previewPeriod = 'Periode promo';
try {
    if (! empty($row['starts_at']) && ! empty($row['ends_at'])) {
        $previewDates = [];
        foreach (['starts_at', 'ends_at'] as $dateField) {
            $previewDates[$dateField] = (new DateTimeImmutable($row[$dateField], new DateTimeZone(\App\Services\SiteTimezone::ZONES[$formTimezone][0])))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        }
        $previewPeriod = jm_promo_period($previewDates, new DateTimeZone(\App\Services\SiteTimezone::ZONES[$formTimezone][0]));
    }
} catch (Exception) { /* Keep the hint when a submitted date is invalid. */ }
?>
<aside class="admin-panel promo-preview" aria-label="Pratinjau kartu promo" data-preview-viewer data-preview-kind="inline">
    <h2>Pratinjau kartu promo</h2>
    <?= $this->include('Admin/Components/preview_controls') ?>
    <p class="admin-muted">Perubahan terlihat langsung di sini dan diterapkan ke Beranda setelah disimpan.</p>
    <h3 class="promo-preview-caption">Promo Terbaru</h3>
    <p class="preview-edit-hint">Klik bagian kartu untuk melihat keterangan, lalu pilih “Edit bagian ini”.</p>
    <div class="preview-zoom-viewport" data-preview-zoom-viewport><div data-preview-zoom-surface><div data-preview-zoom-content><div data-promo-latest-preview>
        <?php $cardPreviewImage = $backgroundSaved; $cardPreviewPeriod = $previewPeriod; $promo = $row + ['title' => '', 'description' => '']; $promoBannerPreview = true; require APPPATH . 'Views/Public/Components/promo_banner.php'; ?>
    </div></div></div></div>
    <p class="admin-muted promo-preview-note" data-promo-preview-status role="status">Belum ada perubahan yang disimpan.</p>
</aside>
