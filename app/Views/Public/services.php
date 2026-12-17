<?= $this->extend('Layouts/public') ?>
<?= $this->section('content') ?>
<?php $heroImage = jm_media_url('bagian', $hero['image_key'] ?? null); ?>

<section class="jm-container split-hero services-hero" aria-labelledby="service-heading">
    <div class="hero-copy">
        <p class="section-eyebrow">Jember Mart</p>
        <?= jm_animated_title('h1', $hero['title'] ?? 'Layanan Lengkap untuk Mitra Ritel Anda', $titleAnimations['services'] ?? \Config\TitleAnimation::DEFAULT, $titleAnimations['words']['services'] ?? 'Layanan', 'service-heading') ?>
        <p class="hero-lead preserve-lines"><?= esc($hero['body'] ?? 'Jelajahi layanan yang tersedia dan informasi kemitraan untuk calon vendor.') ?></p>
        <div class="button-row">
            <a class="btn jm-btn jm-btn-primary" href="#daftar-layanan">Lihat layanan</a>
            <a class="btn jm-btn jm-btn-secondary" href="<?= esc(url_to('public.vendor'), 'attr') ?>">Ajukan Produk</a>
        </div>
    </div>
    <figure class="hero-media services-media">
        <img src="<?= esc($heroImage ?? base_url('assets/images/ritel-ilustrasi.webp'), 'attr') ?>" alt="<?= $heroImage === null ? 'Ilustrasi suasana belanja' : 'Banner layanan Jember Mart' ?>" width="1440" height="960" fetchpriority="high">
    </figure>
</section>

<section class="jm-section section-soft" id="daftar-layanan" aria-labelledby="service-list-heading">
    <div class="jm-container">
        <div class="service-intro"><h2 id="service-list-heading" class="section-title">Layanan yang Tersedia di Jember Mart</h2><p>Kenali layanan yang tersedia dan temukan informasi yang Anda perlukan untuk berbelanja atau menjalin kerja sama.</p></div>
        <?php if ($services === []): ?>
            <div class="empty-state services-empty"><span aria-hidden="true"><i class="bi bi-shop"></i></span><p>Daftar layanan belum tersedia.</p><p>Informasi layanan akan ditampilkan setelah tersedia.</p></div>
        <?php else: ?>
            <div class="jm-grid service-grid services-list-grid" data-service-count="<?= count($services) === 1 ? 'one' : (count($services) === 2 ? 'two' : 'many') ?>">
                <?php foreach ($services as $service): ?>
                    <?php
                    $serviceImage = jm_media_url('layanan', $service['image_key']);
                    $icon = $service['icon_name'] ?? '';
                    $icon = in_array($icon, ['bi-shop', 'bi-box-seam', 'bi-truck', 'bi-basket', 'bi-people', 'bi-clipboard-check', 'bi-headset', 'bi-bag', 'bi-cart', 'bi-credit-card', 'bi-phone', 'bi-tags', 'bi-clock', 'bi-gift', 'bi-geo-alt'], true) ? $icon : 'bi-shop';
                    ?>
                    <article class="surface-card service-card service-list-card">
                        <div class="service-list-media" data-has-image="<?= $serviceImage !== null ? '1' : '0' ?>">
                            <span class="service-list-fallback" aria-hidden="true"><i class="bi <?= esc($icon, 'attr') ?>"></i><span>Layanan Jember Mart</span></span>
                            <?php if ($serviceImage !== null): ?><img src="<?= esc($serviceImage, 'attr') ?>" alt="" width="1280" height="720" loading="lazy"><?php endif ?>
                        </div>
                        <div class="service-list-copy"><h3><?= esc($service['title']) ?></h3>
                            <?php if (mb_strlen($service['description']) > 320): $serviceExcerpt = mb_substr($service['description'], 0, 180); $serviceExcerpt = preg_replace('/\s+\S*$/u', '', $serviceExcerpt); ?>
                                <details class="service-description"><summary><span class="service-description-preview"><?= esc($serviceExcerpt) ?>…</span><span class="service-description-toggle"><span class="service-description-more">Baca deskripsi lengkap</span><span class="service-description-less">Ringkas deskripsi</span><i class="bi bi-chevron-down" aria-hidden="true"></i></span></summary><p class="preserve-lines"><?= esc($service['description']) ?></p></details>
                            <?php else: ?><p class="preserve-lines"><?= esc($service['description']) ?></p><?php endif ?>
                        </div>
                    </article>
                <?php endforeach ?>
            </div>
        <?php endif ?>
    </div>
</section>

<nav class="service-shortcuts services-quick-nav" aria-label="Jelajahi layanan">
    <div class="jm-container">
        <a href="#daftar-layanan"><span class="service-shortcut-icon" aria-hidden="true"><i class="bi bi-shop"></i></span><span class="service-shortcut-copy"><strong>Layanan</strong><small>Kenali layanan kami</small></span><i class="bi bi-arrow-down service-shortcut-arrow" aria-hidden="true"></i></a>
        <a href="<?= esc(url_to('public.home') . '#produk', 'attr') ?>"><span class="service-shortcut-icon" aria-hidden="true"><i class="bi bi-box-seam"></i></span><span class="service-shortcut-copy"><strong>Produk</strong><small>Jelajahi produk</small></span><i class="bi bi-arrow-up-right service-shortcut-arrow" aria-hidden="true"></i></a>
        <a href="#form-pengajuan"><span class="service-shortcut-icon" aria-hidden="true"><i class="bi bi-clipboard-check"></i></span><span class="service-shortcut-copy"><strong>Panduan</strong><small>Tahapan pengajuan</small></span><i class="bi bi-arrow-down service-shortcut-arrow" aria-hidden="true"></i></a>
        <a href="<?= esc(url_to('public.about') . '#kontak', 'attr') ?>"><span class="service-shortcut-icon" aria-hidden="true"><i class="bi bi-headset"></i></span><span class="service-shortcut-copy"><strong>Bantuan</strong><small>Hubungi kami</small></span><i class="bi bi-arrow-up-right service-shortcut-arrow" aria-hidden="true"></i></a>
    </div>
</nav>

<section class="jm-section" id="form-pengajuan" aria-labelledby="service-application-heading">
    <div class="jm-container">
        <div class="service-intro"><p class="section-eyebrow">Proses pengajuan</p><h2 id="service-application-heading" class="section-title">Panduan Pengajuan Produk ke Jember Mart</h2></div>
        <div class="service-application-grid">
            <ol class="service-guide">
                <li><div><strong>Identitas Perusahaan</strong><p>Lengkapi identitas usaha dan kontak penanggung jawab.</p></div></li>
                <li><div><strong>Produk atau Layanan</strong><p>Masukkan informasi produk, harga, kapasitas pasokan, dan foto.</p></div></li>
                <li><div><strong>Dokumen Persyaratan</strong><p>Unggah KTP penanggung jawab dan dokumen usaha yang tersedia.</p></div></li>
                <li><div><strong>Review dan Kirim</strong><p>Periksa data dan simpan nomor registrasi untuk memantau pengajuan.</p></div></li>
            </ol>
            <div class="service-wizard">
                <?= $this->include('Public/Components/vendor_guide') ?>
            </div>
        </div>
    </div>
</section>
<section class="jm-section section-soft">
    <div class="jm-container service-application-grid">
        <div><h2 class="section-title">Syarat Pengajuan Produk</h2>
            <ul class="service-requirements"><li>Siapkan identitas usaha dan KTP penanggung jawab.</li><li>Siapkan foto untuk setiap produk yang diajukan.</li><li>Lampirkan NIB, NPWP, atau sertifikat jika tersedia.</li><li>Periksa kembali kelengkapan dan kebenaran data.</li></ul>
        </div>
        <div class="surface-card icon-card"><h3>Butuh Bantuan?</h3><p>Hubungi Jember Mart untuk informasi pengajuan atau cek perkembangan dengan nomor registrasi Anda.</p>
            <div class="button-row service-help-actions"><a class="btn jm-btn jm-btn-secondary" href="<?= esc(url_to('public.about') . '#kontak', 'attr') ?>">Hubungi Kami</a><a class="btn jm-btn jm-btn-primary" href="<?= esc(url_to('vendor.status'), 'attr') ?>">Cek Status</a></div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
