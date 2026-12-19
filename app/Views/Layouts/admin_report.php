<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <meta name="referrer" content="no-referrer">
    <title><?= esc($pageTitle) ?></title>
    <link rel="icon" href="<?= esc(base_url('assets/images/jember-mart-icon.png'), 'attr') ?>">
    <link rel="stylesheet" href="<?= esc(base_url('assets/css/admin-report.css?v=' . filemtime(FCPATH . 'assets/css/admin-report.css')), 'attr') ?>">
    <script src="<?= esc(base_url('assets/js/admin-report.js?v=' . filemtime(FCPATH . 'assets/js/admin-report.js')), 'attr') ?>" defer></script>
</head>
<body class="report-body">
    <header class="report-toolbar">
        <div class="report-toolbar-inner">
            <a class="report-back" href="<?= esc($reportBackUrl ?? url_to('admin.vendor.detail', $application['id']), 'attr') ?>">← Kembali ke pengajuan</a>
            <div class="report-toolbar-actions"><span class="report-paper-label">A4 · Portrait</span><button type="button" class="report-print-button" data-report-print<?= ($reportCanPrint ?? true) ? '' : ' disabled' ?> hidden><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M6 9V3h12v6M6 17H4a2 2 0 0 1-2-2v-4a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v4a2 2 0 0 1-2 2h-2M6 14h12v7H6z"/></svg><span data-report-print-label>Cetak / Simpan PDF</span></button></div>
        </div>
        <p class="report-print-help" data-report-print-status role="status">Periksa laporan, lalu pilih Cetak / Simpan PDF. Di dialog cetak, pilih printer atau Simpan sebagai PDF.</p>
        <noscript><p class="report-print-help">Gunakan menu Cetak pada browser untuk mencetak atau menyimpan laporan sebagai PDF.</p></noscript>
        <?= $this->renderSection('report_filters') ?>
    </header>
    <main class="report-sheet" id="report-content">
        <?= $this->renderSection('report') ?>
    </main>
</body>
</html>
