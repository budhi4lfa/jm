<?= $this->extend('Layouts/vendor') ?>
<?= $this->section('vendor_content') ?>
<?php
use App\Models\VendorApplicationModel;
use App\Services\VendorRevision;

$formatDate = static fn (string $date): string => (new DateTimeImmutable($date, new DateTimeZone('UTC')))
    ->setTimezone(jm_timezone())->format('d/m/Y H:i') . ' ' . jm_timezone_code();
$labels = VendorApplicationModel::STATUS_LABELS;
?>
<header class="vendor-heading vendor-status-heading">
    <div>
        <h1>Status Pengajuan</h1>
        <p class="hero-lead">Masukkan nomor registrasi dan email yang dipakai saat mengajukan.</p>
    </div>
    <a class="btn jm-btn jm-btn-secondary" href="<?= esc(url_to('public.vendor'), 'attr') ?>">Ajukan produk <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
</header>

<?php if ($notice = session()->getFlashdata('vendor_status_notice')): ?><p class="vendor-status-notice" role="status"><?= esc($notice) ?></p><?php endif ?>
<?php if ($error !== null): ?><p class="vendor-alert" role="alert" id="tracking-error"><?= esc($error) ?></p><?php endif ?>

<form class="vendor-panel vendor-lookup" action="<?= esc(url_to('vendor.status'), 'attr') ?>" method="post" data-vendor-form<?= $error !== null ? ' aria-describedby="tracking-error"' : '' ?>>
    <?= csrf_field() ?>
    <div class="vendor-field">
        <label class="form-label" for="tracking-registration">Nomor registrasi</label>
        <input class="form-control" id="tracking-registration" name="registration_number" type="text" maxlength="40" value="<?= esc($inputs['registration_number'], 'attr') ?>" autocapitalize="characters" spellcheck="false" required>
    </div>
    <div class="vendor-field">
        <label class="form-label" for="tracking-email">Email terdaftar</label>
        <input class="form-control" id="tracking-email" name="email" type="email" maxlength="254" value="<?= esc($inputs['email'], 'attr') ?>" autocomplete="email" required>
    </div>
    <button class="btn jm-btn jm-btn-primary" type="submit">Cari pengajuan</button>
</form>

<?php if ($application !== null): ?>
    <?php $status = $application['status']; ?>
    <section class="surface-card vendor-status-card" aria-labelledby="tracking-result">
        <div class="vendor-status-card-heading">
            <div>
                <p class="vendor-hint"><?= esc($application['registration_number']) ?></p>
                <h2 id="tracking-result"><?= esc($application['company_name']) ?></h2>
                <p class="vendor-hint">Diajukan <?= esc($formatDate($application['submitted_at'])) ?></p>
            </div>
            <span class="vendor-status-badge vendor-status-<?= esc($status, 'attr') ?>"><?= esc($labels[$status] ?? 'Status pengajuan') ?></span>
        </div>

        <?php if ($status === VendorApplicationModel::STATUS_REVISION): ?>
            <div class="vendor-revision-callout">
                <div>
                    <h3>Perbaikan yang Diminta</h3>
                    <?php if (($revision['public_note'] ?? '') !== ''): ?><p class="preserve-lines"><?= esc($revision['public_note']) ?></p><?php endif ?>
                    <?php if (VendorRevision::hasTargets($scope)): ?>
                        <?php require APPPATH . 'Views/Vendor/Components/revision_targets.php'; ?>
                    <?php else: ?>
                        <p>Rincian bagian yang perlu diperbaiki belum tersedia.</p>
                    <?php endif ?>
                </div>
                <?php if (VendorRevision::hasTargets($scope)): ?><a class="btn jm-btn jm-btn-primary" href="<?= esc(url_to('vendor.revision'), 'attr') ?>">Perbaiki pengajuan</a><?php endif ?>
            </div>
        <?php endif ?>

        <div class="vendor-timeline-panel">
            <h3>Riwayat Pengajuan</h3>
            <?php if ($timeline === []): ?><p class="vendor-hint">Belum ada riwayat pengajuan.</p><?php endif ?>
            <ol class="vendor-timeline">
                <?php foreach ($timeline as $event): ?>
                    <li>
                        <span class="vendor-timeline-dot" aria-hidden="true"></span>
                        <div><strong><?= esc($labels[$event['new_status']] ?? 'Pembaruan status') ?></strong><span class="vendor-hint"><?= esc($formatDate($event['created_at'])) ?></span></div>
                        <?php if (($event['public_note'] ?? '') !== '' && $event['id'] !== ($revision['id'] ?? null)): ?><p class="preserve-lines"><?= esc($event['public_note']) ?></p><?php endif ?>
                    </li>
                <?php endforeach ?>
            </ol>
        </div>
    </section>
    <?php require APPPATH . 'Views/Vendor/Components/forget.php'; ?>
<?php endif ?>
<?= $this->endSection() ?>
