<?php
$aboutMode = in_array($row['hero_background_mode'] ?? '', ['auto', 'gradient', 'photo'], true) ? $row['hero_background_mode'] : 'auto';
$aboutAngle = is_numeric($row['hero_gradient_angle'] ?? null) ? (int) $row['hero_gradient_angle'] : 125;
$aboutSavedPhoto = isset($row['id']) && jm_media_url('about-hero', $row['hero_background_key'] ?? null) !== null
    ? site_url('admin/tentang/gambar/' . $row['id'] . '/hero_background_key') : null;
?>
<fieldset class="admin-field admin-span about-background-settings">
    <legend>Background Tentang Jember Mart</legend>
    <p class="admin-muted">Mengatur seluruh area di belakang judul dan deskripsi pembuka. Lihat perubahannya di pratinjau sebelum menyimpan.</p>
    <label for="hero_background_mode">Tampilan background pembuka</label>
    <select class="form-select" name="hero_background_mode" id="hero_background_mode">
        <?php foreach (['auto' => 'Otomatis — gradien merah hitam', 'gradient' => 'Gradien pilihan', 'photo' => 'Foto'] as $mode => $caption): ?><option value="<?= $mode ?>"<?= $mode === $aboutMode ? ' selected' : '' ?>><?= esc($caption) ?></option><?php endforeach ?>
    </select>
    <div class="about-background-options" data-about-gradient>
        <?php foreach (['hero_gradient_start' => ['Warna awal', '#c91632'], 'hero_gradient_end' => ['Warna akhir', '#151014']] as $field => [$caption, $fallback]): $color = $row[$field] ?? $fallback; ?>
            <label for="<?= $field ?>"><?= $caption ?></label>
            <div class="about-color-inputs"><input type="color" aria-label="Pilih <?= strtolower($caption) ?>" data-about-color-picker="<?= $field ?>" value="<?= esc(preg_match('/\A#[0-9a-fA-F]{6}\z/', $color) ? $color : $fallback, 'attr') ?>"><input class="form-control" type="text" id="<?= $field ?>" name="<?= $field ?>" value="<?= esc($color, 'attr') ?>" maxlength="7" placeholder="<?= $fallback ?>" spellcheck="false" autocomplete="off"></div>
        <?php endforeach ?>
        <label for="hero_gradient_angle">Arah gradien</label>
        <select class="form-select" name="hero_gradient_angle" id="hero_gradient_angle">
            <?php $directions = [0 => 'Ke atas', 45 => 'Ke kanan atas', 90 => 'Ke kanan', 125 => 'Diagonal kanan bawah', 180 => 'Ke bawah', 225 => 'Ke kiri bawah', 270 => 'Ke kiri', 315 => 'Ke kiri atas']; if (! isset($directions[$aboutAngle]) && $aboutAngle >= 0 && $aboutAngle <= 360) { $directions[$aboutAngle] = $aboutAngle . '°'; } ?>
            <?php foreach ($directions as $angle => $caption): ?><option value="<?= $angle ?>"<?= $aboutAngle === $angle ? ' selected' : '' ?>><?= esc($caption) ?></option><?php endforeach ?>
        </select>
        <small class="admin-muted">Isi kedua warna dengan kode seperti #c91632. Warna kosong atau tidak sesuai menggunakan gradien bawaan. Warna teks dan lapisan bantu keterbacaan menyesuaikan otomatis.</small>
    </div>
    <div class="admin-field about-background-options" data-about-photo>
        <label for="hero_background_key">Foto background pembuka</label>
        <?php if ($aboutSavedPhoto !== null): ?><img class="admin-image-preview" src="<?= esc($aboutSavedPhoto, 'attr') ?>" alt="Foto background tersimpan"><label class="admin-check"><input type="checkbox" name="remove_hero_background_key" value="1"> Hapus foto background saat menyimpan</label><?php endif ?>
        <input class="form-control" type="file" id="hero_background_key" name="hero_background_key" accept="image/jpeg,image/png,image/webp" data-image-input data-min-width="1280" data-min-height="720">
        <small class="admin-muted">JPG, PNG, atau WebP maksimal 3 MB; minimal 1280 × 720 piksel, disarankan 1920 × 1080. Pilih foto baru untuk mengganti, atau kosongkan untuk mempertahankan foto.</small>
        <small class="admin-muted">Foto diberi overlay gelap agar teks terbaca. Jika foto tidak tersedia, gunakan gradien merah hitam. Foto ini terpisah dari Foto perusahaan di bawah.</small>
        <img class="admin-image-preview" alt="Pratinjau foto pilihan" data-image-preview hidden><p class="admin-muted" data-image-quality role="status"></p>
    </div>
    <?php foreach (['hero_background_mode', 'hero_gradient_start', 'hero_gradient_end', 'hero_gradient_angle', 'hero_background_key'] as $field): ?><?php if (isset($errors[$field])): ?><p class="admin-error"><?= esc($errors[$field]) ?></p><?php endif ?><?php endforeach ?>
</fieldset>
