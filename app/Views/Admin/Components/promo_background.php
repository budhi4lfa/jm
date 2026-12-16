<?php
$backgroundMode = in_array($row['card_background_mode'] ?? '', ['auto', 'color', 'photo'], true) ? $row['card_background_mode'] : 'auto';
$backgroundColor = $row['card_background_color'] ?? '';
$backgroundKey = $row['card_background_key'] ?? null;
$contentPath = 'admin/promo';
$backgroundSaved = $backgroundKey && jm_media_url('promo-card', $backgroundKey) !== null && isset($row['id'])
    ? site_url($contentPath . '/gambar/' . $row['id'] . '/card_background_key') : null;
$backgroundQuality = \Config\AdminContent::imageRequirements('promo', 'card_background_key');
?>
<fieldset class="admin-field admin-span promo-background-settings">
    <legend>Latar kartu promo di Beranda</legend>
    <p class="admin-muted">Latar ini digunakan pada kartu Ambil Promo dan Promo Terbaru di Beranda. Lihat hasil keduanya di pratinjau sebelum menyimpan.</p>
    <label for="card_background_mode">Pilih tampilan latar</label>
    <select class="form-select" id="card_background_mode" name="card_background_mode">
        <?php foreach (['auto' => 'Otomatis — gradien merah hitam', 'color' => 'Warna pilihan', 'photo' => 'Foto'] as $mode => $caption): ?><option value="<?= $mode ?>"<?= $backgroundMode === $mode ? ' selected' : '' ?>><?= esc($caption) ?></option><?php endforeach ?>
    </select>
    <div class="promo-background-option" data-promo-color>
        <label for="card_background_color">Warna latar</label>
        <div class="promo-color-inputs">
            <input type="color" value="<?= esc(preg_match('/\A#[0-9a-fA-F]{6}\z/', $backgroundColor) ? $backgroundColor : '#b91830', 'attr') ?>" aria-label="Pilih warna latar" data-promo-color-picker>
            <input class="form-control" id="card_background_color" name="card_background_color" value="<?= esc($backgroundColor, 'attr') ?>" maxlength="7" placeholder="#b91830" autocomplete="off" spellcheck="false" aria-describedby="promo-color-help">
        </div>
        <small class="admin-muted" id="promo-color-help">Pilih warna atau isi kode seperti #b91830. Jika kosong atau tidak sesuai, kartu memakai gradien merah hitam.</small>
    </div>
    <div class="admin-field promo-background-option" data-promo-photo data-saved-photo="<?= esc($backgroundSaved ?? '', 'attr') ?>">
        <label for="card_background_key">Foto latar kartu</label>
        <?php if ($backgroundSaved !== null): ?><img class="admin-image-preview" src="<?= esc($backgroundSaved, 'attr') ?>" alt="Foto latar tersimpan"><label class="admin-check"><input type="checkbox" name="remove_card_background_key" value="1"> Hapus foto latar saat menyimpan</label><?php endif ?>
        <input class="form-control" type="file" id="card_background_key" name="card_background_key" accept="image/jpeg,image/png,image/webp" data-image-input data-min-width="<?= $backgroundQuality['width'] ?>" data-min-height="<?= $backgroundQuality['height'] ?>">
        <small class="admin-muted">JPG, PNG, atau WebP, maksimal 3 MB. Minimal 1280 × 720 piksel; disarankan 1920 × 1080. Pilih foto baru untuk mengganti; kosongkan untuk mempertahankan foto.</small>
        <small class="admin-muted">Foto yang tidak tersedia akan diganti dengan gradien merah hitam. Jika memilih foto baru sekaligus mencentang hapus, foto baru yang digunakan.</small>
        <img class="admin-image-preview" alt="Pratinjau foto pilihan" data-image-preview hidden><p class="admin-muted" data-image-quality role="status"></p>
    </div>
    <?php foreach (['card_background_mode', 'card_background_color', 'card_background_key'] as $backgroundField): ?><?php if (isset($errors[$backgroundField])): ?><p class="admin-error"><?= esc($errors[$backgroundField]) ?></p><?php endif ?><?php endforeach ?>
</fieldset>
