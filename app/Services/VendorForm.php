<?php

namespace App\Services;

class VendorForm
{
    public const COMPANY_FIELDS = [
        'name' => ['Nama perusahaan atau usaha', 180],
        'business_type' => ['Jenis usaha', 100],
        'legal_form' => ['Bentuk badan usaha', 100],
        'nib' => ['Nomor NIB', 32, false, 'nib'],
        'npwp' => ['NPWP', 32, false, 'npwp'],
        'address' => ['Alamat perusahaan', 2000, true, 'textarea'],
        'province' => ['Provinsi', 100],
        'regency' => ['Kabupaten atau kota', 100],
        'district' => ['Kecamatan', 100],
        'postal_code' => ['Kode pos', 5, true, 'postal'],
        'contact_name' => ['Nama penanggung jawab', 120],
        'contact_title' => ['Jabatan', 100],
        'phone' => ['Nomor telepon', 25, true, 'tel'],
        'email' => ['Email aktif', 254, true, 'email'],
    ];

    public const PRODUCT_FIELDS = [
        'name' => ['Nama produk atau layanan', 180],
        'category_id' => ['Kategori produk', 20, true, 'category'],
        'description' => ['Deskripsi produk atau layanan', 3000, true, 'textarea'],
        'brand' => ['Merek produk', 120, false],
        'offer_price' => ['Harga penawaran (Rp)', 20, true, 'price'],
        'unit' => ['Satuan produk', 50],
        'supply_capacity' => ['Kapasitas atau jumlah pasokan', 120],
        'additional_info' => ['Informasi tambahan', 2000, false, 'textarea'],
    ];

    // Plain number (12500 or 12500,50) or Indonesian thousands (12.500 or 1.250.000,50), up to 13 digits.
    public const PRICE_PATTERN = '[0-9]{1,13}([.,][0-9]{1,2})?|([1-9][0-9]{0,2}([.][0-9]{3}){1,3}|[1-9]([.][0-9]{3}){4})(,[0-9]{1,2})?';

    public static function readFields(mixed $input, array $fields): array
    {
        $data = [];

        foreach ($fields as $name => [, $length]) {
            $value = is_array($input) ? ($input[$name] ?? '') : '';
            $data[$name] = is_string($value) ? mb_substr(trim(mb_scrub($value, 'UTF-8')), 0, $length + 1) : '';
        }

        return $data;
    }

    public static function companyErrors(array $company): array
    {
        return self::validateFields($company, self::COMPANY_FIELDS);
    }

    public static function companyForStorage(array $company): array
    {
        $company['email'] = strtolower($company['email']);
        $company['nib'] = $company['nib'] === '' ? null : $company['nib'];
        $company['npwp'] = $company['npwp'] === '' ? null : $company['npwp'];

        return $company;
    }

    public static function productForStorage(array $product): array
    {
        $product = array_intersect_key($product, self::PRODUCT_FIELDS);
        // A dot followed by three digits separates thousands; validation allows at most two decimals.
        $price = preg_replace('/\.(?=[0-9]{3})/', '', $product['offer_price']);
        $product['offer_price'] = str_replace(',', '.', $price);
        $product['brand'] = $product['brand'] === '' ? null : $product['brand'];
        $product['additional_info'] = $product['additional_info'] === '' ? null : $product['additional_info'];

        return $product;
    }

    public static function productErrors(array $products, array $categoryIds, int $maximum, array $previousCategories = []): array
    {
        if ($products === [] || count($products) > $maximum) {
            return ['products' => 'Masukkan minimal satu produk atau layanan.'];
        }

        $errors = [];
        foreach ($products as $slot => $product) {
            $fields = self::validateFields($product, self::PRODUCT_FIELDS);
            if (! isset($fields['category_id']) && ! in_array($product['category_id'], $categoryIds, true)
                && $product['category_id'] !== ($previousCategories[$slot] ?? null)) {
                $fields['category_id'] = 'Pilih kategori produk yang aktif.';
            }
            if (empty($product['photo'])) {
                $fields['photo'] = 'Foto produk wajib diunggah.';
            }
            foreach ($fields as $field => $error) {
                $errors["products.{$slot}.{$field}"] = $error;
            }
        }

        return $errors;
    }

    private static function validateFields(array $data, array $fields): array
    {
        $errors = [];

        foreach ($fields as $name => $field) {
            [$label, $length] = $field;
            $value = $data[$name] ?? '';
            if ($value === '') {
                if ($field[2] ?? true) {
                    $errors[$name] = "{$label} wajib diisi.";
                }
                continue;
            }
            if (mb_strlen($value) > $length || str_contains($value, "\0")) {
                $errors[$name] = "{$label} harus valid dan tidak melebihi {$length} karakter.";
                continue;
            }

            $formatError = match ($field[3] ?? '') {
                // A quoted name such as "<a@x>,<b@y>"@z is valid syntax but reads as several recipients.
                'email' => filter_var($value, FILTER_VALIDATE_EMAIL) === false || str_contains($value, '"') ? 'Masukkan alamat email yang valid.' : null,
                'nib' => preg_match('/\A[0-9 .-]+\z/', $value) !== 1 || strlen(preg_replace('/[^0-9]/', '', $value)) !== 13
                    ? 'NIB harus berisi 13 angka. Kosongkan jika belum ada.' : null,
                'npwp' => preg_match('/\A[0-9 .-]+\z/', $value) !== 1 || ! in_array(strlen(preg_replace('/[^0-9]/', '', $value)), [15, 16], true)
                    ? 'NPWP harus berisi 15 atau 16 angka. Kosongkan jika belum ada.' : null,
                'postal' => preg_match('/\A[0-9]{5}\z/', $value) !== 1 ? 'Kode pos harus berisi lima angka.' : null,
                'tel' => preg_match('/\A\+?[0-9][0-9 ()-]*[0-9]\z/', $value) !== 1
                    || preg_match('/\A[0-9]{7,20}\z/', preg_replace('/[^0-9]/', '', $value)) !== 1
                    ? 'Masukkan nomor telepon yang valid.' : null,
                'price' => preg_match('/\A(?:' . self::PRICE_PATTERN . ')\z/', $value) !== 1
                    || preg_match('/[1-9]/', $value) !== 1 ? 'Masukkan harga lebih dari nol, contoh 12500 atau 12.500.' : null,
                default => null,
            };
            if ($formatError !== null) {
                $errors[$name] = $formatError;
            }
        }

        return $errors;
    }
}
