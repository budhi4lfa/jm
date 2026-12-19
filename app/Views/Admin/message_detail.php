<?= $this->extend('Layouts/admin') ?>
<?= $this->section('dashboard') ?>
<?php
use App\Models\ContactMessageModel as Message;
$reply = jm_mailto_url($row['email']) . '?subject=' . rawurlencode('Balasan pesan Anda ke Jember Mart') . '&body=' . rawurlencode('Halo ' . $row['name'] . ",\r\n\r\n");
$changes = $row['status'] === Message::STATUS_REPLIED
    ? [Message::STATUS_READ => 'Batalkan tanda sudah dibalas']
    : [Message::STATUS_REPLIED => 'Tandai sudah dibalas', Message::STATUS_UNREAD => 'Tandai belum dibaca'];
?>
<header class="admin-heading"><a class="text-link" href="<?= esc(site_url('admin/pesan-masuk'), 'attr') ?>">← Kembali ke Pesan Masuk</a><h1>Pesan dari <?= esc($row['name']) ?></h1><span class="admin-badge admin-tone-<?= esc(Message::STATUS_TONES[$row['status']], 'attr') ?>"><?= esc(Message::STATUS_LABELS[$row['status']]) ?></span></header>
<?= $this->setVar('guide', \Config\AdminGuide::page('message-detail', ['replied' => $row['status'] === Message::STATUS_REPLIED]))->include('Admin/Components/page_guide') ?>
<section class="admin-panel">
    <dl class="admin-details">
        <dt>Nama lengkap</dt><dd><?= esc($row['name']) ?></dd>
        <dt>Email</dt><dd><?= esc($row['email']) ?></dd>
        <dt>Dikirim</dt><dd><?= esc((new DateTimeImmutable($row['created_at'], new DateTimeZone('UTC')))->setTimezone(jm_timezone())->format('d/m/Y H:i')) ?> <?= esc(jm_timezone_code()) ?></dd>
    </dl>
    <h2 class="admin-message-title">Isi pesan</h2>
    <p class="admin-message-body"><?= esc($row['message']) ?></p>
    <div class="admin-actions admin-message-actions">
        <a class="btn jm-btn jm-btn-primary" href="<?= esc($reply, 'attr') ?>"><i class="bi bi-reply" aria-hidden="true"></i> Balas via email</a>
        <?php foreach ($changes as $status => $label): ?>
            <form method="post" action="<?= esc(site_url('admin/pesan-masuk/' . $row['id'] . '/status'), 'attr') ?>" data-admin-submit><?= csrf_field() ?><input type="hidden" name="record_version" value="<?= (int) $row['record_version'] ?>"><input type="hidden" name="status" value="<?= esc($status, 'attr') ?>"><button class="btn jm-btn jm-btn-secondary" type="submit"><?= esc($label) ?></button></form>
        <?php endforeach ?>
        <a class="text-link" href="<?= esc(site_url('admin/pesan-masuk/' . $row['id'] . '/hapus'), 'attr') ?>">Hapus pesan</a>
    </div>
    <?php if ($row['status'] !== Message::STATUS_REPLIED): ?><p class="admin-muted">Tombol Balas via email membuka aplikasi email Anda. Setelah balasan terkirim, pilih Tandai sudah dibalas.</p><?php endif ?>
</section>
<?= $this->endSection() ?>
