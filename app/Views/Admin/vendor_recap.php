<?php
use App\Models\VendorApplicationModel as Application;
$labels = Application::STATUS_LABELS;
$formatDay = static fn (string $value): string => (new DateTimeImmutable($value))->format('d/m/Y');
$formatDate = static fn (string $value): string => (new DateTimeImmutable($value, new DateTimeZone('UTC')))->setTimezone(jm_timezone())->format('d/m/Y H:i') . ' ' . jm_timezone_code();
$text = static fn ($value): string => trim((string) $value) === '' ? '—' : (string) $value;
$period = match (true) {
    $filters['from'] !== '' && $filters['to'] !== '' => $formatDay($filters['from']) . ' sampai ' . $formatDay($filters['to']),
    $filters['from'] !== '' => 'Mulai ' . $formatDay($filters['from']),
    $filters['to'] !== '' => 'Sampai ' . $formatDay($filters['to']),
    default => 'Semua tanggal pengajuan',
};
$resetUrl = url_to('admin.vendor.recap') . ($archived ? '?arsip=1' : '');
?>
<?= $this->extend('Layouts/admin_report') ?>
<?= $this->section('report_filters') ?>
<form class="report-filter-form" action="<?= esc(url_to('admin.vendor.recap'), 'attr') ?>" method="get" aria-label="Filter rekap pengajuan vendor">
    <div class="report-filter-field"><label for="recap-q">Cari pengajuan</label><input id="recap-q" name="q" type="search" value="<?= esc($filters['q'], 'attr') ?>" maxlength="80" placeholder="Registrasi, perusahaan, email"></div>
    <div class="report-filter-field"><label for="recap-status">Status pengajuan</label><select id="recap-status" name="status"><option value="">Semua status</option><?php foreach ($labels as $key => $label): ?><option value="<?= esc($key, 'attr') ?>"<?= $filters['status'] === $key ? ' selected' : '' ?>><?= esc($label) ?></option><?php endforeach ?></select></div>
    <?php foreach (['from' => 'Dari tanggal (' . jm_timezone_code() . ')', 'to' => 'Sampai tanggal (' . jm_timezone_code() . ')'] as $key => $label): ?><div class="report-filter-field"><label for="recap-<?= $key ?>"><?= $label ?></label><input id="recap-<?= $key ?>" name="<?= $key ?>" type="date" value="<?= esc($filters[$key], 'attr') ?>"></div><?php endforeach ?>
    <?php if ($canManage): ?><div class="report-filter-field"><label for="recap-source">Sumber data</label><select id="recap-source" name="arsip"><option value="0"<?= ! $archived ? ' selected' : '' ?>>Daftar aktif</option><option value="1"<?= $archived ? ' selected' : '' ?>>Arsip</option></select></div><?php endif ?>
    <div class="report-filter-actions"><button class="report-filter-apply" type="submit">Terapkan filter</button><a class="report-back" href="<?= esc($resetUrl, 'attr') ?>">Reset</a></div>
    <p class="report-filter-help">Tanggal mengacu pada waktu pengajuan dalam <?= esc(jm_timezone_code()) ?>, termasuk seluruh hari terakhir. Kosongkan tanggal untuk menampilkan semua periode.</p>
</form>
<?= $this->endSection() ?>
<?= $this->section('report') ?>
<?= $this->include('Admin/Components/report_letterhead') ?>
<div class="report-title-block">
    <div><p class="report-eyebrow">Laporan administrasi</p><h1>Rekap Pengajuan Vendor</h1><p class="report-subtitle">Ringkasan dan daftar pengajuan berdasarkan filter yang dipilih</p></div>
</div>
<?php if ($errors !== []): ?>
    <div class="report-filter-errors" role="alert"><h2>Perbaiki filter laporan</h2><ul><?php foreach (array_unique($errors) as $error): ?><li><?= esc($error) ?></li><?php endforeach ?></ul><p>Laporan belum dibuat. Perbaiki filter di atas, lalu klik Terapkan filter.</p></div>
<?php else: ?>
    <dl class="report-fields report-recap-scope">
        <div><dt>Status yang dipilih</dt><dd><?= esc($labels[$filters['status']] ?? 'Semua status') ?></dd></div>
        <div><dt>Sumber data</dt><dd><?= $archived ? 'Arsip' : 'Daftar aktif (di luar Arsip)' ?></dd></div>
        <div class="report-field-wide"><dt>Periode tanggal pengajuan (<?= esc(jm_timezone_code()) ?>)</dt><dd><?= esc($period) ?></dd></div>
        <?php if ($filters['q'] !== ''): ?><div class="report-field-wide"><dt>Kata kunci pencarian</dt><dd><?= esc($filters['q']) ?></dd></div><?php endif ?>
    </dl>
    <section class="report-section" aria-labelledby="recap-summary-title">
        <h2 class="report-section-title" id="recap-summary-title"><span>01</span> Ringkasan hasil filter</h2>
        <dl class="report-recap-stats">
            <div class="report-recap-total"><dt>Total pengajuan</dt><dd data-recap-total><?= number_format($total, 0, ',', '.') ?></dd></div>
            <?php foreach ($labels as $key => $label): ?><div><dt><?= esc($label) ?></dt><dd data-recap-count="<?= esc($key, 'attr') ?>"><?= number_format($counts[$key], 0, ',', '.') ?></dd></div><?php endforeach ?>
        </dl>
        <p class="report-recap-note">Jumlah per status dihitung dari hasil filter ini. Status mengikuti data saat laporan dibuat.</p>
    </section>
    <section class="report-section" aria-labelledby="recap-list-title">
        <h2 class="report-section-title" id="recap-list-title"><span>02</span> Daftar pengajuan</h2>
        <?php if ($rows === []): ?><p class="report-empty">Tidak ada pengajuan yang sesuai dengan filter yang dipilih.</p><?php else: ?>
            <p class="report-section-intro">Menampilkan seluruh <?= number_format($total, 0, ',', '.') ?> pengajuan yang sesuai, diurutkan dari pengajuan terbaru.</p>
            <table class="report-table report-recap-table"><caption class="report-visually-hidden">Daftar rekap pengajuan vendor</caption>
                <colgroup><col class="recap-col-no"><col class="recap-col-registration"><col class="recap-col-company"><col class="recap-col-contact"><col class="recap-col-status"></colgroup>
                <thead><tr><th scope="col">No.</th><th scope="col">Registrasi / tanggal</th><th scope="col">Perusahaan</th><th scope="col">Penanggung jawab / kontak</th><th scope="col">Status</th></tr></thead>
                <tbody data-recap-rows><?php foreach ($rows as $index => $row): ?><tr>
                    <td data-label="No."><?= $index + 1 ?></td>
                    <td data-label="Registrasi / tanggal"><strong class="report-recap-registration"><?= esc($row['registration_number']) ?></strong><small><?= esc($formatDate($row['submitted_at'])) ?></small></td>
                    <th scope="row" data-label="Perusahaan"><?= esc($text($row['company_name'])) ?></th>
                    <td data-label="Penanggung jawab / kontak"><?= esc($text($row['contact_name'])) ?><small><?= esc($text($row['phone'])) ?></small><small><?= esc($text($row['email'])) ?></small></td>
                    <td data-label="Status"><span class="report-status report-status-<?= esc($row['status'], 'attr') ?>"><?= esc($labels[$row['status']] ?? $row['status']) ?></span></td>
                </tr><?php endforeach ?></tbody>
            </table>
        <?php endif ?>
    </section>
    <footer class="report-footer">
        <div><span>Disiapkan oleh</span><strong><?= esc($admin['name']) ?></strong><small><?= esc(\App\Models\AdminModel::ROLES[$admin['role']] ?? $admin['role']) ?></small></div>
        <div><span>Waktu laporan</span><strong><?= esc($printedAt->format('d/m/Y H:i')) ?> <?= esc(jm_timezone_code()) ?></strong><small><?= number_format($total, 0, ',', '.') ?> pengajuan · <?= $archived ? 'Arsip' : 'Daftar aktif' ?></small></div>
        <p>Rekap ini mencerminkan seluruh hasil filter pada saat laporan dibuat. Tanggal pengajuan dan waktu laporan menggunakan <?= esc(jm_timezone_code()) ?>.</p>
    </footer>
<?php endif ?>
<?= $this->endSection() ?>
