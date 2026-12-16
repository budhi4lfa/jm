<?php
$coordinates = $row['map_coordinates'] ?? (isset($row['latitude'], $row['longitude']) ? $row['latitude'] . ', ' . $row['longitude'] : '');
$locationError = $errors['map_coordinates'] ?? $errors['latitude'] ?? $errors['longitude'] ?? null;
?>
<div class="admin-field admin-span">
    <details class="admin-optional"<?= $coordinates !== '' || $locationError !== null ? ' open' : '' ?>>
        <summary>Lokasi di peta <span class="admin-muted">Opsional</span></summary>
        <div class="admin-optional-body" data-location-editor>
            <p class="admin-muted">Isi titik lokasi cabang ini agar petanya tampil pada halaman Tentang Kami. Jika belum diketahui, petunjuk arah tetap bisa dibuka menggunakan alamat lengkap cabang.</p>
            <label for="map-coordinates">Titik lokasi dari Google Maps</label>
            <input class="form-control" id="map-coordinates" name="map_coordinates" type="text" value="<?= esc($coordinates, 'attr') ?>" placeholder="Contoh: -8.172357, 113.700302" maxlength="100" aria-describedby="map-help map-feedback"<?= $locationError !== null ? ' aria-invalid="true"' : '' ?> data-map-coordinates>
            <small class="admin-muted" id="map-help">Tempel kedua angka sekaligus, termasuk tanda minus dan koma. Contoh di atas hanya menunjukkan format.</small>
            <details class="admin-map-instructions">
                <summary>Bagaimana cara mendapatkan titik lokasi?</summary>
                <ol>
                    <li>Buka <a href="https://www.google.com/maps" target="_blank" rel="noopener noreferrer">Google Maps</a> dan cari alamat cabang yang sedang diatur.</li>
                    <li>Klik kanan pada titik lokasi yang benar, lalu klik pasangan angka di bagian atas menu untuk menyalinnya.</li>
                    <li>Tempel hasilnya pada kolom di atas. Pastikan titiknya benar melalui tombol Cek titik di peta.</li>
                </ol>
                <p class="admin-muted">Gunakan angka koordinat, bukan tautan bagikan Google Maps. Kosongkan kolom untuk menghapus titik lokasi; alamat cabang tetap tersimpan.</p>
            </details>
            <p class="admin-muted" id="map-feedback" role="status" data-map-feedback></p>
            <a class="text-link" target="_blank" rel="noopener noreferrer" data-map-check hidden>Cek titik di peta ↗</a>
            <?php if ($locationError !== null): ?><p class="admin-error" role="alert"><?= esc($locationError) ?></p><?php endif ?>
        </div>
    </details>
</div>
