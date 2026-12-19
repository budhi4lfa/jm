<?= $this->extend('Layouts/admin') ?>
<?= $this->section('dashboard') ?>
<?php
use App\Services\SiteTimezone;
$now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
$this->setVar('guide', [
    'purpose' => 'Menentukan zona waktu yang dipakai bersama oleh website, panel admin, dan seluruh laporan.',
    'impact' => 'Tanggal, jam, filter, grafik, dan jadwal promo ditampilkan serta diisi dalam zona yang dipilih. Waktu kejadian yang tersimpan tetap sama.',
    'tasks' => ['Mengganti zona waktu' => ['Pilih WIB, WITA, atau WIT.', 'Periksa perbandingan waktu di bawah, lalu klik Simpan pengaturan waktu.', 'Muat ulang halaman lain yang masih terbuka agar menggunakan zona terbaru.']],
    'notes' => ['Hanya Super Admin yang dapat mengubah pengaturan ini. Pilihan berlaku bagi semua pengguna.', 'Waktu kejadian dan jadwal promo tetap disimpan dalam UTC. Mengganti zona tidak menggeser saat promo mulai atau berakhir.', 'Jam operasional cabang adalah teks sesuai lokasi cabang, sehingga tidak diubah otomatis.'],
]);
?>
<header class="admin-heading"><h1>Pengaturan Waktu</h1></header>
<?= $this->include('Admin/Components/page_guide') ?>
<section class="admin-panel">
    <h2>Zona waktu website</h2>
    <p class="admin-muted">Zona yang sedang berlaku: <strong><?= esc(jm_timezone_code()) ?></strong>.</p>
    <?php if ($errors !== []): ?><div class="admin-error" role="alert"><ul><?php foreach ($errors as $error): ?><li><?= esc($error) ?></li><?php endforeach ?></ul></div><?php endif ?>
    <form method="post" action="<?= esc(url_to('admin.time_settings'), 'attr') ?>" class="admin-edit-form" data-admin-submit>
        <?= csrf_field() ?><input type="hidden" name="record_version" value="<?= $version ?>">
        <div class="admin-field"><label for="site-timezone">Zona waktu *</label><select class="form-select" name="timezone" id="site-timezone" required aria-describedby="timezone-help"><?php foreach (SiteTimezone::ZONES as $code => [, $offset, $area]): ?><option value="<?= $code ?>"<?= $selected === $code ? ' selected' : '' ?>><?= esc($code . ' · ' . $offset . ' · ' . $area) ?></option><?php endforeach ?></select><small id="timezone-help" class="admin-muted">Berlaku untuk seluruh pengguna setelah disimpan. Pilihan awal adalah WIB.</small></div>
        <div class="admin-content-grid timezone-comparison" aria-label="Perbandingan waktu saat ini">
            <?php foreach (SiteTimezone::ZONES as $code => [$zone, $offset, $area]): ?><div><span><?= esc($code . ' · ' . $offset) ?></span><strong><?= esc($now->setTimezone(new DateTimeZone($zone))->format('H:i')) ?></strong><span><?= esc($now->setTimezone(new DateTimeZone($zone))->format('d/m/Y')) ?></span></div><?php endforeach ?>
        </div>
        <div class="admin-actions"><button class="btn jm-btn jm-btn-primary" type="submit">Simpan pengaturan waktu</button></div>
    </form>
</section>
<?= $this->endSection() ?>
