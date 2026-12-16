<?php
$backgroundMode = in_array($row['background_mode'] ?? '', ['auto', 'color', 'photo'], true) ? $row['background_mode'] : 'auto';
$backgroundColor = $row['background_color'] ?? '';
$savedPhoto = jm_media_url('produk-latar', $row['image_key'] ?? null) !== null
    ? site_url('admin/homepage/latar-produk/gambar/1/image_key') : null;
?>
<div class="admin-field admin-span">
    <h2>Background Bagian Produk</h2>
    <p class="admin-muted">Atur latar seluruh area judul dan daftar produk. Pengaturan ini berlaku untuk semua kategori; tampilan kartu dan foto produk tetap seperti sekarang.</p>
    <label for="background_mode">Tampilan background</label>
    <select class="form-select" id="background_mode" name="background_mode">
        <?php foreach (['auto' => 'Otomatis — gradien merah hitam', 'color' => 'Warna pilihan', 'photo' => 'Foto'] as $mode => $caption): ?><option value="<?= $mode ?>"<?= $backgroundMode === $mode ? ' selected' : '' ?>><?= esc($caption) ?></option><?php endforeach ?>
    </select>
    <small class="admin-muted">Perubahan langsung terlihat pada bagian Produk di pratinjau Beranda. Tekan Simpan perubahan untuk menerapkannya.</small>
</div>
<div class="admin-field admin-span" data-products-color>
    <label for="background_color">Warna background</label>
    <div class="products-background-color-inputs">
        <input type="color" value="<?= esc(preg_match('/\A#[0-9a-fA-F]{6}\z/', $backgroundColor) ? $backgroundColor : '#b91830', 'attr') ?>" aria-label="Pilih warna background" data-products-color-picker>
        <input class="form-control" id="background_color" name="background_color" value="<?= esc($backgroundColor, 'attr') ?>" maxlength="7" placeholder="#b91830" autocomplete="off" spellcheck="false" aria-describedby="products-color-help">
    </div>
    <small class="admin-muted" id="products-color-help">Pilih warna atau isi kode seperti #b91830. Warna kosong atau tidak sesuai menggunakan gradien merah hitam. Warna judul menyesuaikan secara otomatis.</small>
</div>
<div class="admin-field admin-span" data-products-photo>
    <label for="image_key">Foto background bagian Produk</label>
    <?php if ($savedPhoto !== null): ?><img class="admin-image-preview" src="<?= esc($savedPhoto, 'attr') ?>" alt="Background tersimpan"><label class="admin-check"><input type="checkbox" name="remove_image_key" value="1"> Hapus foto background saat menyimpan</label><?php endif ?>
    <input class="form-control" type="file" id="image_key" name="image_key" accept="image/jpeg,image/png,image/webp" data-image-input data-min-width="1280" data-min-height="720">
    <small class="admin-muted">JPG, PNG, atau WebP, maksimal 3 MB. Minimal 1280 × 720 piksel; disarankan 1920 × 1080. Pilih foto baru untuk mengganti, atau kosongkan untuk mempertahankan foto.</small>
    <small class="admin-muted">Foto diberi lapisan gelap agar judul terbaca. Jika foto tidak tersedia, gunakan gradien merah hitam. Foto baru diprioritaskan jika dipilih bersama opsi hapus.</small>
    <img class="admin-image-preview" alt="Pratinjau foto pilihan" data-image-preview hidden><p class="admin-muted" data-image-quality role="status"></p>
</div>
<?php foreach ($errors as $errorField => $error): ?><?php if (in_array($errorField, ['background_mode', 'background_color', 'image_key'], true)): ?><p class="admin-error admin-span"><?= esc($error) ?></p><?php endif ?><?php endforeach ?>
