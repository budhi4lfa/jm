<?= $this->extend('Layouts/public') ?>
<?= $this->section('content') ?>
<?= $this->include('Public/Components/promo_carousel') ?>

<section class="jm-section" id="promo-aktif" aria-labelledby="active-promo-heading">
    <div class="jm-container">
        <h2 id="active-promo-heading" class="section-title">Promo Aktif</h2>
        <p class="active-promos-intro">Temukan penawaran yang sedang berlangsung. Lihat detail untuk informasi dan ketentuan setiap promo.</p>
        <?php if ($promos === []): ?>
            <div class="empty-state active-promos-empty"><span class="active-promos-empty-icon" aria-hidden="true"><i class="bi bi-tags"></i></span><p>Belum ada promo aktif saat ini.</p><p class="active-promos-empty-hint">Silakan kunjungi halaman ini kembali untuk melihat penawaran berikutnya.</p></div>
        <?php else: ?>
            <div class="jm-grid promo-grid active-promos-grid" data-promo-count="<?= [1 => 'one', 2 => 'two', 4 => 'four'][count($promos)] ?? 'many' ?>">
                <?php foreach ($promos as $promo): ?>
                    <?php require APPPATH . 'Views/Public/Components/promo_card.php'; ?>
                <?php endforeach ?>
            </div>
        <?php endif ?>
    </div>
</section>
<?= $this->endSection() ?>
