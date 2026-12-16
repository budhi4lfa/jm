<?php
$backgroundKey = $row['card_background_key'] ?? null;
$backgroundSaved = $backgroundKey && jm_media_url('promo-card', $backgroundKey) !== null && isset($row['id'])
    ? site_url('admin/promo/gambar/' . $row['id'] . '/card_background_key') : null;
$previewPeriod = 'Periode promo';
try {
    if (! empty($row['starts_at']) && ! empty($row['ends_at'])) {
        $previewDates = [];
        foreach (['starts_at', 'ends_at'] as $dateField) {
            $previewDates[$dateField] = (new DateTimeImmutable($row[$dateField], new DateTimeZone('Asia/Jakarta')))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        }
        $previewPeriod = jm_promo_period($previewDates);
    }
} catch (Exception) { /* Keep the hint when a submitted date is invalid. */ }
?>
<aside class="admin-panel promo-preview" aria-label="Pratinjau kartu promo">
    <h2>Pratinjau kartu promo</h2>
    <p class="admin-muted">Perubahan terlihat langsung di sini dan diterapkan ke Beranda setelah disimpan.</p>
    <div data-promo-card-preview inert>
        <?php $offer = $row + ['title' => '']; $cardPreview = true; $cardPreviewImage = $backgroundSaved; $cardPreviewPeriod = $previewPeriod; require APPPATH . 'Views/Public/Components/home_promo_card.php'; ?>
    </div>
    <h3 class="promo-preview-caption">Promo Terbaru</h3>
    <div data-promo-latest-preview inert>
        <?php $promo = $row + ['title' => '', 'description' => '']; $promoBannerPreview = true; require APPPATH . 'Views/Public/Components/promo_banner.php'; ?>
    </div>
    <p class="admin-muted promo-preview-note" data-promo-preview-status role="status">Belum ada perubahan yang disimpan.</p>
</aside>
