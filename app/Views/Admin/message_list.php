<?= $this->extend('Layouts/admin') ?>
<?= $this->section('dashboard') ?>
<?php use App\Models\ContactMessageModel as Message; ?>
<header class="admin-heading"><h1>Pesan Masuk</h1><p class="admin-muted">Pesan dari formulir Kontak Kami di halaman Tentang. Hanya Super Admin yang dapat membacanya.</p></header>
<section class="admin-panel">
    <?php foreach ($errors as $error): ?><p class="admin-error" role="alert"><?= esc($error) ?></p><?php endforeach ?>
    <form class="admin-search" method="get" action="<?= esc(site_url('admin/pesan-masuk'), 'attr') ?>">
        <div class="admin-field"><label for="q">Cari pesan</label><input class="form-control" id="q" name="q" type="search" maxlength="80" placeholder="Nama, email, atau isi pesan" value="<?= esc($filters['q'], 'attr') ?>"></div>
        <div class="admin-field"><label for="status">Status</label><select class="form-select" id="status" name="status"><option value="">Semua status</option><?php foreach (Message::STATUS_LABELS as $key => $label): ?><option value="<?= esc($key, 'attr') ?>"<?= $filters['status'] === $key ? ' selected' : '' ?>><?= esc($label) ?></option><?php endforeach ?></select></div>
        <?php foreach (['from' => 'Dari tanggal (WIB)', 'to' => 'Sampai tanggal (WIB)'] as $key => $label): ?><div class="admin-field"><label for="<?= $key ?>"><?= $label ?></label><input class="form-control" type="date" id="<?= $key ?>" name="<?= $key ?>" value="<?= esc($filters[$key], 'attr') ?>"></div><?php endforeach ?>
        <button class="btn jm-btn jm-btn-primary" type="submit">Terapkan</button><a class="text-link" href="<?= esc(site_url('admin/pesan-masuk'), 'attr') ?>">Reset</a>
    </form>
    <?php if ($rows === []): ?><p class="admin-empty"><?= $query === '' ? 'Belum ada pesan masuk.' : 'Tidak ada pesan yang sesuai dengan filter.' ?></p><?php else: ?>
        <form method="post" action="<?= esc(site_url('admin/pesan-masuk/hapus') . $query, 'attr') ?>" data-message-selection>
        <?= csrf_field() ?>
        <div class="admin-actions admin-message-toolbar"><label class="admin-check" hidden data-select-all><input type="checkbox"> Pilih semua di halaman ini</label><button class="btn jm-btn jm-btn-secondary" type="submit" data-delete-selected>Hapus yang dipilih</button></div>
        <div class="admin-table-scroll" tabindex="0" role="region" aria-label="Daftar pesan masuk"><table class="admin-table">
            <thead><tr><th><span class="visually-hidden">Pilih</span></th><th>Pengirim</th><th>Pesan</th><th>Dikirim</th><th>Status</th><th>Tindakan</th></tr></thead>
            <tbody><?php foreach ($rows as $row): ?><tr<?= $row['status'] === Message::STATUS_UNREAD ? ' class="admin-message-unread"' : '' ?>>
                <td><label class="admin-message-check"><input type="checkbox" name="messages[<?= (int) $row['id'] ?>]" value="<?= (int) $row['record_version'] ?>" aria-label="Pilih pesan dari <?= esc($row['name'], 'attr') ?>"></label></td>
                <th scope="row"><?= esc($row['name']) ?><small class="d-block admin-muted"><?= esc($row['email']) ?></small></th>
                <td><?= esc(mb_strimwidth(preg_replace('/\s+/u', ' ', $row['message']), 0, 90, '…')) ?></td>
                <td><?= esc((new DateTimeImmutable($row['created_at'], new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('Asia/Jakarta'))->format('d/m/Y H:i')) ?> WIB</td>
                <td><span class="admin-badge admin-tone-<?= esc(Message::STATUS_TONES[$row['status']], 'attr') ?>"><?= esc(Message::STATUS_LABELS[$row['status']]) ?></span></td>
                <td><a class="text-link" href="<?= esc(site_url('admin/pesan-masuk/' . $row['id']), 'attr') ?>" aria-label="Buka pesan dari <?= esc($row['name'], 'attr') ?>">Buka pesan</a></td>
            </tr><?php endforeach ?></tbody>
        </table></div>
        </form>
    <?php endif ?>
    <?= $this->include('Admin/Components/pagination') ?>
</section>
<?= $this->endSection() ?>
