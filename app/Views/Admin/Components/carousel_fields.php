<?php
$contentPath = 'admin/promo/banner-carousel';
$row += ['text_animation' => 'none', 'background_mode' => 'auto', 'gradient_start' => '#c91632', 'gradient_end' => '#151014', 'gradient_angle' => 125, 'text_position' => 'left', 'button_label' => 'Jelajahi', 'button_target' => 'list', 'display_order' => 0, 'is_active' => 1];
$selects = [
    'text_animation' => ['none' => 'Tanpa animasi', 'fade-up' => 'Fade up', 'words' => 'Word stagger (per kata)', 'blur' => 'Blur in', 'typewriter' => 'Typewriter', 'marker' => 'Marker highlight'],
    'background_mode' => ['auto' => 'Otomatis — gradien merah hitam', 'gradient' => 'Gradien pilihan', 'photo' => 'Foto'],
    'gradient_angle' => [0 => 'Ke atas', 45 => 'Ke kanan atas', 90 => 'Ke kanan', 125 => 'Diagonal kanan bawah', 180 => 'Ke bawah', 225 => 'Ke kiri bawah', 270 => 'Ke kiri', 315 => 'Ke kiri atas'],
    'text_position' => ['left' => 'Kiri', 'right' => 'Kanan'],
    'button_target' => ['list' => 'Gulir ke daftar promo', 'promo' => 'Buka detail promo'],
    'promo_id' => array_column($carouselPromoOptions, 'title', 'id'),
];
if (is_numeric($row['gradient_angle']) && ! isset($selects['gradient_angle'][(int) $row['gradient_angle']]) && (int) $row['gradient_angle'] >= 0 && (int) $row['gradient_angle'] <= 360) $selects['gradient_angle'][(int) $row['gradient_angle']] = (int) $row['gradient_angle'] . '°';
?>
<?php foreach ($definition['fields'] as $key => [$label, $type, $rule]): $value = $row[$key] ?? ''; ?>
<div class="admin-field<?= in_array($type, ['textarea', 'image'], true) ? ' admin-span' : '' ?>"<?= in_array($key, ['gradient_start', 'gradient_end', 'gradient_angle'], true) ? ' data-carousel-gradient' : '' ?><?= $key === 'background_key' ? ' data-carousel-photo' : '' ?><?= $key === 'promo_id' ? ' data-carousel-target' : '' ?>>
    <?php if ($type === 'checkbox'): ?><label class="admin-check"><input type="checkbox" name="<?= $key ?>" value="1"<?= (int) $value === 1 ? ' checked' : '' ?>> <?= esc($label) ?></label>
    <?php else: ?><label for="<?= $key ?>"><?= esc($label) ?><?= str_starts_with($rule, 'required') ? ' *' : '' ?></label>
        <?php if (isset($selects[$key])): ?><select class="form-select" name="<?= $key ?>" id="<?= $key ?>"><?php if ($key === 'promo_id'): ?><option value="">Pilih promo</option><?php endif ?><?php foreach ($selects[$key] as $option => $caption): ?><option value="<?= esc((string) $option, 'attr') ?>"<?= (string) $value === (string) $option ? ' selected' : '' ?>><?= esc($caption) ?></option><?php endforeach ?></select>
        <?php elseif ($type === 'image'): ?>
            <?php if ($value && isset($row['id'])): ?><img class="admin-image-preview" src="<?= esc(site_url($contentPath . '/gambar/' . $row['id'] . '/' . $key), 'attr') ?>" alt="Gambar tersimpan"><label class="admin-check"><input type="checkbox" name="remove_<?= $key ?>" value="1"> Hapus gambar saat menyimpan</label><?php endif ?>
            <input class="form-control" type="file" id="<?= $key ?>" name="<?= $key ?>" accept="image/jpeg,image/png,image/webp" data-image-input data-min-width="1280" data-min-height="720"><small class="admin-muted">JPG, PNG, atau WebP; maksimal 3 MB. Minimal 1280 × 720, disarankan 1920 × 1080 piksel. Kosongkan untuk mempertahankan gambar.</small><img class="admin-image-preview" alt="Pratinjau gambar pilihan" data-image-preview hidden><p class="admin-muted" data-image-quality role="status"></p>
        <?php elseif ($type === 'textarea'): ?><textarea class="form-control" name="<?= $key ?>" id="<?= $key ?>" rows="4" maxlength="12000"><?= esc($value) ?></textarea>
        <?php else: ?>
            <?php if (in_array($key, ['gradient_start', 'gradient_end'], true)): ?><input type="color" aria-label="Pilih <?= esc(strtolower($label), 'attr') ?>" data-carousel-color="<?= $key ?>" value="<?= preg_match('/\A#[a-fA-F0-9]{6}\z/', $value) ? esc($value, 'attr') : '#c91632' ?>"><?php endif ?>
            <?php preg_match('/max_length\[(\d+)\]/', $rule, $max); ?>
            <input class="form-control" type="<?= $type === 'number' ? 'number' : 'text' ?>" name="<?= $key ?>" id="<?= $key ?>" value="<?= esc((string) $value, 'attr') ?>"<?= str_starts_with($rule, 'required') ? ' required' : '' ?><?= isset($max[1]) ? ' maxlength="' . (int) $max[1] . '"' : '' ?><?= $type === 'number' ? ($key === 'duration_seconds' ? ' min="3" max="15" step="1" placeholder="Ikuti durasi umum"' : ' min="0" max="99999" step="1"') : '' ?>>
        <?php endif ?>
        <?php if ($key === 'text_animation'): ?><small class="admin-muted">Berlaku untuk judul dan deskripsi, dan diputar setiap kali slide ini tampil. Marker highlight memberi sapuan merah di belakang judul. <button type="button" class="admin-text-button" data-animation-replay>Putar ulang di pratinjau</button></small><?php endif ?>
        <?php if ($key === 'duration_seconds'): ?><small class="admin-muted">Lama slide ini tampil sebelum bergeser, 3–15 detik. Kosongkan untuk mengikuti durasi umum di Atur geser otomatis.</small><?php endif ?>
        <?php if ($key === 'image_alt'): ?><small class="admin-muted">Jelaskan isi gambar secara singkat. Jika kosong, judul slide digunakan.</small><?php endif ?>
        <?php if ($key === 'background_mode'): ?><small class="admin-muted">Background kosong atau foto tidak tersedia memakai gradien bawaan. Warna teks dan overlay menyesuaikan keterbacaan.</small><?php endif ?>
        <?php if ($key === 'promo_id'): ?><small class="admin-muted">Jika promo tujuan tidak aktif atau periodenya telah berakhir, tombol publik beralih ke daftar promo.</small><?php endif ?>
        <?php if ($key === 'display_order'): ?><small class="admin-muted">Angka lebih kecil tampil lebih dahulu.</small><?php endif ?>
    <?php endif ?>
    <?php if (isset($errors[$key])): ?><p class="admin-error"><?= esc($errors[$key]) ?></p><?php endif ?>
</div>
<?php endforeach ?>
