<?php

namespace App\Services;

use App\Models\AdminContentModel;
use CodeIgniter\HTTP\Files\UploadedFile;
use InvalidArgumentException;
use RuntimeException;

class AdminContent extends AdminWrite
{
    public function validate(string $resource, array $input, ?array $old): array
    {
        helper('public_site');
        $definition = AdminContentModel::definition($resource);
        if ($resource === 'banner-promo') {
            $input['text_animation'] ??= $old['text_animation'] ?? 'none';
            $input['duration_seconds'] ??= (string) ($old['duration_seconds'] ?? '');
            foreach (['gradient_start', 'gradient_end'] as $key) {
                $color = $input[$key] ?? '';
                $input[$key] = is_string($color) && preg_match('/\A#[0-9a-fA-F]{6}\z/', trim($color)) ? strtolower(trim($color)) : '';
            }
        }
        if ($resource === 'promo') {
            $input['category_id'] ??= (string) ($old['category_id'] ?? '');
            $input['card_background_mode'] ??= $old['card_background_mode'] ?? 'auto';
            $color = $input['card_background_color'] ?? $old['card_background_color'] ?? '';
            // Discard arbitrary CSS; an empty or invalid color uses the default gradient.
            $input['card_background_color'] = is_string($color) && preg_match('/\A#[0-9a-fA-F]{6}\z/', trim($color))
                ? strtolower(trim($color)) : '';
        }
        $data = $rules = [];
        if ($resource === 'tentang') {
            $input['hero_background_mode'] ??= $old['hero_background_mode'] ?? 'auto';
            $input['hero_gradient_angle'] = ($input['hero_gradient_angle'] ?? '') === '' ? ($old['hero_gradient_angle'] ?? '125') : $input['hero_gradient_angle'];
            $input['hero_gradient_angle'] = is_int($input['hero_gradient_angle']) ? (string) $input['hero_gradient_angle'] : $input['hero_gradient_angle'];
            foreach (['hero_gradient_start', 'hero_gradient_end'] as $key) {
                $color = $input[$key] ?? $old[$key] ?? '';
                $input[$key] = is_string($color) && preg_match('/\A#[0-9a-fA-F]{6}\z/', trim($color)) ? strtolower(trim($color)) : '';
            }
        }
        if ($resource === 'latar-produk') {
            $input['background_mode'] ??= $old['background_mode'] ?? 'auto';
            $color = $input['background_color'] ?? $old['background_color'] ?? '';
            $input['background_color'] = is_string($color) && preg_match('/\A#[0-9a-fA-F]{6}\z/', trim($color))
                ? strtolower(trim($color)) : '';
        }
        foreach ($definition['fields'] as $key => [$label, $type, $rule]) {
            if ($type === 'image') {
                continue;
            }
            $value = $input[$key] ?? ($type === 'checkbox' ? '0' : '');
            $data[$key] = is_string($value) ? trim(mb_scrub($value, 'UTF-8')) : '';
            $rules[$key] = ['label' => str_replace('(WIB)', '(' . jm_timezone_code() . ')', $label), 'rules' => $rule];
        }
        if (isset($data['slug']) && $data['slug'] === '') {
            $data['slug'] = $old['slug'] ?? $this->availableSlug($resource, $data[$definition['name']], $definition);
        }
        $locationError = null;
        if (in_array($resource, ['tentang', 'cabang'], true) && array_key_exists('map_coordinates', $input)) {
            $point = is_string($input['map_coordinates']) ? trim($input['map_coordinates']) : '';
            if ($point === '' && is_string($input['map_coordinates'])) {
                $data['latitude'] = $data['longitude'] = '';
            } elseif (strlen($point) <= 100 && preg_match('/\A([+-]?\d{1,3}(?:\.\d+)?)\s*,\s*([+-]?\d{1,3}(?:\.\d+)?)\z/', $point, $matches)
                && abs((float) $matches[1]) <= 90 && abs((float) $matches[2]) <= 180) {
                $data['latitude'] = number_format((float) $matches[1], 6, '.', '');
                $data['longitude'] = number_format((float) $matches[2], 6, '.', '');
            } else {
                $locationError = 'Tempel dua angka lokasi dari Google Maps, dipisahkan koma. Contoh: -8.172357, 113.700302. Gunakan titik untuk angka desimal.';
            }
        }
        $validation = service('validation', null, false);
        $messages = [
            'required' => '{field} wajib diisi.',
            'max_length' => '{field} maksimal {param} karakter.',
            'in_list' => 'Pilih {field} yang tersedia.',
            'regex_match' => 'Format {field} belum sesuai. Periksa petunjuk di bawah kolom.',
            'integer' => '{field} harus berupa angka bulat.',
            'is_natural_no_zero' => 'Pilih {field} yang tersedia.',
            'valid_email' => 'Masukkan alamat email yang benar.',
            'valid_date' => 'Pilih tanggal dan jam yang benar untuk {field}.',
            'decimal' => '{field} harus berupa angka dengan titik desimal.',
            'greater_than_equal_to' => '{field} minimal {param}.',
            'less_than_equal_to' => '{field} maksimal {param}.',
        ];
        $validation->setRules($rules, array_fill_keys(array_keys($rules), $messages));
        $validation->run($data);
        $errors = $validation->getErrors();
        if ($resource === 'banner-promo') {
            foreach (['gradient_start', 'gradient_end'] as $key) $data[$key] = $data[$key] === '' ? null : $data[$key];
            $data['duration_seconds'] = $data['duration_seconds'] === '' ? null : $data['duration_seconds'];
            if ($data['button_target'] === 'list') {
                $data['promo_id'] = null;
                unset($errors['promo_id']);
            } elseif (! isset($errors['promo_id']) && ($data['promo_id'] === '' || ! $this->db->table('promos')->where('id', $data['promo_id'])->countAllResults())) {
                $errors['promo_id'] = 'Pilih promo tujuan yang tersedia.';
            }
        }
        if ($resource === 'tentang') {
            foreach (['hero_gradient_start', 'hero_gradient_end'] as $key) {
                $data[$key] = $data[$key] === '' ? null : $data[$key];
            }
        }
        if ($resource === 'latar-produk') {
            $data['background_color'] = $data['background_color'] === '' ? null : $data['background_color'];
        }
        if ($resource === 'homepage') {
            if (($data['section_key'] ?? '') !== 'strength' && $data['item_key'] !== 'main') {
                $errors['item_key'] = 'Gunakan kunci main untuk bagian ini.';
            }
            if (($data['cta_label'] === '') !== ($data['cta_url'] === '') || ($data['cta_url'] !== '' && jm_cta_url($data['cta_url']) === null)) {
                $errors['cta_url'] = 'Isi teks dan tujuan tombol bersama-sama. Gunakan path lokal, contoh /layanan.';
            }
            if (! in_array($data['section_key'] ?? '', ['hero', 'services_hero'], true)) {
                $data['cta2_label'] = $data['cta2_url'] = '';
            }
            if (($data['cta2_label'] === '') !== ($data['cta2_url'] === '') || ($data['cta2_url'] !== '' && jm_cta_url($data['cta2_url']) === null)) {
                $errors['cta2_url'] = 'Isi teks dan tujuan tombol kedua bersama-sama. Gunakan path lokal, contoh /pengajuan-vendor.';
            }
        }
        if (isset($data['slug'])) {
            $duplicate = $this->db->table($definition['table'])->where('slug', $data['slug'])->where('id !=', $old['id'] ?? 0)->countAllResults();
            if ($duplicate) {
                $errors['slug'] = 'Alamat tautan ini sudah digunakan. Pilih nama lain atau kosongkan agar dibuat otomatis.';
            } elseif (isset($errors['slug'])) {
                $errors['slug'] = 'Gunakan huruf kecil, angka, dan tanda hubung. Contoh: promo-akhir-tahun. Anda juga bisa mengosongkan kolom ini.';
            }
        }
        if ($resource === 'homepage' && $this->db->table($definition['table'])->where('section_key', $data['section_key'])
            ->where('item_key', $data['item_key'])->where('id !=', $old['id'] ?? 0)->countAllResults()) {
            $errors['item_key'] = 'Kombinasi bagian dan kunci item sudah digunakan.';
        }
        foreach ($definition['fields'] as $key => [$label, $type]) {
            if ($type === 'price' && ! isset($errors[$key])) {
                // Indonesian notation is accepted: 12500, 12.500 or Rp 12.500.
                $price = preg_replace('/\ARp\.?\s*/i', '', $data[$key]);
                if ($price === '' && str_starts_with($definition['fields'][$key][2], 'permit_empty')) {
                    $data[$key] = null;
                    continue;
                }
                if (preg_match('/\A(?:[1-9][0-9]{0,8}|[1-9][0-9]{0,2}(?:\.[0-9]{3}){1,2})\z/', $price) === 1) {
                    $data[$key] = str_replace('.', '', $price);
                } else {
                    $errors[$key] = $label . ' harus berupa angka rupiah lebih dari nol, contoh 12500 atau 12.500.';
                }
            }
        }
        if ($resource === 'produk') {
            $data['unit'] = $data['unit'] === '' ? null : $data['unit'];
            $promo = $old === null || isset($errors['normal_price']) ? null : $this->db->table('promo_items i')->select('i.promo_price, o.title')->join('promos o', 'o.id = i.promo_id')
                ->where('i.product_id', $old['id'])->where('o.ends_at >=', gmdate('Y-m-d H:i:s'))->orderBy('i.promo_price', 'DESC')->get(1)->getRowArray();
            if ($promo !== null && (int) $data['normal_price'] <= (int) $promo['promo_price']) {
                $errors['normal_price'] = 'Harga normal harus lebih tinggi dari harga promo ' . jm_rupiah((int) $promo['promo_price']) . ' di "' . $promo['title'] . '".';
            }
        }
        if ($resource === 'produk-promo') {
            $product = isset($errors['product_id']) ? null : $this->db->table('products')->where('id', $data['product_id'])->get()->getRowArray();
            if (! isset($errors['product_id'])) {
                if ($product === null) {
                    $errors['product_id'] = 'Pilih barang yang tersedia.';
                } elseif ((int) $product['normal_price'] < 1) {
                    $errors['product_id'] = 'Isi harga normal barang ini di menu Homepage, tab Produk, sebelum memasukkannya ke promo.';
                } elseif ($this->db->table('promo_items')->where('promo_id', $data['promo_id'])->where('product_id', $data['product_id'])->where('id !=', $old['id'] ?? 0)->countAllResults()) {
                    $errors['product_id'] = 'Barang ini sudah ada di promo tersebut.';
                }
            }
            if (! $this->db->table('promos')->where('id', $data['promo_id'])->countAllResults()) {
                $errors['promo_id'] = 'Pilih promo yang tersedia.';
            }
            if ($product !== null && ! isset($errors['product_id']) && ! isset($errors['promo_price']) && (int) $data['promo_price'] >= (int) $product['normal_price']) {
                $errors['promo_price'] = 'Harga promo harus lebih rendah dari harga normal ' . jm_rupiah((int) $product['normal_price']) . '.';
            }
        }
        if ($resource === 'promo' && $data['category_id'] === '') {
            $data['category_id'] = null;
        }
        if (isset($data['category_id']) && ! $this->db->table('product_categories')->where('id', $data['category_id'])->countAllResults()) {
            $errors['category_id'] = 'Pilih kategori yang tersedia.';
        }
        if ($resource === 'promo') {
            $data['card_background_color'] = $data['card_background_color'] === '' ? null : $data['card_background_color'];
        }
        if ($resource === 'promo') {
            $inputZone = $input['input_timezone'] ?? 'WIB';
            if (! SiteTimezone::valid($inputZone) || $inputZone !== jm_timezone_code()) {
                $errors['_form'] = 'Zona waktu website telah berubah. Muat ulang formulir dan periksa jadwal promo sebelum menyimpan.';
            } elseif (! isset($errors['starts_at']) && ! isset($errors['ends_at'])) {
                $zone = jm_timezone();
                $start = new \DateTimeImmutable($data['starts_at'], $zone);
                $end = new \DateTimeImmutable($data['ends_at'], $zone);
                if ($end <= $start) {
                    $errors['ends_at'] = 'Akhir promo harus sesudah awal promo.';
                } else {
                    $data['starts_at'] = $start->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');
                    $data['ends_at'] = $end->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');
                }
            }
        }
        if (in_array($resource, ['tentang', 'cabang'], true)) {
            if ($locationError !== null) {
                $errors['map_coordinates'] = $locationError;
            }
            if (($data['latitude'] === '') !== ($data['longitude'] === '')) {
                $errors['latitude'] = 'Isi kedua angka titik lokasi bersama-sama, atau kosongkan keduanya.';
            }
            foreach (['latitude', 'longitude'] as $key) {
                $data[$key] = $data[$key] === '' ? null : $data[$key];
            }
            if ($resource === 'tentang') {
                $data['profile_key'] = 'main';
            }
        }

        return [$data, $errors];
    }

    private function availableSlug(string $resource, string $title, array $definition): string
    {
        helper('text');
        $base = strtolower(convert_accented_characters(strip_tags($title)));
        $base = trim(preg_replace('/[^a-z0-9]+/', '-', $base), '-');
        $limit = $resource === 'kategori' ? 120 : 180;
        $base = rtrim(substr($base !== '' ? $base : $resource, 0, $limit), '-');
        $slug = $base;
        $suffix = 1;
        while ($this->db->table($definition['table'])->where('slug', $slug)->countAllResults()) {
            $ending = '-' . ++$suffix;
            $slug = rtrim(substr($base, 0, $limit - strlen($ending)), '-') . $ending;
        }

        return $slug;
    }

    public function image(UploadedFile $upload, string $resource = 'homepage', string $field = 'image_key', string $section = ''): string
    {
        $mime = $upload->getMimeType();
        $extensions = ['image/jpeg' => ['jpg', 'jpeg'], 'image/png' => ['png'], 'image/webp' => ['webp']];
        if (! $upload->isValid() || $upload->hasMoved() || $upload->getSize() < 1 || $upload->getSize() > 3 * 1024 * 1024
            || ! isset($extensions[$mime]) || ! in_array(strtolower($upload->getClientExtension()), $extensions[$mime], true)) {
            throw new InvalidArgumentException('Gunakan JPG, PNG, atau WebP yang valid, maksimal 3 MB.');
        }
        $size = @getimagesize($upload->getTempName());
        if ($size === false || $size['mime'] !== $mime || $size[0] * $size[1] > 40_000_000) {
            throw new InvalidArgumentException('Gambar tidak valid atau resolusinya terlalu besar.');
        }
        $quality = \Config\AdminContent::imageRequirements($resource, $field, $section);
        if ($size[0] < $quality['width'] || $size[1] < $quality['height']) {
            throw new InvalidArgumentException('Resolusi gambar terlalu kecil (' . $size[0] . ' × ' . $size[1] . '). Gunakan minimal ' . $quality['width'] . ' × ' . $quality['height'] . ' piksel. Pilih berkas asli berkualitas tinggi, bukan gambar kecil yang diperbesar.');
        }
        $key = bin2hex(random_bytes(16)) . '.' . $extensions[$mime][0];
        $folder = WRITEPATH . 'uploads/media';
        if (! is_dir($folder) && ! mkdir($folder, 0700, true) && ! is_dir($folder)) {
            throw new RuntimeException('Direktori gambar tidak dapat dibuat.');
        }
        if (! $upload->move($folder, $key)) {
            throw new RuntimeException('Gambar gagal disimpan.');
        }
        (new ImageOptimizer())->shrink($folder . '/' . $key, $quality['width'], $quality['height']);
        if (! (new ImageMetadata())->strip($folder . '/' . $key)) {
            @unlink($folder . '/' . $key);
            throw new InvalidArgumentException('Data tersembunyi di foto ini, misalnya lokasi, tidak dapat dibersihkan. Buka foto di aplikasi gambar, simpan ulang sebagai JPG atau PNG, lalu unggah lagi.');
        }

        return $key;
    }

    public function save(string $resource, array $data, ?array $old, int $version, int $admin): int
    {
        if (in_array($resource, ['latar-produk', 'pengaturan-carousel'], true) && (int) ($old['id'] ?? 0) !== 1) {
            throw new InvalidArgumentException('Pengaturan ini hanya dapat diperbarui.');
        }
        return $this->transaction(function () use ($resource, $data, $old, $version, $admin): int {
            $definition = AdminContentModel::definition($resource);
            $now = gmdate('Y-m-d H:i:s');
            $query = $this->db->table($definition['table']);
            if ($old === null) {
                if (! $query->insert($data + ['created_at' => $now, 'updated_at' => $now])) {
                    throw new RuntimeException('Konten gagal ditambahkan.');
                }
                $id = (int) $this->db->insertID();
            } else {
                $id = (int) $old['id'];
                $query->where('id', $id)->where('record_version', $version)
                    ->update($data + ['record_version' => $version + 1, 'updated_at' => $now]);
                if ($this->db->affectedRows() !== 1) {
                    throw new InvalidArgumentException('Konten telah berubah. Muat ulang halaman sebelum menyimpan.');
                }
            }
            $this->audit($admin, $old === null ? 'create' : 'update', $definition['table'], $id, $definition['label'] . ' disimpan.');

            return $id;
        });
    }

    public function delete(string $resource, int $id, int $version, int $admin): void
    {
        if (in_array($resource, ['tentang', 'latar-produk', 'pengaturan-carousel'], true)) {
            throw new InvalidArgumentException($resource === 'tentang' ? 'Profil utama hanya dapat diperbarui.' : 'Pengaturan latar Produk hanya dapat diperbarui.');
        }
        $this->transaction(function () use ($resource, $id, $version, $admin): void {
            $definition = AdminContentModel::definition($resource);
            if ($resource === 'kategori') {
                foreach (['products' => 'produk', 'vendor_products' => 'produk', 'promos' => 'promo'] as $table => $noun) {
                    if ($this->db->table($table)->where('category_id', $id)->countAllResults()) {
                        throw new InvalidArgumentException('Kategori masih digunakan ' . $noun . '. Nonaktifkan kategori atau pindahkan ' . $noun . ' terlebih dahulu.');
                    }
                }
            }
            if ($resource === 'produk' && ($promos = $this->db->table('promo_items')->where('product_id', $id)->countAllResults()) > 0) {
                throw new InvalidArgumentException('Produk masih terdaftar di ' . $promos . ' promo. Keluarkan dari tab Produk Promo, atau nonaktifkan produknya.');
            }
            if ($resource === 'promo') {
                // Only the links go; the products themselves stay in the catalog.
                $this->db->table('promo_items')->where('promo_id', $id)->delete();
            }
            $this->db->table($definition['table'])->where('id', $id)->where('record_version', $version)->delete();
            if ($this->db->affectedRows() !== 1) {
                throw new InvalidArgumentException('Konten telah berubah atau sudah dihapus. Muat ulang daftar.');
            }
            $this->audit($admin, 'delete', $definition['table'], $id, $definition['label'] . ' dihapus.');
        });
    }

    /**
     * Puts catalog products in a promo with the same discount, or none when one of them cannot join.
     *
     * @param list<int> $products
     */
    public function addToPromo(int $promo, array $products, int $discount, int $admin): void
    {
        if ($products === [] || $discount < 1 || $discount > 99) {
            throw new InvalidArgumentException($products === [] ? 'Centang minimal satu barang.' : 'Isi diskon antara 1 dan 99 persen.');
        }
        helper('public_site');
        $this->transaction(function () use ($promo, $products, $discount, $admin): void {
            $order = (int) ($this->db->table('promo_items')->selectMax('display_order')->where('promo_id', $promo)->get()->getRowArray()['display_order'] ?? 0);
            foreach ($products as $id) {
                $product = $this->db->table('products')->where('id', $id)->get()->getRowArray();
                [$data, $errors] = $this->validate('produk-promo', ['promo_id' => (string) $promo, 'product_id' => (string) $id,
                    'promo_price' => (string) jm_discounted_price((int) ($product['normal_price'] ?? 0), $discount), 'display_order' => (string) min(99999, ++$order), 'is_active' => '1'], null);
                if ($errors !== []) {
                    throw new InvalidArgumentException('"' . ($product['name'] ?? 'Barang') . '": ' . ($errors['product_id'] ?? reset($errors)));
                }
                $now = gmdate('Y-m-d H:i:s');
                if (! $this->db->table('promo_items')->insert($data + ['created_at' => $now, 'updated_at' => $now])) {
                    throw new RuntimeException('Barang gagal dimasukkan ke promo.');
                }
                $this->audit($admin, 'create', 'promo_items', (int) $this->db->insertID(), 'Produk Promo disimpan.');
            }
        });
    }

    /**
     * Deletes every given item, or none when one of them has changed or is still used.
     *
     * @param list<array> $rows Current rows, used to name the item that stopped the deletion.
     * @param array<int, int> $versions Record version the admin opened, keyed by item ID.
     */
    public function deleteMany(string $resource, array $rows, array $versions, int $admin): void
    {
        $name = AdminContentModel::definition($resource)['name'];
        $this->transaction(function () use ($resource, $rows, $versions, $admin, $name): void {
            foreach ($rows as $row) {
                try {
                    $this->delete($resource, (int) $row['id'], $versions[(int) $row['id']], $admin);
                } catch (InvalidArgumentException $error) {
                    throw new InvalidArgumentException('"' . $row[$name] . '": ' . $error->getMessage(), 0, $error);
                }
            }
        });
    }
}
