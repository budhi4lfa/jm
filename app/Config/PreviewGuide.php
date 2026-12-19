<?php

namespace Config;

/** Descriptions are shown only inside authenticated admin previews. */
class PreviewGuide
{
    public static function target(string $resource, array $row, string $field): array
    {
        if ($resource === 'judul-bagian') {
            if (! isset(SectionTitles::FIELDS[$field])) return [];
            [$page, $title] = SectionTitles::FIELDS[$field];
            return ['resource' => $resource, 'id' => 0, 'field' => $field, 'title' => $title, 'location' => $page . ' → Judul bagian',
                'description' => 'Mengubah judul atau kalimat pengantar bagian ini. Kosongkan untuk memakai teks bawaan.',
                'url' => site_url('admin/homepage/judul-bagian') . '#edit-field=' . rawurlencode($field)];
        }
        $id = (int) ($row['preview_record_id'] ?? $row['id'] ?? 0);
        $section = $row['section_key'] ?? 'hero';
        $location = match ($resource) {
            'homepage' => match ($section) {
                'strength' => 'Beranda dan Tentang Kami → Keunggulan',
                'services_hero' => 'Layanan → Banner utama',
                'promo_hero' => 'Promo → Banner pengganti carousel',
                'vendor_cta' => 'Beranda → Ajakan vendor',
                default => 'Beranda → Banner utama',
            },
            'kategori' => 'Beranda → Kategori Produk',
            'produk' => 'Beranda → Produk',
            'latar-produk' => 'Beranda → Latar bagian Produk',
            'tentang' => 'Tentang Kami → Profil perusahaan',
            'cabang' => 'Tentang Kami → Lokasi Cabang',
            'layanan' => 'Layanan → Daftar layanan',
            'promo' => 'Beranda → Promo Terbaru',
            'banner-promo' => 'Promo → Banner Carousel',
            default => '',
        };
        $title = AdminContent::RESOURCES[$resource]['fields'][$field][0] ?? '';
        if ($title === '' || $location === '') {
            return [];
        }
        if ($resource === 'promo' && isset($row['preview_location'])) $location = $row['preview_location'];
        if ($resource === 'promo' && in_array($field, ['starts_at', 'ends_at'], true)) {
            $code = \App\Services\SiteTimezone::valid($row['input_timezone'] ?? null) ? $row['input_timezone'] : jm_timezone_code();
            $title = str_replace('(WIB)', '(' . $code . ')', $title);
        }
        $name = trim($row['name'] ?? $row['title'] ?? '');
        if ($name !== '' && in_array($resource, ['kategori', 'produk', 'cabang', 'layanan', 'promo', 'banner-promo'], true)) {
            $location .= ' → ' . mb_substr($name, 0, 180);
        }
        $description = match ($field) {
            'title', 'name' => 'Mengubah judul atau nama yang terlihat pada bagian ini.',
            'body', 'description' => 'Mengubah penjelasan yang dibaca pengunjung pada bagian ini.',
            'image_key', 'banner_key', 'about_image_key' => 'Mengganti gambar pada bagian ini melalui kolom unggah gambar.',
            'cta_label', 'cta2_label', 'button_label' => 'Mengubah tulisan tombol. Tujuan tombol diatur melalui pilihan tautan pada editor yang sama.',
            'cta_url', 'cta2_url', 'button_target' => 'Menentukan halaman atau bagian yang dibuka oleh tombol ini.',
            'normal_price' => 'Mengubah harga normal produk. Harga diskon dikelola di menu Produk Promo.',
            'starts_at', 'ends_at' => 'Mengatur periode promo. Jadwal yang sama juga berlaku pada halaman Promo.',
            'background_mode', 'card_background_mode', 'hero_background_mode' => 'Mengatur latar bagian ini: tampilan bawaan, warna, atau foto sesuai pilihan editor.',
            'display_name', 'logo_key' => 'Mengubah identitas perusahaan yang juga dipakai pada navigasi dan footer website.',
            'contact_phone', 'contact_email', 'address' => 'Mengubah informasi kontak pada bagian ini. Kontak utama perusahaan juga dipakai pada footer.',
            default => 'Mengubah ' . mb_strtolower($title) . ' yang ditampilkan pada bagian ini.',
        };
        if ($resource === 'cabang' && in_array($field, ['contact_phone', 'address'], true)) {
            $description = 'Mengubah informasi untuk cabang yang dipilih melalui menu Lokasi Cabang.';
        }
        $path = 'admin/' . AdminContent::path($resource);
        if (! in_array($resource, ['tentang', 'latar-produk'], true)) {
            $path .= $id > 0 ? '/edit/' . $id : '/tambah';
        }
        if ($resource === 'homepage' && $id === 0 && $section === 'services_hero') {
            $path .= '?bagian=services_hero';
        }
        return compact('resource', 'id', 'field', 'title', 'location', 'description') + ['url' => site_url($path) . '#edit-field=' . rawurlencode($field)];
    }
}
