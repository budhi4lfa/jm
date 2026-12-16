<?php use App\Models\AdminModel; ?>
<section class="admin-panel"<?= $inline ? ' id="tambah-admin"' : '' ?>>
    <?php if ($inline): ?><h2>Tambah Akun Admin Baru</h2><?php endif ?>
    <?php if ($errors !== []): ?><div class="admin-error" role="alert"><ul><?php foreach ($errors as $error): ?><li><?= esc($error) ?></li><?php endforeach ?></ul></div><?php endif ?>
    <form method="post" action="<?= esc(site_url('admin/admin-users/' . (isset($row['id']) ? 'edit/' . $row['id'] : 'tambah')), 'attr') ?>" class="admin-edit-form" data-admin-submit>
        <?= csrf_field() ?><?php if ($inline): ?><input type="hidden" name="from_directory" value="1"><?php endif ?><input type="hidden" name="record_version" value="<?= (int) ($row['record_version'] ?? 1) ?>">
        <div class="admin-form-grid">
            <?php foreach (['name' => ['Nama', 'text', 120], 'email' => ['Email', 'email', 254]] as $key => [$label, $type, $max]): ?><div class="admin-field"><label for="<?= $key ?>"><?= $label ?> *</label><input class="form-control" name="<?= $key ?>" id="<?= $key ?>" type="<?= $type ?>" value="<?= esc($row[$key] ?? '', 'attr') ?>" maxlength="<?= $max ?>" required></div><?php endforeach ?>
            <div class="admin-field"><label for="role">Peran *</label><select class="form-select" name="role" id="role" required><?php foreach (AdminModel::ROLES as $key => $label): ?><option value="<?= esc($key, 'attr') ?>"<?= ($row['role'] ?? 'reviewer') === $key ? ' selected' : '' ?>><?= esc($label) ?></option><?php endforeach ?></select></div>
            <div class="admin-field"><label class="admin-check"><input type="checkbox" name="is_active" value="1"<?= (int) ($row['is_active'] ?? 1) === 1 ? ' checked' : '' ?>> Akun aktif</label></div>
            <div class="admin-field"><label for="new-password">Kata sandi <?= isset($row['id']) ? 'baru' : '*' ?></label><input class="form-control" id="new-password" name="password" type="password" autocomplete="new-password" minlength="12" maxlength="72"<?= isset($row['id']) ? '' : ' required' ?>><small class="admin-muted">Minimal 12 karakter, maksimal 72 byte. <?= isset($row['id']) ? 'Kosongkan untuk mempertahankan kata sandi.' : '' ?></small></div>
            <div class="admin-field"><label for="password-confirm">Konfirmasi kata sandi</label><input class="form-control" id="password-confirm" name="password_confirm" type="password" autocomplete="new-password" maxlength="72"<?= isset($row['id']) ? '' : ' required' ?>></div>
        </div>
        <p class="admin-muted">Super Admin dapat menambah, membaca, mengedit, dan menghapus data. Admin Vendor hanya membaca, menyetujui, atau menolak pengajuan. Editor Konten mengelola website publik. Penyimpanan akun mengakhiri sesi login sebelumnya.</p>
        <?php if (isset($row['id']) && (int) $row['id'] === (int) $admin['id']): ?><p class="admin-notice">Anda mengedit akun sendiri. Peran dan status aktif harus dipertahankan. Setelah menyimpan, Anda perlu masuk kembali.</p><?php endif ?>
        <div class="admin-actions"><button class="btn jm-btn jm-btn-primary" type="submit"><?= $inline ? 'Buat akun admin' : 'Simpan akun' ?></button><?php if (! $inline): ?><a class="btn jm-btn jm-btn-secondary" href="<?= esc(site_url('admin/admin-users'), 'attr') ?>">Batal</a><?php endif ?></div>
    </form>
</section>
