<?php

namespace Config;

/**
 * Judul dan kalimat pengantar bagian halaman publik yang bisa diubah dari admin.
 * Disimpan sebagai JSON di homepage_contents (section_key = section_titles), seperti Animasi Judul.
 * Kolom kosong memakai teks bawaan di bawah ini.
 */
class SectionTitles
{
    public const SECTION = 'section_titles';

    /** key => [halaman, label kolom, teks bawaan, batas karakter] */
    public const FIELDS = [
        'home_categories' => ['Beranda', 'Judul Kategori Produk', 'Kategori Produk', 120],
        'home_products' => ['Beranda', 'Judul Produk (tanpa kategori dipilih)', 'Produk Terbaru', 120],
        'home_on_promo' => ['Beranda', 'Subjudul produk yang sedang promo', 'Sedang Promo', 120],
        'home_other' => ['Beranda', 'Subjudul produk lainnya', 'Produk Lainnya', 120],
        'home_latest_promo' => ['Beranda', 'Judul Promo Terbaru', 'Promo Terbaru', 120],
        'home_latest_promo_link' => ['Beranda', 'Tautan ke semua promo', 'Lihat Semua Promo', 60],
        'home_strengths' => ['Beranda dan Tentang Kami', 'Judul Keunggulan', 'Keunggulan Kami', 120],
        'promo_active' => ['Promo', 'Judul Promo Aktif', 'Promo Aktif', 120],
        'promo_active_intro' => ['Promo', 'Pengantar Promo Aktif', 'Temukan penawaran yang sedang berlangsung. Lihat detail untuk informasi dan ketentuan setiap promo.', 300],
        'promo_products' => ['Detail promo', 'Judul barang promo', 'Barang yang Promo', 120],
        'services_eyebrow' => ['Layanan', 'Label kecil di atas judul banner', 'Jember Mart', 60],
        'services_list' => ['Layanan', 'Judul daftar layanan', 'Layanan yang Tersedia di Jember Mart', 120],
        'services_list_intro' => ['Layanan', 'Pengantar daftar layanan', 'Kenali layanan yang tersedia dan temukan informasi yang Anda perlukan untuk berbelanja atau menjalin kerja sama.', 300],
        'services_apply' => ['Layanan', 'Judul panduan pengajuan', 'Panduan Pengajuan Produk ke Jember Mart', 120],
        'services_requirements' => ['Layanan', 'Judul syarat pengajuan', 'Syarat Pengajuan Produk', 120],
    ];

    /** Merges saved JSON over the defaults; unknown keys and blank values are ignored. */
    public static function resolve(?string $json): array
    {
        $saved = json_decode((string) $json, true);
        $texts = [];
        foreach (self::FIELDS as $key => [, , $default]) {
            $value = is_array($saved) && is_string($saved[$key] ?? null) ? trim($saved[$key]) : '';
            $texts[$key] = $value !== '' ? $value : $default;
        }

        return $texts;
    }

    /** Only values that differ from the default are stored, so later default changes still apply. */
    public static function saved(?string $json): array
    {
        $saved = json_decode((string) $json, true);

        return is_array($saved) ? array_intersect_key(array_filter($saved, 'is_string'), self::FIELDS) : [];
    }
}
