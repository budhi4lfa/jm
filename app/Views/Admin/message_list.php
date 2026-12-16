<?= $this->extend('Layouts/admin') ?>
<?= $this->section('dashboard') ?>
<?php use App\Models\ContactMessageModel as Message; ?>
<header class="admin-heading"><h1>Pesan Masuk</h1><p class="admin-muted">Pesan dari formulir Kontak Kami di halaman Tentang. Hanya Super Admin yang dapat membacanya.</p></header>
<section class="admin-panel">
    <?php if ($rows === []): ?><p class="admin-empty">Belum ada pesan masuk.</p><?php else: ?>
        <div class="admin-table-scroll" tabindex="0" role="region" aria-label="Daftar pesan masuk"><table class="admin-table">
            <thead><tr><th>Pengirim</th><th>Pesan</th><th>Dikirim</th><th>Status</th><th>Tindakan</th></tr></thead>
            <tbody><?php foreach ($rows as $row): ?><tr<?= $row['status'] === Message::STATUS_UNREAD ? ' class="admin-message-unread"' : '' ?>>
                <th scope="row"><?= esc($row['name']) ?><small class="d-block admin-muted"><?= esc($row['email']) ?></small></th>
                <td><?= esc(mb_strimwidth(preg_replace('/\s+/u', ' ', $row['message']), 0, 90, '…')) ?></td>
                <td><?= esc((new DateTimeImmutable($row['created_at'], new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('Asia/Jakarta'))->format('d/m/Y H:i')) ?> WIB</td>
                <td><span class="admin-badge admin-tone-<?= esc(Message::STATUS_TONES[$row['status']], 'attr') ?>"><?= esc(Message::STATUS_LABELS[$row['status']]) ?></span></td>
                <td><a class="text-link" href="<?= esc(site_url('admin/pesan-masuk/' . $row['id']), 'attr') ?>" aria-label="Buka pesan dari <?= esc($row['name'], 'attr') ?>">Buka pesan</a></td>
            </tr><?php endforeach ?></tbody>
        </table></div>
    <?php endif ?>
    <?= $this->include('Admin/Components/pagination') ?>
</section>
<?= $this->endSection() ?>
