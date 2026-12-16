<?php
$descriptions = [
    1 => 'Lengkapi identitas usaha dan penanggung jawab yang dapat dihubungi.',
    2 => 'Tambahkan produk atau layanan yang ingin ditawarkan kepada Jember Mart.',
    3 => 'Unggah dokumen yang diperlukan untuk peninjauan pengajuan.',
    4 => 'Pastikan data dan berkas sudah benar sebelum mengirim pengajuan.',
];
$labels = [1 => 'Identitas', 2 => 'Produk', 3 => 'Dokumen', 4 => 'Review'];
$next = [1 => 'Lanjut ke produk', 2 => 'Lanjut ke dokumen', 3 => 'Lanjut ke review'];
?>
<header class="vendor-heading">
    <p class="vendor-step-caption">Tahap <?= $step ?> dari 4</p>
    <?php if ($activePage === 'services'): ?><h3><?= esc($steps[$step]) ?></h3><?php else: ?><h1><?= esc($steps[$step]) ?></h1><?php endif ?>
    <p class="hero-lead"><?= esc($descriptions[$step]) ?></p>
</header>

<ol class="vendor-stepper" aria-label="Tahapan pengajuan">
    <?php foreach ($labels as $number => $label): ?>
        <li class="<?= $number < $step ? 'is-complete' : '' ?>"<?= $number === $step ? ' aria-current="step"' : '' ?>>
            <span class="vendor-step-number" aria-hidden="true"><?= $number < $step ? '✓' : $number ?></span>
            <span><?= esc($label) ?></span>
        </li>
    <?php endforeach ?>
</ol>

<?php if ($errors !== []): ?>
    <div class="vendor-alert" role="alert">
        <?= esc($errors['submit'] ?? $errors['products'] ?? 'Periksa bagian yang ditandai sebelum melanjutkan.') ?>
    </div>
<?php endif ?>

<form class="vendor-panel vendor-form" action="<?= esc($formAction, 'attr') ?>" method="post"<?= $step === 2 || $step === 3 ? ' enctype="multipart/form-data"' : '' ?> data-vendor-form>
    <?= csrf_field() ?>
    <input type="hidden" name="draft_id" value="<?= esc($draft['id'], 'attr') ?>">
    <?php if ($step === 1): ?>
        <?php require APPPATH . 'Views/Vendor/Components/identity.php'; ?>
    <?php elseif ($step === 2): ?>
        <?php require APPPATH . 'Views/Vendor/Components/products.php'; ?>
    <?php elseif ($step === 3): ?>
        <?php require APPPATH . 'Views/Vendor/Components/documents.php'; ?>
    <?php else: ?>
        <?php require APPPATH . 'Views/Vendor/Components/review.php'; ?>
    <?php endif ?>

    <div class="vendor-actions">
        <?php if ($step === 1 && $activePage !== 'services'): ?>
            <a class="btn jm-btn jm-btn-secondary" href="<?= esc(url_to('public.vendor'), 'attr') ?>">Panduan pengajuan</a>
        <?php elseif ($step === 4): ?>
            <a class="btn jm-btn jm-btn-secondary" href="<?= esc($previousStepUrl, 'attr') ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali</a>
        <?php elseif ($step > 1): ?>
            <button class="btn jm-btn jm-btn-secondary" type="submit" name="intent" value="back" formnovalidate><i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali</button>
        <?php endif ?>
        <button class="btn jm-btn jm-btn-primary" type="submit" name="intent" value="next"><?= esc($next[$step] ?? 'Kirim pengajuan') ?> <i class="bi <?= $step === 4 ? 'bi-check2' : 'bi-arrow-right' ?>" aria-hidden="true"></i></button>
    </div>
    <p class="vendor-hint mt-2">Draf terhapus setelah <?= (int) ($portal->draftLifetime / 3600) ?> jam tanpa aktivitas. Tekan tombol lanjut untuk menyimpan isian tahap ini.</p>
    <p class="vendor-progress" role="status" hidden data-vendor-progress>Memproses pengajuan…</p>
</form>
